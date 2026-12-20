<?php
/**
 * @File Name: Admin Auth - Authentication Helpers
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Authentication helpers for the admin panel — login state check, session timeout guard, flash messages and redirect to login.
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

if (!function_exists('admin_logged_in')) {
    function admin_logged_in(): bool
    {
        return !empty($_SESSION['admin_logged_in']);
    }

    function require_login(): void
    {
        if (!admin_logged_in()) {
            header('Location: ' . app_url('admin/login.php'));
            exit;
        }

        // SESSION_TIMEOUT চেক
        if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity'] > SESSION_TIMEOUT)) {
            $db = getDB();
            if ($db->isConnected() && isset($_SESSION['admin_id'])) {
                $db->execute('UPDATE admin_users SET remember_token = NULL WHERE id = ?', [$_SESSION['admin_id']]);
            }
            if (isset($_COOKIE['admin_remember'])) {
                setcookie('admin_remember', '', time() - 3600, '/', '', false, true);
            }
            $_SESSION = [];
            session_destroy();
            header('Location: ' . app_url('admin/login.php?timeout=1'));
            exit;
        }
        $_SESSION['last_activity'] = time();
    }
}

if (!function_exists('admin_flash')) {
    function admin_flash(string $type, string $message): void
    {
        $_SESSION['admin_flash'] = ['type' => $type, 'message' => $message];
    }

    function admin_take_flash(): ?array
    {
        if (empty($_SESSION['admin_flash'])) {
            return null;
        }
        $flash = $_SESSION['admin_flash'];
        unset($_SESSION['admin_flash']);
        return $flash;
    }
}
