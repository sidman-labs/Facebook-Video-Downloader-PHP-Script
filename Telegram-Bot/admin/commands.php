<?php
/**
 * @File Name: TG Commands - Bot Command History
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Shows bot command usage statistics (e.g. /start, /help) and the full command history with pagination. Uses the bot's own database.
 */
$pageTitle = 'Bot Commands';
require_once __DIR__ . '/includes/auth.php';
tg_require_login();
$tgPdo = tg_pdo();

$perPage  = 30;
$page     = max(1, (int)($_GET['p'] ?? 1));
$offset   = ($page - 1) * $perPage;
$rows     = [];
$total    = 0;
$cmdStats = [];

if ($tgPdo) {
    try {
        $total = (int)$tgPdo->query('SELECT COUNT(*) FROM tg_commands')->fetchColumn();

        // Command usage summary
        $cmdStats = $tgPdo->query(
            'SELECT command, COUNT(*) AS cnt FROM tg_commands GROUP BY command ORDER BY cnt DESC'
        )->fetchAll();

        // Paginated history
        $stmt = $tgPdo->prepare("
            SELECT bc.*, u.first_name, u.last_name, u.username AS tg_username
            FROM tg_commands bc
            LEFT JOIN tg_users u ON u.chat_id = bc.chat_id
            ORDER BY bc.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = $e->getMessage();
    }
}

$pages = max(1, (int)ceil($total / $perPage));

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800">
        <i class="fa-solid fa-terminal mr-2 text-blue-600"></i>Bot Commands
        <span class="text-base font-normal text-gray-400">(<?php echo number_format($total); ?>)</span>
    </h1>
    <p class="text-gray-500 mt-1">Commands received by the Telegram bot.</p>
</div>

<?php if (isset($dbError)): ?><div class="admin-alert admin-alert-error"><?php echo tg_e($dbError); ?></div><?php endif; ?>

<!-- Command usage summary -->
<?php if (!empty($cmdStats)): ?>
<div class="admin-card p-6 mb-6">
    <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-chart-simple mr-2 text-blue-600"></i>Command Usage Summary</h2>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <?php foreach ($cmdStats as $cs): ?>
        <div class="p-4 rounded-xl bg-blue-50 border border-blue-100">
            <div class="text-sm font-semibold text-blue-700"><?php echo tg_e($cs['command']); ?></div>
            <div class="text-2xl font-bold text-gray-800 mt-1"><?php echo number_format((int)$cs['cnt']); ?></div>
            <div class="text-xs text-gray-500">times used</div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Command log -->
<div class="admin-card p-5">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-clock-rotate-left mr-2 text-blue-600"></i>Command History</h2>
        <span class="text-sm text-gray-500"><?php echo number_format($total); ?> total</span>
    </div>
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th>#</th><th>Chat ID</th><th>User</th><th>Command</th><th>Date ▼</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="5" class="text-center text-gray-400 py-8">No command history</td></tr>
            <?php else: foreach ($rows as $i => $r): ?>
                <tr>
                    <td class="text-gray-400"><?php echo $offset + $i + 1; ?></td>
                    <td><code class="text-xs text-blue-600"><?php echo tg_e($r['chat_id']); ?></code></td>
                    <td>
                        <div class="font-semibold text-gray-900"><?php echo tg_e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: '—'); ?></div>
                        <?php if (!empty($r['tg_username'])): ?>
                            <div class="text-xs text-blue-600">@<?php echo tg_e($r['tg_username']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td><span class="admin-badge bg-blue-100 text-blue-700"><?php echo tg_e($r['command']); ?></span></td>
                    <td class="text-gray-500 whitespace-nowrap"><?php echo tg_e(date('M j, Y H:i', strtotime($r['created_at']))); ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="flex flex-wrap items-center justify-center gap-2 mt-6">
        <?php if ($page > 1): ?>
            <a href="?p=<?php echo $page - 1; ?>" class="admin-btn admin-btn-soft admin-btn-sm">← Prev</a>
        <?php endif; ?>
        <span class="px-4 py-2 text-sm text-gray-500">Page <?php echo $page; ?> of <?php echo $pages; ?></span>
        <?php if ($page < $pages): ?>
            <a href="?p=<?php echo $page + 1; ?>" class="admin-btn admin-btn-primary admin-btn-sm">Next →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
