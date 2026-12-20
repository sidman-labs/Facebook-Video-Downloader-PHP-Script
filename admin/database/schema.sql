-- @File Name: Schema - Database Structure
-- @project: FB2Mate - Facebook Video Downloader
-- @author: Saieed Rahman
-- @copyright: SidMan Labs 2027
-- @description: SQL schema for the FB2Mate admin panel — creates admin, visitor, download, settings and ad tables with default seed data (MySQL / MariaDB).
-- ডাটাবেস: fb2mate (includes/db.php নিজেই ডাটাবেস তৈরি করে নেয়, শুধু টেবিলগুলো লাগবে)

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `remember_token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `downloads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tweet_url` varchar(500) NOT NULL,
  `tweet_id` varchar(50) DEFAULT NULL,
  `video_url` text DEFAULT NULL,
  `thumbnail_url` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `device_type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tweet_id` (`tweet_id`),
  KEY `idx_created_at` (`created_at`),
  KEY `idx_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `visitors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `device_type` varchar(50) DEFAULT NULL,
  `referrer` text DEFAULT NULL,
  `visited_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_visited_at` (`visited_at`),
  KEY `idx_ip` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `seo_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `site_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `custom_ads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ad_type` enum('image','video','gif','youtube','facebook','gdrive') NOT NULL,
  `content_url` text NOT NULL,
  `autoplay` tinyint(1) NOT NULL DEFAULT 0,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_enabled_created` (`is_enabled`,`created_at`),
  KEY `idx_ad_type` (`ad_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `paid_ads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ad_name` varchar(150) NOT NULL,
  `banner_size` varchar(100) NOT NULL,
  `placement` varchar(50) NOT NULL,
  `ad_code` longtext NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_paid_ads_enabled_placement` (`is_enabled`,`placement`),
  KEY `idx_paid_ads_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ডিফল্ট সেটিংস (আগে থেকে থাকলে বদলাবে না)
INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'FB2MATE'),
('site_tagline', 'Facebook Video Downloader'),
('site_description', 'Free Facebook video downloader. Save public FB videos, Reels and Stories in HD up to 1080p where available.'),
('site_logo', '');

INSERT IGNORE INTO `seo_settings` (`setting_key`, `setting_value`) VALUES
('meta_title', 'Facebook Video Downloader - Save FB Videos in Full HD | FB2MATE'),
('meta_description', 'Free Facebook video downloader. Save public FB videos, Reels and Stories in HD up to 1080p where available. No sign-up, no login, no watermark.'),
('meta_keywords', 'facebook video downloader, fb video download, facebook reels downloader, save facebook video hd, fb2mate'),
('og_title', 'Facebook Video Downloader - Save FB Videos in Full HD | FB2MATE'),
('og_description', 'Free Facebook video downloader. Save public FB videos, Reels and Stories in HD up to 1080p where available. No sign-up, no login.'),
('og_image', ''),
('google_analytics', ''),
('google_search_console', 'LRdOG7_3DWc7A7l8gUdkMUIXkjsJKzktC-fFhXEqJUA'),
('bing_webmaster', ''),
('google_adsense', ''),
('facebook_pixel', '');

INSERT IGNORE INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('maintenance_mode', '0'),
('maintenance_message', 'We are currently performing scheduled maintenance. Please check back soon!'),
('custom_css', ''),
('popup_enabled', '0'),
('popup_title', ''),
('popup_message', ''),
('popup_image_url', ''),
('popup_button_text', 'Close'),
('popup_button_url', ''),
('popup_type', 'message'),
('popup_version', '');
