<?php
/**
 * @File Name: Admin Logout - Session Destroy
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Logs out the admin — clears the remember-me token and cookie, destroys the session and redirects to the login page.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$db = getDB();
if ($db->isConnected() && !empty($_SESSION['admin_id'])) {
    $db->execute('UPDATE admin_users SET remember_token = NULL WHERE id = ?', [$_SESSION['admin_id']]);
}

if (isset($_COOKIE['admin_remember'])) {
    setcookie('admin_remember', '', time() - 3600, app_base_path() . '/admin/', '', false, true);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: ' . app_url('admin/login.php'));
exit;
