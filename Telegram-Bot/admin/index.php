<?php
/**
 * @File Name: TG Admin Index - Entry Point
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Entry point of the standalone Telegram bot admin panel — redirects to the login page when logged out, otherwise to the bot dashboard.
 */
require_once __DIR__ . '/includes/auth.php';

header('Location: ' . (tg_admin_logged_in() ? 'dashboard.php' : 'login.php'));
exit;
