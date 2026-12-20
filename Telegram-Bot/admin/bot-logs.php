<?php
/**
 * @File Name: TG Bot Logs - Webhook Log Viewer
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Reads the bot's updates.log and errors.log files (tg/includes/logs), shows them newest-first with pagination and highlights error lines.
 */
$pageTitle = 'Bot Logs';
require_once __DIR__ . '/includes/auth.php';
tg_require_login();
$tgPdo = tg_pdo();

// Log files live in tg/includes/logs/
$logsDir  = TG_LOGS_DIR;
$logFiles = [
    'updates' => $logsDir . 'updates.log',
    'errors'  => $logsDir . 'errors.log',
];

$activeTab = in_array(($_GET['tab'] ?? ''), ['errors'], true) ? 'errors' : 'updates';
$logFile   = $logFiles[$activeTab];

$perPage = 50;
$page    = max(1, (int)($_GET['p'] ?? 1));

// Read all lines (newest first)
$lines = [];
$total = 0;
if (file_exists($logFile)) {
    $allLines = array_filter(array_reverse(file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)));
    $allLines = array_values($allLines);
    $total    = count($allLines);
    $lines    = array_slice($allLines, ($page - 1) * $perPage, $perPage);
}
$pages = $total ? (int)ceil($total / $perPage) : 1;

// Line counters for the tabs
$updateCount = file_exists($logFiles['updates']) ? count(file($logFiles['updates'])) : 0;
$errorCount  = file_exists($logFiles['errors'])  ? count(file($logFiles['errors']))  : 0;

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-list-check mr-2 text-blue-600"></i>Bot Logs</h1>
    <p class="text-gray-500 mt-1">Raw Telegram webhook updates and bot error log.</p>
</div>

<!-- Tabs -->
<div class="flex flex-wrap gap-3 mb-6">
    <a href="?tab=updates&p=1" class="admin-btn <?php echo $activeTab === 'updates' ? 'admin-btn-primary' : 'admin-btn-soft'; ?>">
        <i class="fa-solid fa-inbox"></i>Updates Log
        <span class="admin-badge bg-white text-blue-700"><?php echo number_format($updateCount); ?></span>
    </a>
    <a href="?tab=errors&p=1" class="admin-btn <?php echo $activeTab === 'errors' ? 'admin-btn-danger' : 'admin-btn-soft'; ?>">
        <i class="fa-solid fa-triangle-exclamation"></i>Errors Log
        <span class="admin-badge bg-white text-red-700"><?php echo number_format($errorCount); ?></span>
    </a>
</div>

<div class="admin-card p-5">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-gray-800">
            <i class="fa-solid <?php echo $activeTab === 'errors' ? 'fa-triangle-exclamation text-red-500' : 'fa-inbox text-blue-600'; ?> mr-2"></i>
            <?php echo $activeTab === 'errors' ? 'errors.log' : 'updates.log'; ?>
        </h2>
        <span class="text-sm text-gray-500"><?php echo number_format($total); ?> lines (newest first)</span>
    </div>

    <?php if (empty($lines)): ?>
        <div class="text-center text-gray-400 py-10">No log entries found.</div>
    <?php else: ?>
    <div class="rounded-xl overflow-y-auto p-4 font-mono text-xs" style="max-height:600px;background:#0f172a;color:#e2e8f0">
        <?php foreach ($lines as $line): ?>
            <?php $isError = str_contains($line, '[FATAL]') || str_contains($line, '[EXCEPTION]') || stripos($line, 'error') !== false; ?>
            <div class="py-1 border-b border-white/5 break-words" style="color:<?php echo $isError ? '#fca5a5' : '#e2e8f0'; ?>">
                <?php echo tg_e($line); ?>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="flex flex-wrap items-center justify-center gap-2 mt-6">
        <?php if ($page > 1): ?>
            <a href="?tab=<?php echo tg_e($activeTab); ?>&p=<?php echo $page - 1; ?>" class="admin-btn admin-btn-soft admin-btn-sm">← Prev</a>
        <?php endif; ?>
        <span class="px-4 py-2 text-sm text-gray-500">Page <?php echo $page; ?> of <?php echo $pages; ?></span>
        <?php if ($page < $pages): ?>
            <a href="?tab=<?php echo tg_e($activeTab); ?>&p=<?php echo $page + 1; ?>" class="admin-btn admin-btn-primary admin-btn-sm">Next →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
