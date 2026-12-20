<?php
/**
 * @File Name: Config - Application Configuration
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Defines database credentials, default admin login, session settings, timezone, upload path and URL/base-path helper functions used across the site and admin panel.
 *
 * Local XAMPP ডিফল্ট ব্যবহার করা হয়েছে। হোস্টিংয়ে আপলোড করার আগে
 * DB_USER / DB_PASS / DB_NAME শুধু বদলালেই হবে।
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'massum');
define('DB_PASS', 'MasumAhmed@10');
define('DB_NAME', 'fbtomate');

// প্রথমবার অ্যাডমিন লগইনের ডিফল্ট ইউজার (পরে বদলে নিন)
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'admin123');

define('SESSION_TIMEOUT', 7200); // 2 hours
define('APP_TIMEZONE', 'UTC');

define('UPLOAD_PATH', (realpath(__DIR__ . '/..') ?: dirname(__DIR__)) . '/uploads/');
define('MAX_UPLOAD_SIZE', 5242880); // 5MB

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

date_default_timezone_set(APP_TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!function_exists('app_base_path')) {
    /**
     * অ্যাপটি ডোমেইন রুটে থাকলে '' এবং সাবফোল্ডারে (যেমন /fb/v2) থাকলে '/fb/v2' রিটার্ন করে।
     */
    function app_base_path(): string
    {
        static $base = null;
        if ($base !== null) {
            return $base;
        }

        $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
        $appRoot = str_replace('\\', '/', realpath(__DIR__ . '/..') ?: '');

        if ($docRoot !== '' && $appRoot !== '' && stripos($appRoot, $docRoot) === 0) {
            $base = rtrim(substr($appRoot, strlen($docRoot)), '/');
        } else {
            $base = '';
        }
        $base = str_replace('\\', '/', $base);
        if ($base === '/') {
            $base = '';
        }

        return $base;
    }

    function site_url(string $path = ''): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . app_base_path() . '/' . ltrim($path, '/');
    }

    function app_url(string $path = ''): string
    {
        return app_base_path() . '/' . ltrim($path, '/');
    }

    /**
     * যেকোনো relative path (base সহ বা ছাড়া) কে পূর্ণ absolute URL বানায়।
     */
    function absolute_url(string $path = ''): string
    {
        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }
        $base = app_base_path();
        $p = '/' . ltrim($path, '/');
        if ($base !== '' && strpos($p, $base . '/') !== 0 && $p !== $base) {
            $p = $base . $p;
        }
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $scheme . '://' . $host . $p;
    }
}
