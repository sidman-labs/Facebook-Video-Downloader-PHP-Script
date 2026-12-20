<?php
/**
 * @File Name: TG Init DB - Bot Database Installer
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: One-click installer for the Telegram bot's own database — creates the tg_* tables (users, pasted links, downloads, commands) from tg/admin/database/schema.sql. Safe to run multiple times (idempotent). Delete this folder after setup.
 *
 * Open in browser:  http://localhost/fb/v2/tg/admin/database/init_db.php
 * (লগইন লাগবে না; শুধু টেবিল তৈরি করে দেখায় — ইনস্টল শেষে ফোল্ডারটি ডিলিট করে দিন)
 */
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__, 2) . '/includes/db.php';
require_once dirname(__DIR__, 2) . '/includes/functions.php';

$pdo = tg_pdo();
if (!$pdo) {
    http_response_code(500);
    exit('Bot database connection failed. Check TG_DB_HOST / TG_DB_USER / TG_DB_PASS / TG_DB_NAME in tg/includes/config.php');
}

$log = [];

// 1) Run tg_ensure_schema() — creates the tables in PHP
tg_ensure_schema($pdo);

// 2) Also execute the SQL file (so the .sql stays the single source of truth)
$schemaFile = __DIR__ . '/schema.sql';
if (file_exists($schemaFile)) {
    $sql = file_get_contents($schemaFile);
    // Strip comment lines
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        try {
            $pdo->exec($statement);
        } catch (PDOException $e) {
            $log[] = 'WARN: ' . $e->getMessage();
        }
    }
}

// 3) Verify which tables exist and their row counts
$tables = ['tg_users', 'tg_pasted_links', 'tg_downloads', 'tg_commands'];
$status = [];
foreach ($tables as $t) {
    try {
        $chk = $pdo->prepare('SHOW TABLES LIKE ?');
        $chk->execute([$t]);
        $exists = (bool)$chk->fetch();
        $rows   = $exists ? (int)$pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn() : 0;
        $status[$t] = ['exists' => $exists, 'rows' => $rows];
    } catch (PDOException $e) {
        $status[$t] = ['exists' => false, 'rows' => 0];
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Init DB - Telegram Bot</title>
<style>
body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f5f7fc;color:#101828;padding:40px 16px;line-height:1.6}
.box{max-width:620px;margin:0 auto;background:#fff;border:1px solid #e4e9f7;border-radius:16px;padding:28px;box-shadow:0 10px 30px rgba(30,50,110,.08)}
h1{margin:0 0 6px;font-size:22px}
p{margin:6px 0;color:#5c6478}
code{background:#eef2fc;padding:2px 6px;border-radius:6px}
table{width:100%;border-collapse:collapse;margin-top:16px}
th,td{text-align:left;padding:10px 12px;border-top:1px solid #eef1f7;font-size:14px}
th{background:#f8fafc;font-size:11px;text-transform:uppercase;letter-spacing:.04em;color:#6b7280}
.ok{color:#12a876;font-weight:700}
.miss{color:#e1364d;font-weight:700}
a.btn{display:inline-block;margin-top:20px;background:#1877F2;color:#fff;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:12px}
</style>
</head>
<body>
<div class="box">
    <h1>Telegram Bot — Database Ready</h1>
    <p>Database: <code><?php echo tg_e(TG_DB_NAME); ?></code> @ <code><?php echo tg_e(TG_DB_HOST); ?></code></p>
    <table>
        <thead><tr><th>Table</th><th>Status</th><th>Rows</th></tr></thead>
        <tbody>
        <?php foreach ($status as $name => $s): ?>
            <tr>
                <td><code><?php echo tg_e($name); ?></code></td>
                <td><?php echo $s['exists'] ? '<span class="ok">EXISTS</span>' : '<span class="miss">MISSING</span>'; ?></td>
                <td><?php echo number_format($s['rows']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php foreach ($log as $line): ?>
        <p class="miss"><?php echo tg_e($line); ?></p>
    <?php endforeach; ?>
    <p>কাজ শেষে এই <code>tg/admin/database/</code> ফোল্ডারটি ডিলিট করে দিন।</p>
    <a class="btn" href="../db-setup.php">Go to Bot DB Setup →</a>
</div>
</body>
</html>
