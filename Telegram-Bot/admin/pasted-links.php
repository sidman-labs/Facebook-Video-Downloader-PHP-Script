<?php
/**
 * @File Name: TG Pasted Links - Bot Link History
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Shows every Facebook link pasted into the Telegram bot with user info, search and pagination. Uses the bot's own database.
 */
$pageTitle = 'Bot Pasted Links';
require_once __DIR__ . '/includes/auth.php';
tg_require_login();
$tgPdo = tg_pdo();

$perPage = 25;
$page    = max(1, (int)($_GET['p'] ?? 1));
$search  = trim((string)($_GET['q'] ?? ''));
$offset  = ($page - 1) * $perPage;

$rows  = [];
$total = 0;

if ($tgPdo) {
    try {
        $where  = '';
        $params = [];
        if ($search !== '') {
            $where  = 'WHERE p.url LIKE ? OR p.video_id LIKE ? OR CAST(p.chat_id AS CHAR) LIKE ? OR u.username LIKE ? OR u.first_name LIKE ?';
            $sv     = '%' . $search . '%';
            $params = [$sv, $sv, $sv, $sv, $sv];
        }

        $cnt = $tgPdo->prepare("SELECT COUNT(*) FROM tg_pasted_links p LEFT JOIN tg_users u ON u.chat_id = p.chat_id {$where}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $stmt = $tgPdo->prepare("
            SELECT p.*, u.first_name, u.last_name, u.username AS tg_username
            FROM tg_pasted_links p
            LEFT JOIN tg_users u ON u.chat_id = p.chat_id
            {$where}
            ORDER BY p.created_at DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $i => $v) {
            $stmt->bindValue($i + 1, $v);
        }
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
        <i class="fa-solid fa-link mr-2 text-blue-600"></i>Bot Pasted Links
        <span class="text-base font-normal text-gray-400">(<?php echo number_format($total); ?>)</span>
    </h1>
    <p class="text-gray-500 mt-1">Facebook links users sent to the Telegram bot.</p>
</div>

<?php if (isset($dbError)): ?><div class="admin-alert admin-alert-error"><?php echo tg_e($dbError); ?></div><?php endif; ?>

<!-- Search -->
<div class="admin-card p-5 mb-6">
    <form method="GET" class="flex flex-col md:flex-row gap-3">
        <input type="text" name="q" value="<?php echo tg_e($search); ?>" class="admin-input flex-1"
               placeholder="Search URL, video ID, username…">
        <button type="submit" class="admin-btn admin-btn-primary"><i class="fa-solid fa-magnifying-glass"></i>Search</button>
        <?php if ($search !== ''): ?>
            <a href="pasted-links.php" class="admin-btn admin-btn-soft">Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="admin-card p-5">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th>#</th><th>Chat ID</th><th>User</th><th>Link</th><th>Video ID</th><th>Date ▼</th></tr></thead>
            <tbody>
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="text-center text-gray-400 py-8">No pasted links found</td></tr>
            <?php else: foreach ($rows as $i => $r): ?>
                <tr>
                    <td class="text-gray-400"><?php echo $offset + $i + 1; ?></td>
                    <td><code class="text-xs text-blue-600"><?php echo tg_e($r['chat_id']); ?></code></td>
                    <td class="whitespace-nowrap">
                        <div class="font-semibold text-gray-900"><?php echo tg_e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: '—'); ?></div>
                        <?php if (!empty($r['tg_username'])): ?>
                            <div class="text-xs text-blue-600">@<?php echo tg_e($r['tg_username']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="max-width:26rem;word-break:break-word">
                        <?php if (preg_match('~^https?://~i', (string)$r['url'])): ?>
                            <a href="<?php echo tg_e($r['url']); ?>" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline"><?php echo tg_e($r['url']); ?></a>
                        <?php else: ?>
                            <?php echo tg_e($r['url']); ?>
                        <?php endif; ?>
                    </td>
                    <td><code class="text-xs"><?php echo tg_e($r['video_id'] ?: '—'); ?></code></td>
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
            <a href="?p=<?php echo $page - 1; ?>&q=<?php echo urlencode($search); ?>" class="admin-btn admin-btn-soft admin-btn-sm">← Prev</a>
        <?php endif; ?>
        <span class="px-4 py-2 text-sm text-gray-500">Page <?php echo $page; ?> of <?php echo $pages; ?></span>
        <?php if ($page < $pages): ?>
            <a href="?p=<?php echo $page + 1; ?>&q=<?php echo urlencode($search); ?>" class="admin-btn admin-btn-primary admin-btn-sm">Next →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
