<?php
/**
 * @File Name: Functions - Shared Helper Library
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Shared helpers — HTML escaping, settings load/save, CSRF protection, client IP & device/country detection, secure image upload and first-run schema installer.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }

    function load_settings(Database $db, string $table): array
    {
        $out = [];
        if (!$db->isConnected()) {
            return $out;
        }
        foreach ($db->fetchAll("SELECT setting_key, setting_value FROM `{$table}`") as $row) {
            $out[$row['setting_key']] = $row['setting_value'];
        }
        return $out;
    }

    function save_setting(Database $db, string $table, string $key, ?string $value): bool
    {
        return $db->execute(
            "INSERT INTO `{$table}` (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
            [$key, $value]
        );
    }

    function csrf_token(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function csrf_field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
    }

    function verify_csrf(): bool
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return true;
        }
        $sent = $_POST['csrf_token'] ?? '';
        return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
    }

    function client_ip(): string
    {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $key) {
            if (!empty($_SERVER[$key])) {
                $ip = trim(explode(',', $_SERVER[$key])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return '0.0.0.0';
    }

    function device_type(string $ua): string
    {
        return preg_match('/(mobile|android|iphone|ipad|tablet|ipod)/i', $ua) ? 'Mobile' : 'Desktop';
    }

    function visitor_country(string $ip): string
    {
        if ($ip === '0.0.0.0' || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return 'Local';
        }
        $ctx = stream_context_create(['http' => ['timeout' => 2, 'ignore_errors' => true]]);
        $data = @file_get_contents('http://ip-api.com/json/' . rawurlencode($ip) . '?fields=country', false, $ctx);
        if ($data) {
            $json = json_decode($data, true);
            return $json['country'] ?? 'Unknown';
        }
        return 'Unknown';
    }

    /**
     * ইমেজ আপলোড — নিরাপদ ফাইলনেমসহ। সফল হলে relative URL রিটার্ন করে।
     */
    function upload_image(array $file, string $subDir, int $maxBytes = MAX_UPLOAD_SIZE): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['ok' => true, 'url' => null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Image upload failed. Please try again.'];
        }
        if ($file['size'] > $maxBytes) {
            return ['ok' => false, 'error' => 'Image is too large (max ' . round($maxBytes / 1048576, 1) . 'MB).'];
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico', 'svg'], true)) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, GIF, WEBP, ICO or SVG images are allowed.'];
        }
        if (!in_array($ext, ['ico', 'svg'], true) && @getimagesize($file['tmp_name']) === false) {
            return ['ok' => false, 'error' => 'Please choose a valid image file.'];
        }

        $dir = rtrim(UPLOAD_PATH, '/\\') . '/' . trim($subDir, '/\\') . '/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return ['ok' => false, 'error' => 'Could not create upload directory.'];
        }

        $safeDir = preg_replace('/[^a-z0-9_-]+/i', '-', trim($subDir, '/\\'));
        $name = trim($subDir, '/\\') . '/' . $safeDir . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $target = rtrim(UPLOAD_PATH, '/\\') . '/' . $name;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            return ['ok' => false, 'error' => 'Could not save the uploaded image.'];
        }
        return ['ok' => true, 'url' => app_url('uploads/' . $name)];
    }

    function normalize_ad_placement(string $placement): string
    {
        return preg_replace('/[^a-z0-9_]/', '', strtolower($placement));
    }

    /**
     * একদম প্রথম রান/ফ্রেশ ডাটাবেসের জন্য সব টেবিল ও ডিফল্ট সেটিংস তৈরি করে (idempotent)।
     * admin_users টেবিল থাকলে কিছুই করে না — তাই প্রতি রিকোয়েস্টে খরচ কম।
     */
    function ensure_schema(Database $db): void
    {
        if (!$db->isConnected()) {
            return;
        }
        $exists = $db->fetch("SHOW TABLES LIKE 'admin_users'");
        if ($exists) {
            return;
        }

        $tables = [
            "CREATE TABLE IF NOT EXISTS admin_users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) UNIQUE NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                email VARCHAR(100),
                remember_token VARCHAR(64) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_login TIMESTAMP NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS downloads (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tweet_url VARCHAR(500) NOT NULL,
                tweet_id VARCHAR(50),
                video_url TEXT,
                thumbnail_url TEXT,
                ip_address VARCHAR(45),
                user_agent TEXT,
                country VARCHAR(100),
                device_type VARCHAR(50),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_tweet_id (tweet_id),
                INDEX idx_created_at (created_at),
                INDEX idx_ip (ip_address)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS visitors (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip_address VARCHAR(45),
                user_agent TEXT,
                country VARCHAR(100),
                device_type VARCHAR(50),
                referrer TEXT,
                visited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_visited_at (visited_at),
                INDEX idx_ip (ip_address)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS seo_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) UNIQUE NOT NULL,
                setting_value TEXT,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS site_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) UNIQUE NOT NULL,
                setting_value TEXT,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS system_settings (
                id INT AUTO_INCREMENT PRIMARY KEY,
                setting_key VARCHAR(100) UNIQUE NOT NULL,
                setting_value TEXT,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS custom_ads (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ad_type ENUM('image','video','gif','youtube','facebook','gdrive') NOT NULL,
                content_url TEXT NOT NULL,
                autoplay TINYINT(1) NOT NULL DEFAULT 0,
                is_enabled TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_enabled_created (is_enabled, created_at),
                INDEX idx_ad_type (ad_type)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            "CREATE TABLE IF NOT EXISTS paid_ads (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ad_name VARCHAR(150) NOT NULL,
                banner_size VARCHAR(100) NOT NULL,
                placement VARCHAR(50) NOT NULL,
                ad_code LONGTEXT NOT NULL,
                is_enabled TINYINT(1) NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_paid_ads_enabled_placement (is_enabled, placement),
                INDEX idx_paid_ads_created_at (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];
        foreach ($tables as $sql) {
            $db->execute($sql);
        }

        if (!$db->fetch('SELECT id FROM admin_users WHERE username = ?', [ADMIN_USERNAME])) {
            $db->execute(
                'INSERT INTO admin_users (username, password_hash, email) VALUES (?, ?, ?)',
                [ADMIN_USERNAME, password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT), 'admin@example.com']
            );
        }

        $defaults = [
            'site_settings' => [
                'site_name'        => 'FB2MATE',
                'site_tagline'     => 'Facebook Video Downloader',
                'site_description' => 'Free Facebook video downloader. Save public FB videos, Reels and Stories in HD up to 1080p where available.',
                'site_logo'        => '',
            ],
            'seo_settings' => [
                'meta_title'            => 'Facebook Video Downloader - Save FB Videos in Full HD | FB2MATE',
                'meta_description'      => 'Free Facebook video downloader. Save public FB videos, Reels and Stories in HD up to 1080p where available. No sign-up, no login, no watermark.',
                'meta_keywords'         => 'facebook video downloader, fb video download, facebook reels downloader, save facebook video hd, fb2mate',
                'og_title'              => 'Facebook Video Downloader - Save FB Videos in Full HD | FB2MATE',
                'og_description'        => 'Free Facebook video downloader. Save public FB videos, Reels and Stories in HD up to 1080p where available. No sign-up, no login.',
                'og_image'              => '',
                'google_analytics'      => '',
                'google_search_console' => 'LRdOG7_3DWc7A7l8gUdkMUIXkjsJKzktC-fFhXEqJUA',
                'bing_webmaster'        => '',
                'google_adsense'        => '',
                'facebook_pixel'        => '',
            ],
            'system_settings' => [
                'maintenance_mode'    => '0',
                'maintenance_message' => 'We are currently performing scheduled maintenance. Please check back soon!',
                'custom_css'          => '',
                'popup_enabled'       => '0',
                'popup_title'         => '',
                'popup_message'       => '',
                'popup_image_url'     => '',
                'popup_button_text'   => 'Close',
                'popup_button_url'    => '',
                'popup_type'          => 'message',
                'popup_version'       => '',
            ],
        ];
        foreach ($defaults as $table => $pairs) {
            foreach ($pairs as $key => $value) {
                save_setting($db, $table, $key, $value);
            }
        }
    }
}
