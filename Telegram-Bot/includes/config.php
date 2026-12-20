<?php
/**
 * @File Name: TG Config - Telegram Bot Configuration
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone configuration for the Telegram bot — bot credentials, its own database, admin login, API URL and log/cache paths. Completely independent from the website's includes/config.php.
 */

// ── Bot identity ─────────────────────────────────────────────────────────────
define('TG_BOT_TOKEN',    '8985051540:AAFcuR_N1O4qoTCetF5kS9eoEtPlQRoo2hM');   // BotFather token
define('TG_BOT_USERNAME', 'fb2mate_bot');

// ── Bot's own database (does NOT touch the website database) ─────────────────
define('TG_DB_HOST', 'localhost');
define('TG_DB_USER', 'massum');
define('TG_DB_PASS', 'MasumAhmed@10');
define('TG_DB_NAME', 'fbtomate_bot');   // will be auto-created if missing

// ── Bot admin panel login (separate from the website admin) ──────────────────
define('TG_ADMIN_USER',     'tgadmin');
define('TG_ADMIN_PASS',     'tgadmin123');       // change this after first login
define('TG_SESSION_NAME',   'fb2mate_bot_admin');
define('TG_SESSION_TIMEOUT', 7200);              // 2 hours

// ── Paths ────────────────────────────────────────────────────────────────────
define('TG_CACHE_DIR', dirname(__DIR__) . '/cache/');
define('TG_LOGS_DIR',  __DIR__ . '/logs/');

// ── Facebook video extraction API (used by the bot to fetch SD/HD links) ─────
// Set this to your own v2/api/v1.php URL on the server, e.g. https://fb2mate.rf.gd/api/v1.php
// Leave empty to auto-detect from the current request host.
define('TG_API_URL', '');

// ── Session ──────────────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_name(TG_SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

date_default_timezone_set('UTC');
