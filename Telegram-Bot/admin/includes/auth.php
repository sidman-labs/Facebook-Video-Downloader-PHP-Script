<?php
/**
 * @File Name: TG Admin Auth - Access Guard
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone login guard for the Telegram bot admin panel — uses its own session and credentials from tg/includes/config.php (TG_ADMIN_USER / TG_ADMIN_PASS).
 */
require_once __DIR__ . '/bootstrap.php';

if (!function_exists('tg_admin_logged_in')) {
    /** True when the Telegram bot admin is logged in */
    function tg_admin_logged_in(): bool
    {
        return !empty($_SESSION['tg_admin_logged_in']);
    }

    /** Redirects to the bot login page when not logged in, and enforces the session timeout */
    function tg_require_login(): void
    {
        if (!tg_admin_logged_in()) {
            header('Location: ' . tg_admin_url('login.php'));
            exit;
        }

        // Session timeout
        if (isset($_SESSION['tg_last_activity']) && (time() - (int)$_SESSION['tg_last_activity'] > TG_SESSION_TIMEOUT)) {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . tg_admin_url('login.php?timeout=1'));
            exit;
        }
        $_SESSION['tg_last_activity'] = time();
    }

    /** URL of a page inside the bot admin folder */
    function tg_admin_url(string $page = ''): string
    {
        return tg_base_url() . '/admin/' . ltrim($page, '/');
    }
}
