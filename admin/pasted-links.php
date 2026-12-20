<?php
/**
 * @File Name: Pasted Links - Link History
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Lists all pasted Facebook links with search, IP filter, grouping by user IP and pagination.
 */
$pageTitle = 'Pasted Links';
$extraHead = '<style>.link-cell{max-width:26rem;word-break:break-word} @media(max-width:640px){.link-cell{max-width:15rem}}</style>';
require_once __DIR__ . '/includes/header.php';

$search     = trim((string)($_GET['q'] ?? ''));
$selectedIp = trim((string)($_GET['ip'] ?? ''));
$page       = max(1, (int)($_GET['page'] ?? 1));
$perPage    = 50;
$where      = [];
$params     = [];

if ($search !== '') {
    $where[] = '(tweet_url LIKE ? OR tweet_id LIKE ? OR ip_address LIKE ? OR country LIKE ?)';
    $sv = '%' . $search . '%';
    $params = [$sv, $sv, $sv, $sv];
}
if ($selectedIp !== '') {
    $where[] = 'ip_address = ?';
    $params[] = $selectedIp;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$totalLinks = 0;
$userSummaries = [];
$links = [];
$dbError = !$db->isConnected();

if (!$dbError) {
    $countRow = $db->fetch("SELECT COUNT(*) AS total FROM downloads{$whereSql}", $params);
    $totalLinks = (int)($countRow['total'] ?? 0);
    $totalPages = max(1, (int)ceil($totalLinks / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $links = $db->fetchAll(
        "SELECT id, tweet_url, tweet_id, ip_address, country, device_type, created_at
         FROM downloads{$whereSql}
         ORDER BY created_at DESC, id DESC
         LIMIT {$perPage} OFFSET {$offset}",
        $params
    );
    $userSummaries = $db->fetchAll(
        "SELECT
            COALESCE(NULLIF(ip_address, ''), 'Unknown') AS user_ip,
            COUNT(*) AS total_links,
            MAX(created_at) AS last_pasted,
            MAX(NULLIF(country, '')) AS country,
            MAX(NULLIF(device_type, '')) AS device_type
         FROM downloads{$whereSql}
         GROUP BY ip_address
         ORDER BY last_pasted DESC",
        $params
    );
} else {
    $totalPages = 1;
}

$totalUsers = count($userSummaries);
$paginationParams = [];
if ($search !== '')     { $paginationParams['q'] = $search; }
if ($selectedIp !== '') { $paginationParams['ip'] = $selectedIp; }
?>
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-8">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fa-solid fa-link mr-2 text-blue-600"></i>Pasted Links
        </h1>
        <p class="text-gray-500 mt-2">View links submitted by anonymous users, grouped by IP address.</p>
    </div>
    <?php if ($selectedIp !== ''): ?>
    <a href="pasted-links.php" class="admin-btn admin-btn-soft">
        <i class="fa-solid fa-users"></i>Show All Users
    </a>
    <?php endif; ?>
</div>

<?php if ($dbError): ?>
    <div class="admin-alert admin-alert-error">
        <i class="fa-solid fa-circle-exclamation mr-2"></i>Database connection failed. Pasted links cannot be loaded.
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="admin-card p-5">
            <p class="text-sm font-medium text-gray-500">Matching Links</p>
            <p class="text-3xl font-bold text-blue-600 mt-1"><?php echo number_format($totalLinks); ?></p>
        </div>
        <div class="admin-card p-5">
            <p class="text-sm font-medium text-gray-500">Users by IP</p>
            <p class="text-3xl font-bold text-purple-600 mt-1"><?php echo number_format($totalUsers); ?></p>
        </div>
        <div class="admin-card p-5">
            <p class="text-sm font-medium text-gray-500">Showing Page</p>
            <p class="text-3xl font-bold text-green-600 mt-1"><?php echo number_format($page); ?> <span class="text-base font-medium text-gray-400">of <?php echo number_format($totalPages); ?></span></p>
        </div>
    </div>

    <div class="admin-card p-5 mb-6">
        <form method="GET" action="pasted-links.php" class="flex flex-col md:flex-row gap-3">
            <label for="q" class="sr-only">Search pasted links</label>
            <input type="search" id="q" name="q" value="<?php echo e($search); ?>"
                   placeholder="Search URL, ID, IP address, or country" class="admin-input flex-1">
            <?php if ($selectedIp !== ''): ?>
                <input type="hidden" name="ip" value="<?php echo e($selectedIp); ?>">
            <?php endif; ?>
            <button type="submit" class="admin-btn admin-btn-primary"><i class="fa-solid fa-magnifying-glass"></i>Search</button>
            <?php if ($search !== ''): ?>
                <a href="pasted-links.php<?php echo $selectedIp !== '' ? '?ip=' . rawurlencode($selectedIp) : ''; ?>" class="admin-btn admin-btn-soft">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="admin-card p-5 mb-6">
        <div class="flex items-center justify-between gap-3 mb-4">
            <h2 class="text-xl font-bold text-gray-800"><i class="fa-solid fa-users mr-2 text-purple-600"></i>Links by User</h2>
            <span class="text-sm text-gray-500"><?php echo number_format($totalUsers); ?> user group<?php echo $totalUsers === 1 ? '' : 's'; ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead><tr>
                    <th>User / IP Address</th><th>Links</th><th>Country</th><th>Device</th><th>Last Pasted</th><th class="text-right">Action</th>
                </tr></thead>
                <tbody>
                <?php foreach ($userSummaries as $u): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="whitespace-nowrap font-medium text-gray-900"><i class="fa-solid fa-user-secret text-gray-400 mr-2"></i><?php echo e($u['user_ip']); ?></td>
                        <td class="text-gray-700"><?php echo number_format((int)$u['total_links']); ?></td>
                        <td class="text-gray-700"><?php echo e($u['country'] ?: 'Unknown'); ?></td>
                        <td class="text-gray-700"><?php echo e($u['device_type'] ?: 'Unknown'); ?></td>
                        <td class="text-gray-500 whitespace-nowrap"><?php echo e($u['last_pasted']); ?></td>
                        <td class="text-right whitespace-nowrap">
                            <?php if ($u['user_ip'] !== 'Unknown'): ?>
                                <a href="?ip=<?php echo rawurlencode($u['user_ip']); ?>" class="admin-btn admin-btn-soft admin-btn-sm"><i class="fa-solid fa-filter"></i>View Links</a>
                            <?php else: ?>
                                <span class="text-xs text-gray-400">No IP recorded</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($userSummaries)): ?>
                    <tr><td colspan="6" class="text-center text-gray-500 py-8">No user records found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin-card p-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
            <h2 class="text-xl font-bold text-gray-800"><i class="fa-solid fa-list mr-2 text-blue-600"></i>All Pasted Links</h2>
            <p class="text-sm text-gray-500">Newest first · <?php echo number_format($perPage); ?> per page</p>
        </div>
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th>Date</th><th>User / IP</th><th>Pasted Link</th><th>ID</th><th>Location / Device</th></tr></thead>
                <tbody>
                <?php foreach ($links as $link): $safeUrl = preg_match('~^https?://~i', (string)$link['tweet_url']) ? $link['tweet_url'] : ''; ?>
                    <tr class="hover:bg-gray-50">
                        <td class="text-gray-500 whitespace-nowrap"><?php echo e($link['created_at']); ?></td>
                        <td class="text-gray-900 whitespace-nowrap"><i class="fa-solid fa-user-secret text-gray-400 mr-1"></i><?php echo e($link['ip_address'] ?: 'Unknown'); ?></td>
                        <td class="link-cell">
                            <?php if ($safeUrl): ?>
                                <a href="<?php echo e($safeUrl); ?>" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline"><?php echo e($link['tweet_url']); ?></a>
                            <?php else: ?>
                                <span class="text-gray-700"><?php echo e($link['tweet_url']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-gray-700 whitespace-nowrap"><?php echo e($link['tweet_id'] ?: '—'); ?></td>
                        <td class="text-gray-700 whitespace-nowrap">
                            <div><?php echo e($link['country'] ?: 'Unknown'); ?></div>
                            <div class="text-xs text-gray-400 mt-1"><?php echo e($link['device_type'] ?: 'Unknown'); ?></div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($links)): ?>
                    <tr><td colspan="5" class="text-center text-gray-500 py-8">No pasted links found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="flex flex-wrap items-center justify-center gap-2 mt-6">
            <?php if ($page > 1): $paginationParams['page'] = $page - 1; ?>
                <a href="?<?php echo e(http_build_query($paginationParams)); ?>" class="admin-btn admin-btn-soft admin-btn-sm">← Previous</a>
            <?php endif; ?>
            <span class="px-4 py-2 text-sm text-gray-500">Page <?php echo number_format($page); ?> of <?php echo number_format($totalPages); ?></span>
            <?php if ($page < $totalPages): $paginationParams['page'] = $page + 1; ?>
                <a href="?<?php echo e(http_build_query($paginationParams)); ?>" class="admin-btn admin-btn-primary admin-btn-sm">Next →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
