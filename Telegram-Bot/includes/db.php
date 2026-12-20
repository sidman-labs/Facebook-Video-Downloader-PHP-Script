<?php
/**
 * @File Name: Telegram Bot DB - Standalone Database Connection
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone PDO connection for the Telegram bot — creates its own database (TG_DB_NAME) if missing and returns a shared PDO instance. Does not use the website's database wrapper.
 */

require_once __DIR__ . '/config.php';

if (!function_exists('tg_pdo')) {
    /**
     * Returns a shared PDO connection for the bot's own database, or null on failure.
     */
    function tg_pdo(): ?PDO
    {
        static $pdo = null;
        static $tried = false;
        if ($tried) {
            return $pdo;
        }
        $tried = true;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            // Connect directly to the bot database first
            $pdo = new PDO(
                'mysql:host=' . TG_DB_HOST . ';dbname=' . TG_DB_NAME . ';charset=utf8mb4',
                TG_DB_USER,
                TG_DB_PASS,
                $options
            );
        } catch (PDOException $e) {
            // Database may not exist yet: create it, then reconnect
            try {
                $tmp = new PDO('mysql:host=' . TG_DB_HOST . ';charset=utf8mb4', TG_DB_USER, TG_DB_PASS, $options);
                $tmp->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', TG_DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $pdo = new PDO(
                    'mysql:host=' . TG_DB_HOST . ';dbname=' . TG_DB_NAME . ';charset=utf8mb4',
                    TG_DB_USER,
                    TG_DB_PASS,
                    $options
                );
            } catch (PDOException $e2) {
                error_log('Bot DB Connection Error: ' . $e2->getMessage());
                $pdo = null;
            }
        }

        return $pdo;
    }
}
