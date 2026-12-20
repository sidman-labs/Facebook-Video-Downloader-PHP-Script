<?php
/**
 * @File Name: TG Admin Bootstrap - Common Initializer
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone initializer for the Telegram bot admin panel — loads the bot's own config, database and helpers without producing any output. Completely independent from the website admin.
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

// Bot's own database connection
$tgPdo = tg_pdo();

// Make sure the bot tables exist
tg_ensure_schema($tgPdo);
