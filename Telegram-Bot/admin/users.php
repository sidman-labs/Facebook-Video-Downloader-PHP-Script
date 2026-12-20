<?php
/**
 * @File Name: TG Users - Bot Users List
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Lists Telegram bot users with search, link/download counts, joined and last-seen times, and pagination. Uses the bot's own database.
 */
$pageTitle = 'Bot Users';
require_once __DIR__ . '/includes/auth.php';
tg_require_login();
$tgPdo = tg_pdo();

$perPage = 20;
$page    = max(1, (int)($_GET['p'] ?? 1));
$search  = trim((string)($_GET['q'] ?? ''));
$offset  = ($page - 1) * $perPage;

$users = [];
$total = 0;

if ($tgPdo) {
    try {
        $where  = '';
        $params = [];
        if ($search !== '') {
            $where  = 'WHERE u.first_name LIKE ? OR u.last_name LIKE ? OR u.username LIKE ? OR CAST(u.chat_id AS CHAR) LIKE ?';
            $sv     = '%' . $search . '%';
            $params = [$sv, $sv, $sv, $sv];
        }

        $cnt = $tgPdo->prepare("SELECT COUNT(*) FROM tg_users u {$where}");
        $cnt->execute($params);
        $total = (int)$cnt->fetchColumn();

        $stmt = $tgPdo->prepare("
            SELECT u.chat_id, u.first_name, u.last_name, u.username, u.language_code, u.created_at, u.last_seen,
                   (SELECT COUNT(*) FROM tg_pasted_links p WHERE p.chat_id = u.chat_id) AS url_count,
                   (SELECT COUNT(*) FROM tg_downloads d WHERE d.chat_id = u.chat_id) AS dl_count
            FROM tg_users u
            {$where}
            ORDER BY u.last_seen DESC
            LIMIT :limit OFFSET :offset
        ");
        foreach ($params as $i => $v) {
            $stmt->bindValue($i + 1, $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll();
    } catch (PDOException $e) {
        $dbError = $e->getMessage();
    }
}

$pages = max(1, (int)ceil($total / $perPage));

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800">
        <i class="fa-solid fa-users mr-2 text-blue-600"></i>Bot Users
        <span class="text-base font-normal text-gray-400">(<?php echo number_format($total); ?>)</span>
    </h1>
    <p class="text-gray-500 mt-1">Everyone who has started or used the Telegram bot.</p>
</div>

<?php if (isset($dbError)): ?><div class="admin-alert admin-alert-error"><?php echo tg_e($dbError); ?></div><?php endif; ?>

<!-- Search -->
<div class="admin-card p-5 mb-6">
    <form method="GET" class="flex flex-col md:flex-row gap-3">
        <input type="text" name="q" value="<?php echo tg_e($search); ?>" class="admin-input flex-1"
               placeholder="Search by name, username, chat ID…">
        <button type="submit" class="admin-btn admin-btn-primary"><i class="fa-solid fa-magnifying-glass"></i>Search</button>
        <?php if ($search !== ''): ?>
            <a href="users.php" class="admin-btn admin-btn-soft">Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="admin-card p-5">
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead>
            <tr>
                <th>Chat ID</th><th>Name</th><th>Username</th><th>Lang</th>
                <th>Links</th><th>Downloads</th><th>Joined</th><th>Last Seen ▼</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="8" class="text-center text-gray-400 py-8">No users found</td></tr>
            <?php else: foreach ($users as $u): ?>
                <tr>
                    <td><code class="text-xs text-blue-600"><?php echo tg_e($u['chat_id']); ?></code></td>
                    <td class="font-semibold text-gray-800"><?php echo tg_e(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: '—'); ?></td>
                    <td><?php echo $u['username'] ? '<span class="text-blue-600">@' . tg_e($u['username']) . '</span>' : '<span class="text-gray-400">—</span>'; ?></td>
                    <td><span class="admin-badge bg-gray-100 text-gray-600"><?php echo tg_e($u['language_code'] ?: '?'); ?></span></td>
                    <td><span class="admin-badge bg-yellow-100 text-yellow-700"><?php echo (int)$u['url_count']; ?></span></td>
                    <td><span class="admin-badge bg-green-100 text-green-700"><?php echo (int)$u['dl_count']; ?></span></td>
                    <td class="text-gray-500 whitespace-nowrap"><?php echo tg_e($u['created_at'] ? date('M j, Y', strtotime($u['created_at'])) : '—'); ?></td>
                    <td class="text-gray-500 whitespace-nowrap"><?php echo tg_e($u['last_seen'] ? date('M j, Y H:i', strtotime($u['last_seen'])) : '—'); ?></td>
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
