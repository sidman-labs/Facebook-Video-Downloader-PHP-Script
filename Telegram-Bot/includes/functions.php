<?php
/**
 * @File Name: Telegram Bot Functions - Bot Helpers
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone helper library for the Telegram bot — escaping, flash messages, CSRF protection, bot database schema creation and logging of users, links, downloads and commands.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (!function_exists('tg_e')) {
    /** HTML-escape helper */
    function tg_e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    /** Flash message helpers (session based) */
    function tg_flash(string $type, string $message): void
    {
        $_SESSION['tg_flash'] = ['type' => $type, 'message' => $message];
    }

    function tg_take_flash(): ?array
    {
        if (empty($_SESSION['tg_flash'])) {
            return null;
        }
        $flash = $_SESSION['tg_flash'];
        unset($_SESSION['tg_flash']);
        return $flash;
    }

    /** CSRF helpers */
    function tg_csrf_token(): string
    {
        if (empty($_SESSION['tg_csrf_token'])) {
            $_SESSION['tg_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['tg_csrf_token'];
    }

    function tg_csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . tg_e(tg_csrf_token()) . '">';
    }

    function tg_verify_csrf(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return true;
        }
        $sent = $_POST['csrf_token'] ?? '';
        return is_string($sent) && $sent !== '' && hash_equals(tg_csrf_token(), $sent);
    }

    /** Base URL path of the bot folder (e.g. /fb/v2/tg) */
    function tg_base_url(): string
    {
        static $base = null;
        if ($base !== null) {
            return $base;
        }
        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $tgRoot  = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');
        if ($docRoot !== '' && $tgRoot !== '' && stripos($tgRoot, $docRoot) === 0) {
            $base = rtrim(substr($tgRoot, strlen($docRoot)), '/');
        } else {
            $base = '';
        }
        $base = str_replace('\\', '/', $base);
        if ($base === '/') {
            $base = '';
        }
        return $base;
    }

    /** Absolute URL of the bot folder (e.g. http://localhost/fb/v2/tg) */
    function tg_abs_url(string $path = ''): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . tg_base_url() . '/' . ltrim($path, '/');
    }

    /**
     * Creates the bot tables if they do not exist (idempotent).
     */
    function tg_ensure_schema(?PDO $pdo): void
    {
        if (!$pdo) {
            return;
        }

        $tables = [
            // Bot users (one row per Telegram user / chat)
            "CREATE TABLE IF NOT EXISTS tg_users (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                chat_id BIGINT NOT NULL,
                first_name VARCHAR(255),
                last_name VARCHAR(255),
                username VARCHAR(255),
                language_code VARCHAR(10),
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                last_seen DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_chat_id (chat_id),
                INDEX idx_last_seen (last_seen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Every Facebook link a user pasted into the bot
            "CREATE TABLE IF NOT EXISTS tg_pasted_links (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                chat_id BIGINT NOT NULL,
                url TEXT NOT NULL,
                video_id VARCHAR(50),
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_chat_id (chat_id),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Every video the bot delivered to a user
            "CREATE TABLE IF NOT EXISTS tg_downloads (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                chat_id BIGINT NOT NULL,
                url TEXT NOT NULL,
                video_url TEXT,
                quality_label VARCHAR(50),
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_chat_id (chat_id),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            // Bot commands received (e.g. /start, /help)
            "CREATE TABLE IF NOT EXISTS tg_commands (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                chat_id BIGINT NOT NULL,
                command VARCHAR(100) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_chat_id (chat_id),
                INDEX idx_command (command),
                INDEX idx_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($tables as $sql) {
            try {
                $pdo->exec($sql);
            } catch (PDOException $e) {
                error_log('Bot schema error: ' . $e->getMessage());
            }
        }
    }

    /**
     * Inserts or updates a Telegram user and refreshes last_seen.
     */
    function tg_log_user(?PDO $pdo, array $from): void
    {
        if (!$pdo || empty($from['id'])) {
            return;
        }
        $chatId = (string)$from['id'];
        try {
            $stmt = $pdo->prepare('SELECT id FROM tg_users WHERE chat_id = ? LIMIT 1');
            $stmt->execute([$chatId]);
            $existing = $stmt->fetch();

            if ($existing) {
                $pdo->prepare(
                    'UPDATE tg_users SET first_name = ?, last_name = ?, username = ?, language_code = ?, last_seen = NOW() WHERE id = ?'
                )->execute([
                    $from['first_name']    ?? null,
                    $from['last_name']     ?? null,
                    $from['username']      ?? null,
                    $from['language_code'] ?? null,
                    (int)$existing['id'],
                ]);
                return;
            }

            $pdo->prepare(
                'INSERT INTO tg_users (chat_id, first_name, last_name, username, language_code, last_seen)
                 VALUES (?, ?, ?, ?, ?, NOW())'
            )->execute([
                $chatId,
                $from['first_name']    ?? null,
                $from['last_name']     ?? null,
                $from['username']      ?? null,
                $from['language_code'] ?? null,
            ]);
        } catch (PDOException $e) {
            error_log('tg_log_user: ' . $e->getMessage());
        }
    }

    /** Logs a link pasted by a bot user. */
    function tg_log_pasted_link(?PDO $pdo, $chatId, string $url): void
    {
        if (!$pdo) {
            return;
        }
        try {
            $pdo->prepare('INSERT INTO tg_pasted_links (chat_id, url, video_id) VALUES (?, ?, ?)')
                ->execute([(string)$chatId, $url, tg_extract_video_id($url)]);
        } catch (PDOException $e) {
            error_log('tg_log_pasted_link: ' . $e->getMessage());
        }
    }

    /** Logs a video the bot downloaded/sent to a user. */
    function tg_log_download(?PDO $pdo, $chatId, string $url, string $videoUrl, string $qualityLabel): void
    {
        if (!$pdo) {
            return;
        }
        try {
            $pdo->prepare('INSERT INTO tg_downloads (chat_id, url, video_url, quality_label) VALUES (?, ?, ?, ?)')
                ->execute([(string)$chatId, $url, $videoUrl, $qualityLabel]);
        } catch (PDOException $e) {
            error_log('tg_log_download: ' . $e->getMessage());
        }
    }

    /** Logs a bot command (e.g. /start, /help). */
    function tg_log_command(?PDO $pdo, $chatId, string $command): void
    {
        if (!$pdo) {
            return;
        }
        try {
            $pdo->prepare('INSERT INTO tg_commands (chat_id, command) VALUES (?, ?)')
                ->execute([(string)$chatId, $command]);
        } catch (PDOException $e) {
            error_log('tg_log_command: ' . $e->getMessage());
        }
    }

    /** Appends a timestamped line to a bot log file (creates the logs folder if needed). */
    function tg_log_line(string $file, string $line): void
    {
        if (!is_dir(TG_LOGS_DIR)) {
            @mkdir(TG_LOGS_DIR, 0755, true);
        }
        @file_put_contents(
            TG_LOGS_DIR . $file,
            date('Y-m-d H:i:s') . ' ' . $line . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
