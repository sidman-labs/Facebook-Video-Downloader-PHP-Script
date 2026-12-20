<?php
/**
 * @File Name: Init DB - Database Installer
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: One-time installer — creates all database tables, default admin user and default settings (idempotent; safe to run again).
 *
 * একবার ব্রাউজারে খুললেই হবে:  http://localhost/fb/v2/admin/database/init_db.php
 * (ইনস্টল শেষ হলে এই ফাইল/ফোল্ডার ডিলিট করে দেওয়াই ভালো)
 */
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/functions.php';

$db = getDB();
if (!$db->isConnected()) {
    http_response_code(500);
    exit('Database connection failed: ' . htmlspecialchars($db->getLastError()));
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
    "CREATE TABLE IF NOT EXISTS system_settings (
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

$log = [];
foreach ($tables as $sql) {
    $ok = $db->execute($sql);
    $log[] = $ok ? 'OK' : 'FAIL: ' . $db->getLastError();
}

// remember_token কলাম পুরনো টেবিলে না থাকলে যোগ করা
$hasRemember = $db->fetch("SHOW COLUMNS FROM admin_users LIKE 'remember_token'");
if (!$hasRemember) {
    $db->execute("ALTER TABLE admin_users ADD COLUMN remember_token VARCHAR(64) DEFAULT NULL");
}

// ডিফল্ট অ্যাডমিন
$adminExists = $db->fetch('SELECT id FROM admin_users WHERE username = ?', [ADMIN_USERNAME]);
if (!$adminExists) {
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
        'meta_title'        => 'Facebook Video Downloader - Save FB Videos in Full HD | FB2MATE',
        'meta_description'  => 'Free Facebook video downloader. Save public FB videos, Reels and Stories in HD up to 1080p where available. No sign-up, no login, no watermark.',
        'meta_keywords'     => 'facebook video downloader, fb video download, facebook reels downloader, save facebook video hd, fb2mate',
        'og_title'          => 'Facebook Video Downloader - Save FB Videos in Full HD | FB2MATE',
        'og_description'    => 'Free Facebook video downloader. Save public FB videos, Reels and Stories in HD up to 1080p where available. No sign-up, no login.',
        'og_image'          => '',
        'google_analytics'  => '',
        'google_search_console' => 'LRdOG7_3DWc7A7l8gUdkMUIXkjsJKzktC-fFhXEqJUA',
        'bing_webmaster'    => '',
        'google_adsense'    => '',
        'facebook_pixel'    => '',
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
        $exists = $db->fetch("SELECT id FROM `{$table}` WHERE setting_key = ?", [$key]);
        if (!$exists) {
            save_setting($db, $table, $key, $value);
        }
    }
}

$version = $db->fetch("SELECT setting_value FROM system_settings WHERE setting_key = 'schema_version'");
if (!$version) {
    save_setting($db, 'system_settings', 'schema_version', '1');
}

?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Init DB - FB2MATE Admin</title>
<style>
body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f5f7fc;color:#101828;padding:40px 16px;line-height:1.6}
.box{max-width:560px;margin:0 auto;background:#fff;border:1px solid #e4e9f7;border-radius:16px;padding:28px;box-shadow:0 10px 30px rgba(30,50,110,.08)}
h1{margin:0 0 6px;font-size:22px}
p{margin:6px 0;color:#5c6478}
.ok{color:#12a876;font-weight:600}
.err{color:#e1364d;font-weight:600}
a.btn{display:inline-block;margin-top:18px;background:#1877f2;color:#fff;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:12px}
code{background:#eef2fc;padding:2px 6px;border-radius:6px}
</style>
</head>
<body>
<div class="box">
    <h1>FB2MATE — Database Initialized</h1>
    <p>Database: <code><?php echo e(DB_NAME); ?></code></p>
    <p class="ok">✔ Tables ready (<?php echo count($log); ?>)</p>
    <p>Admin login: <code><?php echo e(ADMIN_USERNAME); ?></code> / <code><?php echo e(ADMIN_PASSWORD); ?></code></p>
    <p>লগইনের পর পাসওয়ার্ড বদলে নিন এবং এই ফাইলটি মুছে দিন।</p>
    <a class="btn" href="<?php echo e(app_url('admin/')); ?>">Go to Admin Login →</a>
</div>
</body>
</html>
