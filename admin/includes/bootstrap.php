<?php
/**
 * @File Name: Admin Bootstrap - Common Initializer
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Loads config, database, helper functions and auth guard without producing any output — used before POST handling so redirects work cleanly.
 */
if (!defined('ADMIN_PANEL')) {
    define('ADMIN_PANEL', true);
}
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/auth.php';
require_login();
$db = getDB();
ensure_schema($db);
