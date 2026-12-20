<?php
/**
 * @File Name: Analytics - Site Statistics
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Detailed analytics page — 30-day visits & downloads chart, unique visitors, device breakdown, top countries and top referrers.
 */
$pageTitle = 'Analytics';
$extraHead = '<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../includes/analytics.php';

$analytics = new Analytics();
$analytics->ensureTables();

$summary   = $analytics->summary();
$daily     = $analytics->daily(30);
$devices   = $analytics->deviceStats();
$countries = $analytics->topCountries(8);
$referrers = $analytics->topReferrers(8);

$cards = [
    ['Total Visits',          $summary['total_visitors'],  'fa-eye',          'bg-blue-100 text-blue-600'],
    ['Unique Visitor IPs',    $summary['unique_visitors'], 'fa-user-group',   'bg-purple-100 text-purple-600'],
    ['Visitors Today',        $summary['visitors_today'],  'fa-user-plus',    'bg-indigo-100 text-indigo-600'],
    ['Total Downloads',       $summary['total_downloads'], 'fa-download',     'bg-green-100 text-green-600'],
    ['Downloads Today',       $summary['downloads_today'], 'fa-calendar-day', 'bg-orange-100 text-orange-600'],
];
?>
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-8">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">
            <i class="fa-solid fa-chart-pie mr-2 text-blue-600"></i>Site Analytics
        </h1>
        <p class="text-gray-500 mt-1">Visitor and download activity for the last 30 days.</p>
    </div>
    <span class="text-sm text-gray-500"><i class="fa-solid fa-clock mr-1"></i>Updated on page load</span>
</div>

<section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-5 mb-8" aria-label="Analytics summary">
    <?php foreach ($cards as [$label, $value, $icon, $color]): ?>
    <article class="admin-card p-5">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-gray-500"><?php echo e($label); ?></p>
                <p class="text-3xl font-bold text-gray-800 mt-2"><?php echo number_format((int)$value); ?></p>
            </div>
            <div class="w-12 h-12 rounded-full flex items-center justify-center <?php echo $color; ?>">
                <i class="fa-solid <?php echo e($icon); ?> text-lg" aria-hidden="true"></i>
            </div>
        </div>
    </article>
    <?php endforeach; ?>
</section>

<section class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
    <article class="admin-card p-5 xl:col-span-2">
        <h2 class="text-lg font-bold text-gray-800 mb-4">Visits &amp; Downloads</h2>
        <div style="position:relative;height:320px">
            <canvas id="activityChart" aria-label="Daily visits and downloads over 30 days"></canvas>
        </div>
    </article>
    <article class="admin-card p-5">
        <h2 class="text-lg font-bold text-gray-800 mb-4">Visitor Devices</h2>
        <div style="position:relative;height:320px">
            <canvas id="deviceChart" aria-label="Visitors by device type"></canvas>
        </div>
    </article>
</section>

<section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <article class="admin-card p-5">
        <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-earth-americas mr-2 text-green-600"></i>Top Visitor Countries</h2>
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th>Country</th><th class="text-right">Visits</th></tr></thead>
                <tbody>
                <?php if (!$countries): ?>
                    <tr><td colspan="2" class="text-center text-gray-400 py-6">No country data available yet.</td></tr>
                <?php else: foreach ($countries as $c): ?>
                    <tr>
                        <td class="text-gray-700"><?php echo e($c['country']); ?></td>
                        <td class="text-right font-semibold text-gray-800"><?php echo number_format((int)$c['total']); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="admin-card p-5">
        <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-share-nodes mr-2 text-blue-600"></i>Top Referrers</h2>
        <div class="overflow-x-auto">
            <table class="admin-table">
                <thead><tr><th>Source</th><th class="text-right">Visits</th></tr></thead>
                <tbody>
                <?php if (!$referrers): ?>
                    <tr><td colspan="2" class="text-center text-gray-400 py-6">No referrer data available yet.</td></tr>
                <?php else: foreach ($referrers as $r): ?>
                    <tr>
                        <td class="text-gray-700" style="word-break:break-word"><?php echo e($r['referrer']); ?></td>
                        <td class="text-right font-semibold text-gray-800"><?php echo number_format((int)$r['total']); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<script>
    new Chart(document.getElementById('activityChart'), {
        type: 'line',
        data: {
            labels: <?php echo json_encode($daily['labels']); ?>,
            datasets: [
                {
                    label: 'Visits',
                    data: <?php echo json_encode($daily['visitors']); ?>,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37,99,235,.12)',
                    tension: .35, fill: true
                },
                {
                    label: 'Downloads',
                    data: <?php echo json_encode($daily['downloads']); ?>,
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22,163,74,.08)',
                    tension: .35, fill: true
                }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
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
