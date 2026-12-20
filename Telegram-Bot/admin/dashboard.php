<?php
/**
 * @File Name: TG Dashboard - Bot Overview
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone Telegram bot admin dashboard — shows total bot users, pasted links, downloads, today's activity, 14-day download chart, recent downloads and top users.
 */
$pageTitle = 'Bot Dashboard';
$extraHead = '<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>';
require_once __DIR__ . '/includes/auth.php';
tg_require_login();
$tgPdo = tg_pdo();

$stats = ['users' => 0, 'links' => 0, 'downloads' => 0, 'today' => 0, 'commands' => 0];
$recentDownloads = [];
$topUsers        = [];
$chartLabels     = [];
$chartData       = [];

if ($tgPdo) {
    try {
        $stats['users']     = (int)$tgPdo->query('SELECT COUNT(*) FROM tg_users')->fetchColumn();
        $stats['links']     = (int)$tgPdo->query('SELECT COUNT(*) FROM tg_pasted_links')->fetchColumn();
        $stats['downloads'] = (int)$tgPdo->query('SELECT COUNT(*) FROM tg_downloads')->fetchColumn();
        $stats['today']     = (int)$tgPdo->query('SELECT COUNT(*) FROM tg_downloads WHERE DATE(created_at) = CURDATE()')->fetchColumn();
        $stats['commands']  = (int)$tgPdo->query('SELECT COUNT(*) FROM tg_commands')->fetchColumn();

        // Recent downloads with user info
        $recentDownloads = $tgPdo->query("
            SELECT d.*, u.first_name, u.last_name, u.username AS tg_username
            FROM tg_downloads d
            LEFT JOIN tg_users u ON u.chat_id = d.chat_id
            ORDER BY d.created_at DESC
            LIMIT 10
        ")->fetchAll();

        // Top users by downloads
        $topUsers = $tgPdo->query("
            SELECT u.chat_id, u.first_name, u.last_name, u.username,
                   (SELECT COUNT(*) FROM tg_downloads d WHERE d.chat_id = u.chat_id) AS dl_count,
                   (SELECT COUNT(*) FROM tg_pasted_links p WHERE p.chat_id = u.chat_id) AS link_count
            FROM tg_users u
            ORDER BY dl_count DESC
            LIMIT 5
        ")->fetchAll();

        // Downloads per day — last 14 days
        $rows = $tgPdo->query("
            SELECT DATE(created_at) AS d, COUNT(*) AS c
            FROM tg_downloads
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
            GROUP BY DATE(created_at)
            ORDER BY d ASC
        ")->fetchAll();
        $dayMap = [];
        foreach ($rows as $r) {
            $dayMap[$r['d']] = (int)$r['c'];
        }
        for ($i = 13; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $chartLabels[] = date('M j', strtotime($day));
            $chartData[]   = $dayMap[$day] ?? 0;
        }
    } catch (PDOException $e) {
        $dbError = $e->getMessage();
    }
}

/** Full name helper */
function tg_full_name(array $row): string
{
    return trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: 'Unknown';
}

$cards = [
    ['Total Bot Users', number_format($stats['users']),     'fa-users',        'bg-blue-100 text-blue-600',     'All-time bot users'],
    ['Total Downloads', number_format($stats['downloads']), 'fa-download',     'bg-green-100 text-green-600',   'Videos sent'],
    ['Pasted Links',    number_format($stats['links']),     'fa-link',         'bg-yellow-100 text-yellow-700', 'Links received'],
    ['Today',           number_format($stats['today']),     'fa-calendar-day', 'bg-red-100 text-red-600',       'Downloads today'],
];

require_once __DIR__ . '/includes/header.php';
?>
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-8">
    <div>
        <h1 class="text-3xl font-bold text-gray-800"><i class="fa-brands fa-telegram mr-2 text-blue-500"></i>Telegram Bot Dashboard</h1>
        <p class="text-gray-500 mt-1">Bot traffic, downloads and user overview.</p>
    </div>
    <a href="db-setup.php" class="admin-btn admin-btn-soft admin-btn-sm"><i class="fa-solid fa-database"></i>DB Setup</a>
</div>

<?php if (!$tgPdo): ?>
<div class="admin-alert admin-alert-error">
    Database not connected. Check <code>tg/includes/config.php</code> (TG_DB_HOST / TG_DB_USER / TG_DB_PASS / TG_DB_NAME).
</div>
<?php elseif (isset($dbError)): ?>
<div class="admin-alert admin-alert-error">DB Error: <?php echo tg_e($dbError); ?></div>
<?php endif; ?>

<!-- Stat Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
    <?php foreach ($cards as [$label, $value, $icon, $color, $sub]): ?>
    <article class="admin-card p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500"><?php echo tg_e($label); ?></p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo tg_e($value); ?></p>
                <p class="text-xs text-gray-400 mt-1"><?php echo tg_e($sub); ?></p>
            </div>
            <div class="w-12 h-12 rounded-full flex items-center justify-center <?php echo $color; ?>">
                <i class="fa-solid <?php echo tg_e($icon); ?> text-lg"></i>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</div>

<!-- Chart -->
<div class="admin-card p-6 mb-8">
    <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-chart-area mr-2 text-blue-600"></i>Downloads — Last 14 Days</h2>
    <div style="position:relative;height:300px"><canvas id="dlChart"></canvas></div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Recent Downloads -->
    <div class="admin-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-clock-rotate-left mr-2 text-green-600"></i>Recent Downloads</h2>
            <a href="downloads.php" class="admin-btn admin-btn-soft admin-btn-sm">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th>User</th><th>Quality</th><th>Time</th></tr></thead>
                <tbody>
                <?php if (empty($recentDownloads)): ?>
                    <tr><td colspan="3" class="text-center text-gray-400 py-6">No downloads yet</td></tr>
                <?php else: foreach ($recentDownloads as $d): ?>
                    <tr>
                        <td>
                            <div class="font-semibold text-gray-900"><?php echo tg_e(tg_full_name($d)); ?></div>
                            <div class="text-xs text-gray-400"><?php echo $d['tg_username'] ? '@' . tg_e($d['tg_username']) : tg_e($d['chat_id']); ?></div>
                        </td>
                        <td><span class="admin-badge bg-blue-100 text-blue-700"><?php echo tg_e($d['quality_label'] ?? '?'); ?></span></td>
                        <td class="text-gray-500 whitespace-nowrap"><?php echo tg_e(date('M j, H:i', strtotime($d['created_at']))); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Top Users -->
    <div class="admin-card p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-trophy mr-2 text-yellow-500"></i>Top Users</h2>
            <a href="users.php" class="admin-btn admin-btn-soft admin-btn-sm">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th>User</th><th>Links</th><th>Downloads</th></tr></thead>
                <tbody>
                <?php if (empty($topUsers)): ?>
                    <tr><td colspan="3" class="text-center text-gray-400 py-6">No data yet</td></tr>
                <?php else: foreach ($topUsers as $u): ?>
                    <tr>
                        <td>
                            <div class="font-semibold text-gray-900"><?php echo tg_e(tg_full_name($u)); ?></div>
                            <div class="text-xs text-gray-400"><?php echo $u['username'] ? '@' . tg_e($u['username']) : tg_e($u['chat_id']); ?></div>
                        </td>
                        <td><span class="admin-badge bg-yellow-100 text-yellow-700"><?php echo (int)$u['link_count']; ?></span></td>
                        <td><span class="admin-badge bg-green-100 text-green-700"><?php echo (int)$u['dl_count']; ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
new Chart(document.getElementById('dlChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($chartLabels); ?>,
        datasets: [{
            label: 'Downloads',
            data: <?php echo json_encode($chartData); ?>,
            backgroundColor: 'rgba(24,119,242,.55)',
            borderColor: '#1877F2',
            borderWidth: 2,
            borderRadius: 6
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
});
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
