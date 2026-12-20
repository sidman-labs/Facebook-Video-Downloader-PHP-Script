<?php
/**
 * @File Name: Dashboard - Admin Overview
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Admin dashboard — shows download/visitor statistics, 7-day chart, device split, top countries, site status and recent pasted links.
 */
$pageTitle = 'Dashboard';
$extraHead = '<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/analytics.php';

$analytics = new Analytics();
$analytics->ensureTables();

$summary    = $analytics->summary();
$daily      = $analytics->daily(7);
$devices    = $analytics->deviceStats();
$countries  = $analytics->topCountries(5);
$seo        = load_settings($db, 'seo_settings');
$system     = load_settings($db, 'system_settings');

$customAdRow = $db->fetch('SELECT COUNT(*) AS c FROM custom_ads WHERE is_enabled = 1');
$paidAdRow   = $db->fetch('SELECT COUNT(*) AS c FROM paid_ads WHERE is_enabled = 1');
$activeCustomAds = (int)($customAdRow['c'] ?? 0);
$activePaidAds   = (int)($paidAdRow['c'] ?? 0);
$recentLinks     = $db->fetchAll('SELECT tweet_url, country, device_type, created_at FROM downloads ORDER BY created_at DESC, id DESC LIMIT 6');

$stats = [
    ['Total Downloads',  number_format($summary['total_downloads']), 'fa-download',      'bg-blue-100 text-blue-600'],
    ['Total Visitors',   number_format($summary['total_visitors']),  'fa-users',         'bg-green-100 text-green-600'],
    ['Downloads Today',  number_format($summary['downloads_today']), 'fa-calendar-day',  'bg-purple-100 text-purple-600'],
    ['This Month',       number_format($summary['downloads_month']), 'fa-calendar-days', 'bg-orange-100 text-orange-600'],
];
?>
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-8">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fa-solid fa-chart-line mr-2 text-blue-600"></i>Dashboard
        </h1>
        <p class="text-gray-500 mt-1">Welcome back, <?php echo e($_SESSION['admin_username'] ?? 'Admin'); ?> — site overview at a glance.</p>
    </div>
    <span class="text-sm text-gray-500"><i class="fa-regular fa-clock mr-1"></i><?php echo e(date('M j, Y H:i')); ?></span>
</div>

<?php if (!$db->isConnected()): ?>
<div class="admin-alert admin-alert-error">
    Database connection failed. Check <code>includes/config.php</code> and run <a class="underline" href="database/init_db.php">database/init_db.php</a>.
</div>
<?php endif; ?>

