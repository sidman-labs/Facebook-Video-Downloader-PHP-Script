<?php
/**
 * @File Name: SEO Settings - SEO Manager
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Manages meta tags, Open Graph tags, OG image upload, search-engine verification/tracking IDs (GA4, GSC, Bing, AdSense, FB Pixel) and generates sitemap.xml and robots.txt.
 */
$pageTitle = 'SEO Settings';
require_once __DIR__ . '/includes/bootstrap.php';
$db = getDB();
require_once __DIR__ . '/../includes/embeds.php';

$rootDir = dirname(__DIR__); // v2/

function seo_sitemap_urls(): array
{
    return [
        ['/index.php',             '1.0', 'daily'],
        ['/privacy-policy.html',   '0.3', 'monthly'],
        ['/terms-of-service.html', '0.3', 'monthly'],
        ['/contact.html',          '0.4', 'monthly'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    if (isset($_POST['generate_sitemap'])) {
        $siteUrl = rtrim(site_url(''), '/');
        $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach (seo_sitemap_urls() as [$path, $priority, $freq]) {
            $full = $siteUrl . '/' . ltrim($path, '/');
            if ($path === '/index.php') {
                $full = $siteUrl . '/';
            }
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($full, ENT_XML1) . "</loc>\n";
            $xml .= '    <lastmod>' . date('Y-m-d') . "</lastmod>\n";
            $xml .= "    <changefreq>{$freq}</changefreq>\n";
            $xml .= "    <priority>{$priority}</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= '</urlset>';

        if (@file_put_contents($rootDir . '/sitemap.xml', $xml) !== false) {
            save_setting($db, 'system_settings', 'sitemap_last_generated', date('Y-m-d H:i:s'));
            admin_flash('success', 'Sitemap generated successfully!');
        } else {
            admin_flash('error', 'Failed to generate sitemap (not writable).');
        }
        header('Location: seo-settings.php');
        exit;
    }

    if (isset($_POST['generate_robots'])) {
        $robots  = "User-agent: *\n";
        $robots .= "Allow: /\n";
        $robots .= "Disallow: /admin/\n";
        $robots .= "Disallow: /includes/\n";
        $robots .= "Disallow: /api/\n";
        $robots .= "Disallow: /tg/\n\n";
        $robots .= 'Sitemap: ' . site_url('sitemap.xml') . "\n";

        if (@file_put_contents($rootDir . '/robots.txt', $robots) !== false) {
            admin_flash('success', 'Robots.txt generated successfully!');
        } else {
            admin_flash('error', 'Failed to generate robots.txt (not writable).');
        }
        header('Location: seo-settings.php');
        exit;
    }

    // সেটিংস সেভ
    $error = '';
    if (isset($_FILES['og_image_file']) && $_FILES['og_image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        $up = upload_image($_FILES['og_image_file'], 'og', 5 * 1024 * 1024);
        if (!$up['ok']) {
            $error = $up['error'];
        } elseif ($up['url']) {
            $_POST['og_image'] = $up['url'];
        }
    }

    if ($error === '') {
        $keys = [
            'meta_title', 'meta_description', 'meta_keywords',
            'og_title', 'og_description', 'og_image',
            'google_analytics', 'google_search_console', 'bing_webmaster',
            'google_adsense', 'facebook_pixel',
        ];
        foreach ($keys as $key) {
            $value = trim((string)($_POST[$key] ?? ''));
            save_setting($db, 'seo_settings', $key, $value);
        }
        admin_flash('success', 'SEO settings updated successfully!');
    } else {
        admin_flash('error', $error);
    }
    header('Location: seo-settings.php');
    exit;
}

$seo = load_settings($db, 'seo_settings');
$sitemapFile = $rootDir . '/sitemap.xml';
$robotsFile  = $rootDir . '/robots.txt';

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-magnifying-glass mr-2 text-blue-600"></i>SEO Settings</h1>
    <p class="text-gray-500 mt-1">Meta tags, Open Graph, search-engine verification and tracking IDs.</p>
</div>

<form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
    <?php echo csrf_field(); ?>

    <div class="admin-card p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-5"><i class="fa-solid fa-tags mr-2 text-blue-600"></i>Meta Tags</h3>
        <div class="space-y-5">
            <div>
                <label for="meta_title" class="admin-label">Meta Title</label>
                <input type="text" id="meta_title" name="meta_title" class="admin-input"
                       value="<?php echo e($seo['meta_title'] ?? ''); ?>"
                       placeholder="Facebook Video Downloader - Save FB Videos in Full HD | FB2MATE">
                <p class="text-xs text-gray-500 mt-1">Recommended: 50–60 characters.</p>
            </div>
            <div>
                <label for="meta_description" class="admin-label">Meta Description</label>
                <textarea id="meta_description" name="meta_description" rows="3" class="admin-input"
                          placeholder="Free Facebook video downloader..."><?php echo e($seo['meta_description'] ?? ''); ?></textarea>
                <p class="text-xs text-gray-500 mt-1">Recommended: 150–160 characters.</p>
            </div>
            <div>
                <label for="meta_keywords" class="admin-label">Meta Keywords</label>
                <input type="text" id="meta_keywords" name="meta_keywords" class="admin-input"
                       value="<?php echo e($seo['meta_keywords'] ?? ''); ?>"
                       placeholder="facebook video downloader, fb video download">
            </div>
        </div>
    </div>

    <div class="admin-card p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-5"><i class="fa-brands fa-facebook mr-2 text-blue-600"></i>Open Graph Tags</h3>
        <div class="space-y-5">
            <div>
                <label for="og_title" class="admin-label">OG Title</label>
                <input type="text" id="og_title" name="og_title" class="admin-input" value="<?php echo e($seo['og_title'] ?? ''); ?>">
            </div>
            <div>
                <label for="og_description" class="admin-label">OG Description</label>
                <textarea id="og_description" name="og_description" rows="3" class="admin-input"><?php echo e($seo['og_description'] ?? ''); ?></textarea>
            </div>
            <div>
                <label for="og_image" class="admin-label">OG Image URL</label>
                <input type="text" id="og_image" name="og_image" class="admin-input"
                       value="<?php echo e($seo['og_image'] ?? ''); ?>" placeholder="/assets/images/thumbnail.png or https://...">
                <p class="text-sm text-gray-500 mt-1">Enter a URL directly or upload an image below.</p>
            </div>
            <div>
                <label for="og_image_file" class="admin-label">Upload OG Image</label>
                <input type="file" id="og_image_file" name="og_image_file" accept="image/jpeg,image/png,image/gif,image/webp" class="admin-input bg-white">
                <p class="text-sm text-gray-500 mt-1">Recommended: 1200×630 pixels, max 5MB.</p>
                <?php if (!empty($seo['og_image'])): ?>
                <div class="mt-3 p-3 bg-gray-50 rounded-lg">
                    <p class="text-sm text-gray-600 mb-2">Current OG Image:</p>
                    <img src="<?php echo e($seo['og_image']); ?>" alt="Current OG Image" class="max-w-xs h-auto rounded border">
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="admin-card p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-5"><i class="fa-solid fa-chart-line mr-2 text-green-600"></i>Verification &amp; Tracking</h3>
        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label for="google_analytics" class="admin-label">Google Analytics Measurement ID</label>
                <input type="text" id="google_analytics" name="google_analytics" class="admin-input"
                       value="<?php echo e($seo['google_analytics'] ?? ''); ?>" placeholder="G-XXXXXXXXXX">
            </div>
            <div>
                <label for="google_search_console" class="admin-label">Google Search Console Verification</label>
                <input type="text" id="google_search_console" name="google_search_console" class="admin-input"
                       value="<?php echo e($seo['google_search_console'] ?? ''); ?>" placeholder="google-site-verification code">
            </div>
            <div>
                <label for="bing_webmaster" class="admin-label">Bing Webmaster Verification</label>
                <input type="text" id="bing_webmaster" name="bing_webmaster" class="admin-input"
                       value="<?php echo e($seo['bing_webmaster'] ?? ''); ?>" placeholder="msvalidate.01-xxxxxxxxxx">
            </div>
            <div>
                <label for="google_adsense" class="admin-label">Google AdSense Publisher ID</label>
                <input type="text" id="google_adsense" name="google_adsense" class="admin-input"
                       value="<?php echo e($seo['google_adsense'] ?? ''); ?>" placeholder="ca-pub-xxxxxxxxxx">
            </div>
            <div>
                <label for="facebook_pixel" class="admin-label">Facebook Pixel ID</label>
                <input type="text" id="facebook_pixel" name="facebook_pixel" class="admin-input"
                       value="<?php echo e($seo['facebook_pixel'] ?? ''); ?>" placeholder="1234567890">
            </div>
        </div>
    </div>

    <button type="submit" class="admin-btn admin-btn-primary w-full"><i class="fa-solid fa-floppy-disk"></i>Save Settings</button>
</form>

<div class="admin-card p-6 mt-6">
    <h3 class="text-xl font-bold text-gray-800 mb-2"><i class="fa-solid fa-sitemap mr-2 text-purple-600"></i>Sitemap &amp; Robots.txt Generator</h3>
    <p class="text-gray-600 mb-5">Generate <code>sitemap.xml</code> and <code>robots.txt</code> files for better SEO.</p>

    <div class="grid md:grid-cols-2 gap-4">
        <div class="p-4 border border-gray-200 rounded-xl">
            <h4 class="font-semibold text-gray-700 mb-2"><i class="fa-solid fa-sitemap mr-2 text-green-600"></i>Sitemap</h4>
            <p class="text-sm text-gray-500 mb-3">Includes: homepage, privacy-policy, terms-of-service, contact.</p>
            <form method="POST" class="inline">
                <?php echo csrf_field(); ?>
                <button type="submit" name="generate_sitemap" class="admin-btn admin-btn-ok admin-btn-sm"><i class="fa-solid fa-gear"></i>Generate Sitemap</button>
            </form>
            <?php if (file_exists($sitemapFile)): ?>
                <a href="<?php echo e(app_url('sitemap.xml')); ?>" target="_blank" class="admin-btn admin-btn-soft admin-btn-sm ml-2"><i class="fa-solid fa-eye"></i>View</a>
            <?php endif; ?>
        </div>

        <div class="p-4 border border-gray-200 rounded-xl">
            <h4 class="font-semibold text-gray-700 mb-2"><i class="fa-solid fa-robot mr-2 text-blue-600"></i>Robots.txt</h4>
            <p class="text-sm text-gray-500 mb-3">Blocks: /admin/, /includes/, /api/, /tg/</p>
            <form method="POST" class="inline">
                <?php echo csrf_field(); ?>
                <button type="submit" name="generate_robots" class="admin-btn admin-btn-ok admin-btn-sm"><i class="fa-solid fa-gear"></i>Generate Robots</button>
            </form>
            <?php if (file_exists($robotsFile)): ?>
                <a href="<?php echo e(app_url('robots.txt')); ?>" target="_blank" class="admin-btn admin-btn-soft admin-btn-sm ml-2"><i class="fa-solid fa-eye"></i>View</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (file_exists($sitemapFile) || file_exists($robotsFile)): ?>
    <div class="mt-4 p-3 bg-gray-50 rounded-xl">
        <p class="text-sm text-gray-600">
            <i class="fa-solid fa-circle-info mr-1"></i>
            <?php if (file_exists($sitemapFile)): ?>Sitemap last modified: <?php echo e(date('Y-m-d H:i:s', filemtime($sitemapFile))); ?><?php endif; ?>
            <?php if (file_exists($sitemapFile) && file_exists($robotsFile)): ?> &nbsp;|&nbsp; <?php endif; ?>
            <?php if (file_exists($robotsFile)): ?>Robots.txt last modified: <?php echo e(date('Y-m-d H:i:s', filemtime($robotsFile))); ?><?php endif; ?>
        </p>
    </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
