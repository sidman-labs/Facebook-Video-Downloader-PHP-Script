-- @File Name: Schema - Telegram Bot Database Structure
-- @project: FB2Mate - Facebook Video Downloader
-- @author: Saieed Rahman
-- @copyright: SidMan Labs 2027
-- @description: SQL schema for the standalone Telegram bot — creates the tg_* tables (users, pasted links, downloads, commands). The bot also creates these tables automatically on first run (tg_ensure_schema); import this file only if you want to set up the database manually.
-- Database: fbtomate_bot  (change to your TG_DB_NAME if different)

SET NAMES utf8mb4;

-- --------------------------------------------------------
-- Table: tg_users — one row per Telegram user / chat
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tg_users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `chat_id` bigint(20) NOT NULL,
  `first_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `language_code` varchar(10) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_seen` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_chat_id` (`chat_id`),
  KEY `idx_last_seen` (`last_seen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: tg_pasted_links — every link sent to the bot
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tg_pasted_links` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `chat_id` bigint(20) NOT NULL,
  `url` text NOT NULL,
  `video_id` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_chat_id` (`chat_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: tg_downloads — videos delivered to users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tg_downloads` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `chat_id` bigint(20) NOT NULL,
  `url` text NOT NULL,
  `video_url` text DEFAULT NULL,
  `quality_label` varchar(50) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_chat_id` (`chat_id`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: tg_commands — bot commands received (/start, /help)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tg_commands` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `chat_id` bigint(20) NOT NULL,
  `command` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_chat_id` (`chat_id`),
  KEY `idx_command` (`command`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