<!-- Stat Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-8">
    <?php foreach ($stats as [$label, $value, $icon, $color]): ?>
    <article class="admin-card p-6">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500"><?php echo e($label); ?></p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo e($value); ?></p>
            </div>
            <div class="w-12 h-12 rounded-full flex items-center justify-center <?php echo $color; ?>">
                <i class="fa-solid <?php echo e($icon); ?> text-lg"></i>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Chart -->
    <div class="admin-card p-6 lg:col-span-2">
        <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-chart-area mr-2 text-blue-600"></i>Downloads — Last 7 Days</h2>
        <div style="position:relative;height:280px">
            <canvas id="downloadsChart"></canvas>
        </div>
    </div>
    <!-- Devices -->
    <div class="admin-card p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-mobile-screen mr-2 text-purple-600"></i>Devices</h2>
        <div style="position:relative;height:220px">
            <canvas id="deviceChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Top countries -->
    <div class="admin-card p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-earth-americas mr-2 text-green-600"></i>Top Countries</h2>
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th>Country</th><th class="text-right">Downloads</th></tr></thead>
                <tbody>
                <?php if (empty($countries)): ?>
                    <tr><td colspan="2" class="text-center text-gray-400 py-6">No data available yet</td></tr>
                <?php else: foreach ($countries as $c): ?>
                    <tr>
                        <td class="text-gray-700"><?php echo e($c['country']); ?></td>
                        <td class="text-right font-semibold text-gray-800"><?php echo number_format((int)$c['total']); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick status -->
    <div class="admin-card p-6">
        <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-bolt mr-2 text-orange-500"></i>Site Status</h2>
        <ul class="space-y-3 text-sm">
            <li class="flex items-center justify-between border-b border-gray-100 pb-3">
                <span class="text-gray-600"><i class="fa-solid fa-wrench mr-2 text-gray-400"></i>Maintenance Mode</span>
                <?php if (($system['maintenance_mode'] ?? '0') === '1'): ?>
                    <span class="admin-badge bg-red-100 text-red-700">ON</span>
                <?php else: ?>
                    <span class="admin-badge bg-green-100 text-green-700">OFF</span>
                <?php endif; ?>
            </li>
            <li class="flex items-center justify-between border-b border-gray-100 pb-3">
                <span class="text-gray-600"><i class="fa-solid fa-window-restore mr-2 text-gray-400"></i>Popup</span>
                <?php if (($system['popup_enabled'] ?? '0') === '1'): ?>
                    <span class="admin-badge bg-green-100 text-green-700">Enabled</span>
                <?php else: ?>
                    <span class="admin-badge bg-gray-100 text-gray-600">Disabled</span>
                <?php endif; ?>
            </li>
            <li class="flex items-center justify-between border-b border-gray-100 pb-3">
                <span class="text-gray-600"><i class="fa-solid fa-ad mr-2 text-gray-400"></i>Custom Ads (active)</span>
                <span class="font-bold text-gray-800"><?php echo $activeCustomAds; ?></span>
            </li>
            <li class="flex items-center justify-between border-b border-gray-100 pb-3">
                <span class="text-gray-600"><i class="fa-solid fa-money-check-dollar mr-2 text-gray-400"></i>Paid Ads (active)</span>
                <span class="font-bold text-gray-800"><?php echo $activePaidAds; ?></span>
            </li>
            <li class="flex items-center justify-between">
                <span class="text-gray-600"><i class="fa-brands fa-google mr-2 text-gray-400"></i>Google Analytics</span>
                <span class="font-bold text-gray-800"><?php echo !empty($seo['google_analytics']) ? e($seo['google_analytics']) : '<span class="text-gray-400 font-normal">Not set</span>'; ?></span>
            </li>
        </ul>
    </div>
</div>

<!-- Recent pasted links -->
<div class="admin-card p-6 mt-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-link mr-2 text-blue-600"></i>Recent Pasted Links</h2>
        <a href="pasted-links.php" class="text-sm font-semibold text-blue-600 hover:underline">View all →</a>
    </div>
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th>Date</th><th>Link</th><th>Country</th><th>Device</th></tr></thead>
            <tbody>
            <?php if (empty($recentLinks)): ?>
                <tr><td colspan="4" class="text-center text-gray-400 py-6">No links yet</td></tr>
            <?php else: foreach ($recentLinks as $l): ?>
                <tr>
                    <td class="text-gray-500 whitespace-nowrap"><?php echo e($l['created_at']); ?></td>
                    <td style="max-width:26rem;word-break:break-word">
                        <?php if (preg_match('~^https?://~i', (string)$l['tweet_url'])): ?>
                            <a href="<?php echo e($l['tweet_url']); ?>" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline"><?php echo e($l['tweet_url']); ?></a>
                        <?php else: ?>
                            <?php echo e($l['tweet_url']); ?>
                        <?php endif; ?>
                    </td>
                    <td class="text-gray-600"><?php echo e($l['country'] ?: 'Unknown'); ?></td>
                    <td class="text-gray-600"><?php echo e($l['device_type'] ?: 'Unknown'); ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    new Chart(document.getElementById('downloadsChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($daily['labels']); ?>,
            datasets: [{
                label: 'Downloads',
                data: <?php echo json_encode($daily['downloads']); ?>,
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37,99,235,.12)',
                tension: .35,
                fill: true
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
        }
    });

    (function () {
        var labels = <?php echo json_encode(array_column($devices, 'device_type')); ?>;
        var counts = <?php echo json_encode(array_map('intval', array_column($devices, 'total'))); ?>;
        new Chart(document.getElementById('deviceChart'), {
            type: 'doughnut',
            data: {
                labels: labels.length ? labels : ['No data'],
                datasets: [{
                    data: counts.length ? counts : [1],
                    backgroundColor: ['#2563eb', '#16a34a', '#f59e0b', '#8b5cf6', '#64748b']
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    })();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
