<?php
/**
 * @File Name: Index - Main Entry File
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Main entry file — renders the homepage, loads admin-managed settings (SEO, site, popup, ads, custom CSS), handles maintenance mode, tracks visitors and provides the download UI.
 */

// Admin-managed settings (DB optional — fails gracefully to defaults)
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/embeds.php';
require_once __DIR__ . '/includes/analytics.php';

$db = getDB();
ensure_schema($db);
$site = load_settings($db, 'site_settings');
$seo = load_settings($db, 'seo_settings');
$system = load_settings($db, 'system_settings');
$paidAdsByPlacement = [];

if ($db->isConnected()) {
    $analytics = new Analytics();
    $analytics->ensureTables();

    if (($system['maintenance_mode'] ?? '0') === '1' && empty($_SESSION['admin_logged_in'])) {
        $msg = $system['maintenance_message'] ?? 'We are currently performing scheduled maintenance. Please check back soon.';
        ?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Under Maintenance</title>
<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;background:#f5f7fc;color:#101828;font-family:system-ui,sans-serif;text-align:center;padding:24px}
h1{font-size:28px;margin:16px 0 8px}p{color:#5c6478;line-height:1.6}</style></head>
<body><div><div style="font-size:56px">🛠️</div><h1>Under Maintenance</h1><p><?php echo e($msg); ?></p></div></body></html>
        <?php
        exit;
    }

    $analytics->trackVisitor();

    foreach ($db->fetchAll("SELECT ad_name, banner_size, placement, ad_code FROM paid_ads WHERE is_enabled = 1 ORDER BY created_at DESC, id DESC") as $p) {
        $paidAdsByPlacement[$p['placement']][] = $p;
    }
}

if (!function_exists('fb_render_paid_ads')) {
    function fb_render_paid_ads(string $placement, array $paidAdsByPlacement): void
    {
        if (empty($paidAdsByPlacement[$placement])) {
            return;
        }
        foreach ($paidAdsByPlacement[$placement] as $ad) {
            echo '<div class="ad-slot ad-slot-' . e($placement) . '" data-ad-name="' . e($ad['ad_name']) . '">';
            echo $ad['ad_code']; // trusted, admin-managed ad code
            echo '</div>';
        }
    }
}

$siteName        = $site['site_name'] ?? 'FB2MATE';
$siteTagline     = $site['site_tagline'] ?? 'Facebook Video Downloader';
$siteDescription = $site['site_description'] ?? 'Free Facebook video downloader. Save public FB videos, Reels and Stories in HD up to 1080p where available.';
$siteLogo        = !empty($site['site_logo']) ? $site['site_logo'] : app_url('assets/images/icon.png');

$metaTitle       = ($seo['meta_title'] ?? '') !== '' ? $seo['meta_title'] : 'Facebook Video Downloader - Save FB Videos in Full HD | ' . $siteName;
$metaDescription = ($seo['meta_description'] ?? '') !== '' ? $seo['meta_description'] : $siteDescription;
$metaKeywords    = $seo['meta_keywords'] ?? 'facebook video downloader, fb video download, facebook reels downloader';
$ogTitle         = ($seo['og_title'] ?? '') !== '' ? $seo['og_title'] : $metaTitle;
$ogDescription   = ($seo['og_description'] ?? '') !== '' ? $seo['og_description'] : $metaDescription;
$ogImage         = ($seo['og_image'] ?? '') !== '' ? $seo['og_image'] : 'assets/images/thumbnail.png';
$ogImage         = absolute_url($ogImage);
$googleAnalytics     = $seo['google_analytics'] ?? '';
$googleSearchConsole = $seo['google_search_console'] ?? '';
$bingWebmaster       = $seo['bing_webmaster'] ?? '';
$googleAdsense       = $seo['google_adsense'] ?? '';
$facebookPixel       = $seo['facebook_pixel'] ?? '';
$customCss           = $system['custom_css'] ?? '';
$canonicalUrl        = site_url('');
$baseUrl             = rtrim($canonicalUrl, '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1" />
<meta name="theme-color" content="#1877F2" />
<meta http-equiv="x-ua-compatible" content="IE=edge" />
<meta name="format-detection" content="telephone=no" />
<meta name="referrer" content="strict-origin-when-cross-origin" />
<?php if ($googleSearchConsole !== ''): ?><meta name="google-site-verification" content="<?php echo e($googleSearchConsole); ?>" />
<?php endif; ?>
<?php if ($bingWebmaster !== ''): ?><meta name="msvalidate.01" content="<?php echo e($bingWebmaster); ?>" />
<?php endif; ?>
<?php if ($googleAdsense !== ''): ?><meta name="google-adsense-account" content="<?php echo e($googleAdsense); ?>" />
<?php endif; ?>

<!-- Primary Search Engine Meta Tags -->
<title><?php echo e($metaTitle); ?></title>
<meta name="description" content="<?php echo e($metaDescription); ?>" />
<meta name="keywords" content="<?php echo e($metaKeywords); ?>" />
<link rel="canonical" href="<?php echo e($canonicalUrl); ?>" />
<link rel="icon" type="image/png" href="<?php echo e($siteLogo); ?>" />
<link rel="apple-touch-icon" href="<?php echo e($siteLogo); ?>" />


<!-- Open Graph Social Media Protocol Tags -->
<meta property="og:site_name" content="<?php echo e($siteName); ?>" />
<meta property="og:url" content="<?php echo e($canonicalUrl); ?>" />
<meta property="og:type" content="website" />
<meta property="og:title" content="<?php echo e($ogTitle); ?>" />
<meta property="og:description" content="<?php echo e($ogDescription); ?>" />
<meta property="og:image" content="<?php echo e($ogImage); ?>" />
<meta property="og:image:width" content="1200" />
<meta property="og:image:height" content="630" />
<meta property="og:image:alt" content="<?php echo e($siteName . ' — ' . $siteTagline); ?>" />
<meta property="og:locale" content="en_US" />

<!-- Twitter Card Communication Tags -->
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:domain" content="<?php echo e(parse_url($canonicalUrl, PHP_URL_HOST)); ?>" />
<meta name="twitter:url" content="<?php echo e($canonicalUrl); ?>" />
<meta name="twitter:title" content="<?php echo e($ogTitle); ?>" />
<meta name="twitter:description" content="<?php echo e($ogDescription); ?>" />
<meta name="twitter:image" content="<?php echo e($ogImage); ?>" />
<meta name="twitter:image:alt" content="<?php echo e($siteName . ' — ' . $siteTagline); ?>" />

<!-- Performance: Preload critical brand font in WOFF2 for fastest rendering -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Anton&family=Poppins:wght@500;600;700;800&display=swap" rel="stylesheet"></noscript>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>

<!-- Structured Data: Unified @graph — WebSite + WebApplication + FAQPage -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "WebSite",
      "@id": "<?php echo e($baseUrl); ?>/#website",
      "url": "<?php echo e($baseUrl); ?>/",
      "name": "<?php echo e($siteName); ?>",
      "description": "<?php echo e($siteDescription); ?>",
      "inLanguage": "en-US"
    },
    {
      "@type": "WebApplication",
      "@id": "<?php echo e($baseUrl); ?>/#software",
      "name": "<?php echo e($siteName . ' - ' . $siteTagline); ?>",
      "url": "<?php echo e($baseUrl); ?>/",
      "image": "<?php echo e($ogImage); ?>",
      "screenshot": "<?php echo e($ogImage); ?>",
      "thumbnailUrl": "<?php echo e($ogImage); ?>",
      "description": "Free Facebook video downloader online. Save public FB videos, Reels and Stories in HD up to 1080p where available. No installation, no login required.",
      "applicationCategory": "UtilitiesApplication",
      "operatingSystem": "Windows, macOS, Linux, Android, iOS, ChromeOS",
      "browserRequirements": "Requires HTML5 compatible web browser",
      "offers": {
        "@type": "Offer",
        "price": "0.00",
        "priceCurrency": "USD"
      }
    },
    {
      "@type": "FAQPage",
      "@id": "<?php echo e($baseUrl); ?>/#faq",
      "mainEntity": [
        {
          "@type": "Question",
          "name": "Is it free to download Facebook videos using FB2MATE?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Yes, FB2MATE is free to use. You can download public Facebook videos, Reels and Stories in the quality Facebook provides (SD, HD 720p or Full HD 1080p where available) without registering an account."
          }
        },
        {
          "@type": "Question",
          "name": "How do I download a Facebook video in HD quality?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Copy the Facebook video link, paste it into the input box on FB2MATE, and click Download Now. Choose HD or SD, whichever Facebook provides for that video, to save it to your device."
          }
        },
        {
          "@type": "Question",
          "name": "Does FB2MATE support downloading Facebook Reels and Stories?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Yes, FB2MATE fully supports downloading Facebook Reels and Stories. Paste the reel or story URL into the search box, click download, and choose the output format and resolution you want."
          }
        },
        {
          "@type": "Question",
          "name": "Can I download private Facebook videos?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "No. FB2MATE can only access videos that are public. Private, friends-only and closed-group videos cannot be downloaded, and FB2MATE never asks for your Facebook login."
          }
        },
        {
          "@type": "Question",
          "name": "Where are the downloaded Facebook videos saved on my device?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "The files are automatically saved in the default Downloads folder of your web browser, unless you have configured your browser settings to ask where to save files before downloading."
          }
        },
        {
          "@type": "Question",
          "name": "Is it completely safe to use FB2MATE?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "FB2MATE never asks for your Facebook password or login. The link you paste is sent to our server only to find the public video file. Only download content you own or have permission to save."
          }
        },
        {
          "@type": "Question",
          "name": "What video formats and qualities are available?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Videos are available in MP4 format. Depending on the original video, you can choose Full HD 1080p, HD 720p, or SD quality. Higher quality files are larger; SD files are smaller and download faster."
          }
        },
        {
          "@type": "Question",
          "name": "Is FB2MATE affiliated with Facebook or Meta?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "No. FB2MATE is an independently operated tool and is not affiliated with, endorsed by, or connected to Facebook or Meta Platforms Inc."
          }
        }
      ]
    }
  ]
}
</script>

<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg:         #F5F7FC;
    --bg-soft:    #EEF2FC;
    --surface:    #FFFFFF;
    --surface-2:  #F7F9FF;
    --border:     #E4E9F7;
    --border-2:   #D2DAF1;
    --primary:    #1877F2;
    --primary-2:  #0D5FD1;
    --purple:     #7C5CFC;
    --gold:       #D6941C;
    --gold-bg:    #FDF3E1;
    --text:       #101828;
    --text-dim:   #5C6478;
    --text-faint: #9AA2B8;
    --hd:         #12A876;
    --hd-bg:      #E5F8F0;
    --sd:         #DA8A1B;
    --sd-bg:      #FCF1DE;
    --error:      #E1364D;
    --error-bg:   #FDEBEE;
    --radius-lg:  22px;
    --radius-md:  16px;
    --radius-sm:  12px;
    --shadow-soft: 0 4px 20px rgba(30,50,110,0.06);
    --shadow-lift: 0 24px 60px -18px rgba(30,50,110,0.18);
  }

  html { scroll-behavior: smooth; }

  body {
    min-height: 100vh;
    background:
      radial-gradient(ellipse 800px 460px at 12% -8%, rgba(24,119,242,0.10), transparent 60%),
      radial-gradient(ellipse 700px 480px at 100% 5%, rgba(124,92,252,0.08), transparent 55%),
      radial-gradient(ellipse 600px 400px at 50% 100%, rgba(214,148,28,0.06), transparent 60%),
      var(--bg);
    color: var(--text);
    font-family: 'Poppins', 'Segoe UI', sans-serif;
    font-weight: 500;
    overflow-x: hidden;
    position: relative;
    display: flex;
    flex-direction: column;
  }

  /* ---------- HEADER BAR ---------- */
  .header {
    background: linear-gradient(135deg, var(--surface) 0%, rgba(255,255,255,0.98) 100%);
    backdrop-filter: blur(12px);
    border-bottom: 1px solid var(--border);
    padding: 0;
    position: sticky;
    top: 0;
    z-index: 999;
    box-shadow: var(--shadow-soft);
  }

  .header-content {
    max-width: 760px;
    margin: 0 auto;
    width: 100%;
    padding: 12px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .header-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
    color: var(--text);
    flex-shrink: 0;
  }

  .header-brand-mark {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    background: linear-gradient(145deg, var(--primary), var(--primary-2));
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 16px;
    flex-shrink: 0;
    box-shadow: 0 6px 14px -3px rgba(24,119,242,0.4);
    transition: transform 0.3s ease;
  }

  .header-brand-mark-img {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    flex-shrink: 0;
    box-shadow: 0 6px 14px -3px rgba(24,119,242,0.4);
    transition: transform 0.3s ease;
    object-fit: contain;
    display: block;
  }

  .header-brand:hover .header-brand-mark,
  .header-brand:hover .header-brand-mark-img {
    transform: scale(1.05);
  }

  .header-brand-name {
    font-family: 'Poppins', sans-serif;
    font-weight: 800;
    font-size: 17px;
    letter-spacing: -0.3px;
    color: var(--text);
    background: linear-gradient(120deg, var(--primary), var(--primary-2));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
  }

  .header-brand-copy {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
  }

  .header-brand-tagline {
    display: block;
    margin-top: 1px;
    color: var(--text-dim);
    font-size: 9px;
    line-height: 1.2;
    font-weight: 600;
    letter-spacing: 0.1px;
  }

  .header-links {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .header-link {
    font-size: 13px;
    font-weight: 600;
    color: var(--text-dim);
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.2,0.7,0.3,1);
    padding: 8px 14px;
    border-radius: 8px;
    white-space: nowrap;
    display: flex;
    align-items: center;
    gap: 5px;
  }

  .header-link:hover {
    color: var(--primary);
    background: rgba(24,119,242,0.08);
    transform: translateY(-1px);
  }

  /* Hamburger Menu */
  .hamburger {
    display: none;
    flex-direction: column;
    gap: 5px;
    background: none;
    border: none;
    cursor: pointer;
    padding: 8px;
    z-index: 1000;
  }

  .hamburger span {
    width: 24px;
    height: 2.5px;
    background: var(--text);
    border-radius: 2px;
    transition: all 0.3s ease;
  }

  .hamburger.active span:nth-child(1) {
    transform: rotate(45deg) translate(8px, 8px);
  }

  .hamburger.active span:nth-child(2) {
    opacity: 0;
  }

  .hamburger.active span:nth-child(3) {
    transform: rotate(-45deg) translate(7px, -7px);
  }

  /* Mobile Menu */
  .mobile-menu {
    display: none;
    position: fixed;
    top: 56px;
    left: 0;
    right: 0;
    width: 100%;
    max-width: 100%;
    background: linear-gradient(135deg, var(--surface) 0%, var(--surface-2) 100%);
    border-bottom: 1px solid var(--border);
    padding: 12px 16px;
    flex-direction: column;
    gap: 6px;
    animation: slideDown 0.3s cubic-bezier(0.2,0.7,0.3,1);
    z-index: 998;
    box-shadow: 0 8px 24px rgba(30,50,110,0.12);
    max-height: calc(100vh - 56px);
    overflow-y: auto;
  }

  .mobile-menu.active {
    display: flex;
  }

  @keyframes slideDown {
    from {
      opacity: 0;
      transform: translateY(-10px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .mobile-menu .header-link {
    width: 100%;
    padding: 12px 14px;
    border-radius: 8px;
    font-size: 14px;
    justify-content: flex-start;
    transition: all 0.2s ease;
  }

  .mobile-menu .header-link:hover {
    background: rgba(24,119,242,0.12);
    transform: translateX(4px);
  }

  /* Responsive */
  @media (max-width: 640px) {
    .header-content {
      position: relative;
      justify-content: space-between;
    }

    .header-brand {
      position: static;
      transform: none;
    }

    .header-brand-copy {
      position: absolute;
      left: 50%;
      top: 50%;
      width: max-content;
      max-width: calc(100% - 180px);
      transform: translate(-50%, -50%);
      align-items: center;
      text-align: center;
    }

    .header-links {
      display: none;
    }

    .hamburger {
      display: flex;
    }

    .header-brand-name {
      font-family: 'Anton', 'Poppins', sans-serif;
      font-size: 26px;
      line-height: 1;
      letter-spacing: 0.8px;
      font-weight: 400;
      display: inline-block;
      align-self: center;
      transform: scaleX(1.12);
      transform-origin: center center;
    }

    .header-brand-tagline {
      display: block;
      margin-top: 3px;
      color: var(--text-dim);
      font-size: 8.5px;
      line-height: 1.15;
      font-weight: 700;
      letter-spacing: 0.15px;
      white-space: nowrap;
    }

    .header-brand-mark,
    .header-brand-mark-img {
      width: 38px;
      height: 38px;
      font-size: 14px;
    }

    .header-content {
      padding: 12px 16px;
    }
  }

  /* ---------- MAIN CONTENT ---------- */
  .main-wrapper {
    flex: 1;
  }

  .blob { position: fixed; border-radius: 50%; pointer-events: none; z-index: 0; filter: blur(10px); }
  .blob-1 {
    top: -160px; left: -160px; width: 420px; height: 420px;
    background: radial-gradient(circle, rgba(24,119,242,0.14) 0%, transparent 70%);
    animation: float-1 14s ease-in-out infinite;
  }
  .blob-2 {
    bottom: -120px; right: -140px; width: 380px; height: 380px;
    background: radial-gradient(circle, rgba(124,92,252,0.12) 0%, transparent 70%);
    animation: float-2 16s ease-in-out infinite;
  }
  @keyframes float-1 { 0%,100% { transform: translate(0,0); } 50% { transform: translate(30px, 40px); } }
  @keyframes float-2 { 0%,100% { transform: translate(0,0); } 50% { transform: translate(-30px, -30px); } }

  @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
  .fade-in { animation: fadeUp 0.6s cubic-bezier(0.2,0.7,0.3,1) both; }
  .fade-in.d1 { animation-delay: 0.05s; }
  .fade-in.d2 { animation-delay: 0.12s; }
  .fade-in.d3 { animation-delay: 0.2s; }

  .wrapper {
    max-width: 760px;
    margin: 0 auto;
    width: 100%;
    padding: 40px 24px 80px;
    position: relative;
    z-index: 1;
  }

  /* ---------- FOOTER ---------- */
  .footer {
    background: linear-gradient(135deg, var(--surface) 0%, rgba(255,255,255,0.95) 100%);
    border-top: 1px solid var(--border);
    padding: 32px 24px;
    margin-top: auto;
    text-align: center;
  }

  .footer-content {
    max-width: 760px;
    margin: 0 auto;
  }

  .footer-links-section {
    margin-bottom: 24px;
    text-align: center;
  }

  .footer-text {
    font-size: 13px;
    color: var(--text-dim);
    line-height: 1.6;
    margin-bottom: 16px;
    text-align: center;
  }

  .footer-nav {
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 16px;
    justify-content: center;
  }

  .footer-nav-link {
    font-size: 12px;
    color: var(--primary);
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s;
    padding: 6px 12px;
    border-radius: 6px;
  }

  .footer-nav-link:hover {
    background: rgba(24,119,242,0.1);
    color: var(--primary-2);
  }

  .footer-credit {
    font-size: 12px;
    color: var(--text-faint);
    font-weight: 600;
    padding-top: 16px;
    border-top: 1px solid var(--border);
  }

  .footer-credit a {
    color: var(--primary);
    text-decoration: none;
    transition: all 0.3s;
  }

  .footer-credit a:hover {
    color: var(--primary-2);
    text-decoration: underline;
  }

  /* Footer Responsive */
  @media (max-width: 480px) {
    .footer {
      padding: 24px 16px;
    }

    .footer-text {
      font-size: 12px;
    }

    .footer-nav {
      gap: 8px;
    }

    .footer-nav-link {
      font-size: 11px;
      padding: 4px 8px;
    }

    .footer-credit {
      font-size: 11px;
      margin-top: 12px;
    }
  }

  /* ---------- Top bar ---------- */
  .topbar {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 40px;
  }
  .brand { display: flex; align-items: center; gap: 10px; }
  .brand-mark {
    width: 38px; height: 38px; border-radius: 11px;
    background: linear-gradient(145deg, var(--primary), var(--primary-2));
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 8px 18px -4px rgba(24,119,242,0.45);
    color: #fff; font-size: 16px;
    flex-shrink: 0;
  }
  .brand-name { font-family: 'Poppins', sans-serif; font-weight: 800; font-size: 18px; letter-spacing: -0.3px; color: var(--text); }
  .brand-name span { color: var(--primary); }
  .verified-chip {
    display: flex; align-items: center; gap: 6px;
    font-size: 12px; font-weight: 700; color: var(--gold);
    background: var(--gold-bg);
    border: 1px solid rgba(214,148,28,0.25);
    padding: 7px 13px; border-radius: 100px;
    letter-spacing: 0.01em;
  }
  .verified-chip i { animation: sparkle 2.4s ease-in-out infinite; }

  .topbar-right { display: flex; align-items: center; gap: 10px; }
  .lang-switch {
    display: flex; align-items: center; gap: 6px;
    font-size: 12.5px; font-weight: 700; color: var(--text-dim);
    text-decoration: none;
    background: var(--surface); border: 1px solid var(--border);
    padding: 7px 12px; border-radius: 100px;
    transition: color 0.15s, border-color 0.15s, transform 0.15s;
  }
  .lang-switch:hover { color: var(--primary); border-color: var(--primary); transform: translateY(-1px); }
  .lang-switch i { font-size: 11px; color: var(--primary); }
  @keyframes sparkle { 0%,100% { transform: scale(1); opacity: 1; } 50% { transform: scale(1.2); opacity: 0.7; } }

  /* ---------- Hero ---------- */
  .hero { text-align: center; margin-bottom: 32px; }
  .eyebrow {
    display: inline-flex; align-items: center; gap: 6px;
    font-size: 12px; font-weight: 700;
    color: var(--primary); text-transform: uppercase; letter-spacing: 0.13em;
    margin-bottom: 16px;
    background: rgba(24,119,242,0.08);
    padding: 6px 14px; border-radius: 100px;
  }
  h1 {
    font-family: 'Anton', 'Poppins', sans-serif; font-weight: 400;
    font-size: clamp(32px, 7vw, 46px);
    letter-spacing: 0.2px; line-height: 1.12; color: var(--text);
    text-transform: uppercase;
    margin-bottom: 16px;
  }
  h1 .grad {
    background: linear-gradient(120deg, var(--primary), var(--purple));
    -webkit-background-clip: text; -webkit-text-fill-color: transparent;
  }
  .hero p {
    color: var(--text-dim); font-size: 15.5px; line-height: 1.65; font-weight: 500;
    max-width: 560px; margin: 0 auto;
  }

  .trust-strip {
    display: flex; justify-content: center; flex-wrap: wrap;
    gap: 10px; margin-top: 24px;
  }
  .trust-item {
    display: flex; align-items: center; gap: 7px;
    font-size: 12.5px; color: var(--text-dim); font-weight: 600;
    background: var(--surface);
    border: 1px solid var(--border);
    box-shadow: var(--shadow-soft);
    padding: 8px 14px 8px 12px; border-radius: 100px;
  }
  .trust-item i { color: var(--hd); font-size: 12px; }

  /* ---------- Card ---------- */
  .card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 28px;
    margin-bottom: 32px;
    box-shadow: var(--shadow-lift);
    position: relative;
  }

  label.field-label {
    display: flex; align-items: center; gap: 8px;
    font-size: 12.5px; font-weight: 700;
    color: var(--text-dim);
    text-transform: uppercase; letter-spacing: 0.08em;
    margin-bottom: 12px;
  }
  label.field-label i { color: var(--primary); }

  .input-row { display: flex; gap: 10px; }

  .input-shell {
    flex: 1; position: relative;
    background: var(--surface-2);
    border: 1.5px solid var(--border-2);
    border-radius: var(--radius-sm);
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
    display: flex; align-items: center;
  }
  .input-shell:focus-within {
    border-color: var(--primary);
    background: #fff;
    box-shadow: 0 0 0 4px rgba(24,119,242,0.12);
  }
  .input-shell > i { margin-left: 15px; color: var(--text-faint); flex-shrink: 0; font-size: 14px; }

  .paste-btn {
    flex-shrink: 0;
    display: flex; align-items: center; gap: 6px;
    margin-right: 6px;
    background: rgba(24,119,242,0.09);
    color: var(--primary);
    border: none; border-radius: 8px;
    padding: 8px 12px;
    font-family: inherit; font-weight: 700; font-size: 12.5px;
    cursor: pointer;
    transition: background 0.15s, transform 0.15s;
  }
  .paste-btn:hover { background: rgba(24,119,242,0.17); transform: translateY(-1px); }
  .paste-btn:active { transform: translateY(0) scale(0.96); }
  .paste-btn i { font-size: 12px; }
  .paste-btn.pasted { background: var(--hd-bg); color: var(--hd); }

  input[type="text"], input[type="url"] {
    width: 100%; background: transparent; border: none; outline: none;
    padding: 15px 8px 15px 11px; font-size: 14.5px; color: var(--text);
    font-family: inherit; font-weight: 500; min-width: 0;
  }
  input[type="text"]::placeholder { color: #7A8299; }
  .clear-btn { display:none; flex-shrink:0; width:30px; height:30px; margin-right:4px; border:none; border-radius:50%; background:rgba(16,24,40,0.06); color:var(--text-dim); cursor:pointer; font-size:13px; align-items:center; justify-content:center; }
  .clear-btn.show { display:flex; }
  .clear-btn:hover { background:rgba(225,54,77,0.12); color:var(--error); }
  .tool-disclaimer { margin-top:14px; font-size:12px; line-height:1.55; color:var(--text-dim); text-align:center; }
  section[id] { scroll-margin-top: 84px; }

  .btn {
    background: linear-gradient(100deg, #1877F2 0%, #146CF0 48%, #7C5CFC 100%);
    background-size: 220% 100%;
    animation: btn-gradient 4s ease infinite;
    color: #fff; border: none; border-radius: var(--radius-sm);
    padding: 0 24px; font-size: 14.5px; font-weight: 700;
    cursor: pointer; white-space: nowrap;
    display: flex; align-items: center; justify-content: center; gap: 9px;
    min-width: 156px; min-height: 52px;
    font-family: 'Poppins', sans-serif; letter-spacing: 0.01em;
    box-shadow: 0 12px 26px -8px rgba(24,119,242,0.5), inset 0 1px rgba(255,255,255,0.18);
    transition: transform 0.15s, box-shadow 0.15s, opacity 0.15s;
    position: relative; overflow: hidden;
  }
  @keyframes btn-gradient { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
  .btn::after {
    content: ""; position: absolute; top: 0; left: -60%; width: 40%; height: 100%;
    background: linear-gradient(120deg, transparent, rgba(255,255,255,0.45), transparent);
    transform: skewX(-20deg);
    animation: shine 3s ease-in-out infinite;
  }
  @keyframes shine { 0% { left: -60%; } 40%,100% { left: 130%; } }
  .btn:hover:not(:disabled) { transform: translateY(-2px) scale(1.015); box-shadow: 0 16px 32px -8px rgba(24,119,242,0.6); }
  .btn:active:not(:disabled) { transform: translateY(0) scale(0.99); }
  .btn:disabled { opacity: 0.75; cursor: not-allowed; }
  .btn i.fa-download { animation: bob 1.6s ease-in-out infinite; }
  @keyframes bob { 0%,100% { transform: translateY(0); } 50% { transform: translateY(2px); } }

  .error-box {
    margin-top: 14px; display: none; align-items: flex-start; gap: 10px;
    background: var(--error-bg);
    border: 1px solid rgba(225,54,77,0.25);
    border-radius: var(--radius-sm);
    padding: 13px 15px;
    font-size: 13.5px; color: var(--error); line-height: 1.5; font-weight: 500;
  }
  .error-box.show { display: flex; animation: fadeUp 0.3s ease both; }
  .error-box i { flex-shrink: 0; margin-top: 2px; }

  .hints { margin-top: 16px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
  .hints span {
    font-size: 11.5px; color: var(--text-dim); font-weight: 600;
    background: linear-gradient(135deg, var(--surface), var(--surface-2));
    border: 1px solid var(--border);
    padding: 9px 10px; border-radius: 10px;
    display: flex; align-items: center; justify-content: flex-start; gap: 7px;
    min-width: 0;
    box-shadow: 0 4px 12px -8px rgba(30,50,110,0.18);
  }
  .hints span i {
    width: 22px; height: 22px; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 7px;
    background: rgba(24,119,242,0.09);
    color: var(--primary); font-size: 9px;
  }

  /* progress ticker */
  .progress-track { margin-top: 18px; display: none; flex-direction: column; gap: 10px; }
  .progress-track.show { display: flex; animation: fadeUp 0.3s ease both; }
  .progress-bar { height: 6px; width: 100%; border-radius: 6px; overflow: hidden; background: var(--bg-soft); }
  .progress-bar-fill {
    height: 100%; width: 8%; border-radius: 6px;
    background: linear-gradient(90deg, var(--primary), var(--purple));
    background-size: 200% 100%;
    animation: btn-gradient 2s ease infinite;
    transition: width 0.5s cubic-bezier(0.4,0,0.2,1);
  }
  .progress-label { font-size: 12.5px; color: var(--text-dim); font-weight: 600; display: flex; align-items: center; gap: 7px; }
  .progress-label i { color: var(--primary); animation: spin-slow 1.2s linear infinite; }
  @keyframes spin-slow { to { transform: rotate(360deg); } }

  /* ---------- Steps ---------- */
  .steps-section { margin-bottom: 36px; }
  .steps-heading {
    font-family: 'Poppins', sans-serif; font-weight: 800; font-size: 19px;
    color: var(--text); letter-spacing: -0.01em;
    margin-bottom: 18px; text-align: center;
  }
  .steps { display: flex; flex-direction: column; gap: 2px; position: relative; }
  .step {
    display: flex; align-items: flex-start; gap: 16px;
    padding: 16px; position: relative;
    background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--radius-md); margin-bottom: 10px;
    box-shadow: var(--shadow-soft);
    transition: transform 0.2s, box-shadow 0.2s;
  }
  .step:hover { transform: translateY(-2px); box-shadow: 0 10px 26px -10px rgba(30,50,110,0.16); }
  .step-num {
    flex-shrink: 0; width: 42px; height: 42px; border-radius: 12px;
    background: linear-gradient(145deg, rgba(24,119,242,0.12), rgba(124,92,252,0.10));
    border: 1px solid var(--border-2);
    display: flex; align-items: center; justify-content: center;
    font-family: 'Anton', sans-serif; font-size: 17px; color: var(--primary);
  }
  .step-title { font-weight: 700; font-size: 14.5px; margin-bottom: 3px; color: var(--text); }
  .step-desc  { font-size: 13px; color: var(--text-dim); line-height: 1.5; font-weight: 500; }

  /* ---------- Features ---------- */
  .features-section { margin-bottom: 36px; }
  .features-grid {
    display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px;
  }
  .feature-card {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--radius-md); padding: 18px;
    box-shadow: var(--shadow-soft);
    transition: transform 0.2s, box-shadow 0.2s;
  }
  .feature-card:hover { transform: translateY(-2px); box-shadow: 0 10px 26px -10px rgba(30,50,110,0.16); }
  .feature-icon {
    width: 38px; height: 38px; border-radius: 10px;
    background: linear-gradient(145deg, rgba(24,119,242,0.12), rgba(124,92,252,0.10));
    display: flex; align-items: center; justify-content: center;
    color: var(--primary); font-size: 15px; margin-bottom: 10px;
  }
  .feature-title { font-weight: 700; font-size: 13.5px; margin-bottom: 4px; color: var(--text); }
  .feature-desc { font-size: 12.5px; color: var(--text-dim); line-height: 1.5; font-weight: 500; }

  /* ---------- Result ---------- */
  #result-section { display: none; flex-direction: column; gap: 20px; }
  #result-section.show { display: flex; animation: fadeUp 0.4s ease both; }

  .video-wrap {
    position: relative; border-radius: var(--radius-md); overflow: hidden;
    border: 1px solid var(--border); box-shadow: var(--shadow-soft);
    height: 240px;
    background: #0b0e14;
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
  }
  .video-wrap video { width: 100%; height: 100%; object-fit: contain; display: block; background: #0b0e14; }
  .preview-thumb { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; background: #0b0e14; display: none; z-index: 1; }
  .preview-thumb.show { display: block; }
  .video-wrap.playing .preview-thumb { display: none; }

  .video-wrap .thumb-fallback {
    display: none; flex-direction: column; align-items: center; gap: 8px;
    color: var(--text-faint); font-size: 13px; font-weight: 600;
    position: absolute; inset: 0; justify-content: center;
    background: linear-gradient(135deg, var(--surface-2), var(--bg-soft));
  }
  .video-wrap .thumb-fallback i { font-size: 26px; color: var(--border-2); }
  .video-wrap.no-video .thumb-fallback { display: flex; }
  .video-wrap.no-video .video-overlay,
  .video-wrap.no-video .ready-badge,
  .video-wrap.no-video .video-progress-bar { display: none; }

  .video-overlay {
    position: absolute; inset: 0;
    display: flex; align-items: center; justify-content: center;
    background: linear-gradient(180deg, rgba(0,0,0,0.05), rgba(0,0,0,0.4));
    transition: opacity 0.25s ease;
    z-index: 2;
  }
  .video-wrap.playing .video-overlay { opacity: 0; }
  .video-wrap.playing:hover .video-overlay,
  .video-wrap.playing:focus-within .video-overlay { opacity: 1; }

  .play-pause-btn {
    width: 62px; height: 62px; border-radius: 50%;
    background: rgba(255,255,255,0.92);
    border: none; cursor: pointer;
    display: flex; align-items: center; justify-content: center;
    color: var(--primary); font-size: 22px;
    box-shadow: 0 10px 26px -6px rgba(0,0,0,0.4);
    transition: transform 0.15s;
  }
  .play-pause-btn:hover { transform: scale(1.08); }
  .play-pause-btn:active { transform: scale(0.96); }
  .play-pause-btn i.fa-play { margin-left: 3px; }

  .video-wrap.buffering::after {
    content: ""; position: absolute; z-index: 3;
    width: 34px; height: 34px;
    border: 3px solid rgba(255,255,255,0.35); border-top-color: #fff;
    border-radius: 50%; animation: spin-slow 0.8s linear infinite;
  }

  .video-progress-bar {
    position: absolute; left: 0; right: 0; bottom: 0; height: 6px;
    background: rgba(255,255,255,0.25); z-index: 4; cursor: pointer;
  }
  .video-progress-fill {
    height: 100%; width: 0%;
    background: linear-gradient(90deg, var(--primary), var(--purple));
    transition: width 0.1s linear;
  }

  .ready-badge {
    position: absolute; top: 10px; left: 10px; z-index: 4;
    display: flex; align-items: center; gap: 5px;
    background: rgba(18,168,118,0.92);
    color: #fff; font-size: 11px; font-weight: 700;
    padding: 6px 11px; border-radius: 100px; letter-spacing: 0.03em;
  }

  .video-meta { display: flex; flex-direction: column; gap: 4px; }
  .video-title { font-family: 'Poppins', sans-serif; font-weight: 700; font-size: 16.5px; line-height: 1.4; color: var(--text); }
  .video-id    { font-size: 12px; color: var(--text-faint); font-weight: 500; }

  .link-list-heading {
    font-size: 12px; font-weight: 700; color: var(--text-dim);
    text-transform: uppercase; letter-spacing: 0.08em;
  }
  .link-list { display: flex; flex-direction: column; gap: 10px; margin-top: 10px; }

  .dl-btn {
    display: flex; align-items: center; gap: 13px;
    padding: 16px; border-radius: var(--radius-md);
    text-decoration: none; font-family: inherit;
    transition: transform 0.18s, border-color 0.18s, box-shadow 0.18s;
    position: relative; overflow: hidden;
  }
  .dl-btn:hover { transform: translateY(-2px) scale(1.01); }
  .dl-btn .icon-box {
    width: 42px; height: 42px; border-radius: 11px; flex-shrink: 0;
    display: flex; align-items: center; justify-content: center; font-size: 17px;
  }
  .dl-btn .labels { display: flex; flex-direction: column; gap: 1px; }
  .dl-btn .q-title { font-weight: 700; font-size: 14.5px; }
  .dl-btn .q-desc  { font-size: 12px; font-weight: 500; opacity: 0.8; }
  .dl-btn .arrow { margin-left: auto; flex-shrink: 0; transition: transform 0.18s; }
  .dl-btn:hover .arrow { transform: translateX(3px); }

  .dl-btn.hd {
    background: var(--hd-bg);
    border: 1.5px solid rgba(18,168,118,0.28);
    color: var(--hd);
    box-shadow: 0 4px 16px -6px rgba(18,168,118,0.25);
  }
  .dl-btn.hd:hover { border-color: rgba(18,168,118,0.5); box-shadow: 0 10px 22px -8px rgba(18,168,118,0.35); }
  .dl-btn.hd .icon-box { background: rgba(18,168,118,0.14); }

  .dl-btn.sd {
    background: var(--sd-bg);
    border: 1.5px solid rgba(218,138,27,0.28);
    color: var(--sd);
    box-shadow: 0 4px 16px -6px rgba(218,138,27,0.22);
  }
  .dl-btn.sd:hover { border-color: rgba(218,138,27,0.5); box-shadow: 0 10px 22px -8px rgba(218,138,27,0.32); }
  .dl-btn.sd .icon-box { background: rgba(218,138,27,0.14); }

  .reset-btn {
    background: var(--surface-2);
    border: 1px solid var(--border-2);
    color: var(--text-dim); border-radius: var(--radius-sm);
    padding: 12px 18px; font-size: 13px; font-weight: 700;
    cursor: pointer; font-family: inherit;
    align-self: flex-start;
    display: flex; align-items: center; gap: 8px;
    transition: border-color 0.15s, color 0.15s, transform 0.15s;
  }
  .reset-btn:hover { border-color: var(--primary); color: var(--primary); transform: translateY(-1px); }

  .spinner { display: none; }
  .spinner.show { display: block; }
  .btn-label { display: flex; align-items: center; gap: 9px; }

  /* ---------- FAQ ---------- */
  .faq-section { margin-bottom: 36px; }
  .faq-item {
    background: var(--surface); border: 1px solid var(--border);
    border-radius: var(--radius-md); margin-bottom: 10px; overflow: hidden;
    box-shadow: var(--shadow-soft);
  }
  .faq-item summary {
    list-style: none; cursor: pointer; padding: 17px 18px;
    display: flex; align-items: center; justify-content: space-between; gap: 12px;
    font-weight: 700; font-size: 14px; color: var(--text);
  }
  .faq-item summary::-webkit-details-marker { display: none; }
  .faq-item summary i.chev { transition: transform 0.2s; color: var(--text-dim); flex-shrink: 0; }
  .faq-item[open] summary i.chev { transform: rotate(180deg); color: var(--primary); }
  .faq-item .faq-body {
    padding: 0 18px 17px; font-size: 13.5px; color: var(--text-dim); line-height: 1.65; font-weight: 500;
  }

  /* ---------- Footer ---------- */
  footer {
    text-align: center; font-size: 12px; color: var(--text-faint); font-weight: 500;
    display: flex; flex-direction: column; gap: 9px; align-items: center;
  }
  footer .disclaimer { max-width: 420px; line-height: 1.6; }
  footer .credit { display: flex; align-items: center; gap: 6px; font-weight: 700; color: var(--text-dim); }
  footer .credit i { color: var(--gold); font-size: 10px; }

  /* ---------- Desktop (large screens) ---------- */
  @media (min-width: 900px) {
    .wrapper { max-width: 720px; padding-top: 56px; }
    .card { padding: 34px; }
    .hero p { font-size: 16.5px; }
    .step:hover { transform: translateY(-3px); }
  }

  /* ---------- Tablet / small desktop ---------- */
  @media (max-width: 768px) {
    .wrapper { max-width: 560px; }
  }

  /* ---------- Mobile ---------- */
  @media (max-width: 600px) {
    .wrapper { padding: 28px 18px 60px; }
    .topbar { flex-wrap: wrap; gap: 10px; margin-bottom: 30px; }
    .card { padding: 22px; }
    .blob-1 { width: 300px; height: 300px; top: -120px; left: -120px; }
    .blob-2 { width: 260px; height: 260px; bottom: -90px; right: -100px; }
    .faq-item summary { font-size: 13.5px; }
  }

  @media (max-width: 480px) {
    .wrapper { padding: 24px 15px 56px; }
    .input-row { flex-direction: column; }
    .btn { min-width: unset; width: 100%; min-height: 52px; border-radius: 14px; font-size: 15px; }
    .card { padding: 18px; border-radius: var(--radius-md); }
    .trust-strip { gap: 7px; }
    .trust-item { font-size: 11px; padding: 6px 10px; }
    .verified-chip span, .verified-chip { font-size: 11px; padding: 6px 10px; }
    .brand-name { font-size: 16.5px; }
    h1 { font-size: clamp(26px, 8vw, 34px); line-height: 1.18; }
    .hero p { font-size: 14px; padding: 0 4px; }
    .step { padding: 13px; gap: 12px; }
    .step-num { width: 36px; height: 36px; font-size: 15px; }
    .dl-btn { padding: 14px; gap: 11px; }
    .dl-btn .icon-box { width: 38px; height: 38px; font-size: 15px; }
    .features-grid { grid-template-columns: 1fr; }
    footer .disclaimer { font-size: 11.5px; }
  }

  @media (max-width: 360px) {
    .header-brand-name {
      font-size: 24px;
    }
    .hints { gap: 6px; }
    .hints span { font-size: 10.5px; padding: 7px 8px; }
    .trust-strip { flex-direction: column; align-items: stretch; }
    .trust-item { justify-content: center; }
    .paste-label { display: none; }
    .paste-btn { padding: 8px 10px; }
    .lang-switch span { display: none; }
    .lang-switch { padding: 7px 9px; }
  }

  @media (prefers-reduced-motion: reduce) {
    * { animation-duration: 0.001ms !important; animation-iteration-count: 1 !important; transition-duration: 0.001ms !important; }
  }

  /* ---------- ADMIN MANAGED: POPUP & ADS ---------- */
  .ad-box { margin: 18px 0; display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; }
  .ad-slot { max-width: 100%; }
  .ad-slot iframe { max-width: 100%; border: 0; }
  .embed-frame { width: min(100%, 32rem); aspect-ratio: 16 / 9; overflow: hidden; background: #000; border-radius: 14px; }
  .embed-frame iframe { width: 100%; height: 100%; border: 0; display: block; }
  .fb-popup-overlay {
    position: fixed; inset: 0; z-index: 2147483000; display: none;
    align-items: center; justify-content: center; padding: 18px;
    background: rgba(10, 16, 32, 0.62); backdrop-filter: blur(4px);
  }
  .fb-popup-overlay.open { display: flex; }
  .fb-popup-box {
    position: relative; width: 100%; max-width: 420px; max-height: 90vh; overflow-y: auto;
    background: #fff; border-radius: 22px; padding: 24px 22px 20px;
    box-shadow: 0 30px 70px -20px rgba(0, 0, 0, .55);
    font-family: 'Poppins', 'Segoe UI', sans-serif; color: #101828;
    animation: fadeUp .28s cubic-bezier(.2,.7,.3,1) both;
  }
  .fb-popup-close {
    position: absolute; top: 12px; right: 12px; width: 34px; height: 34px;
    border: 0; border-radius: 50%; background: #eef2fc; color: #5c6478;
    cursor: pointer; font-size: 14px;
  }
  .fb-popup-close:hover { background: #e2e8f8; color: #101828; }
  .fb-popup-title { font-size: 19px; font-weight: 800; margin: 0 34px 10px 0; line-height: 1.3; }
  .fb-popup-img { width: 100%; height: auto; border-radius: 16px; margin-bottom: 14px; display: block; }
  .fb-popup-msg { font-size: 14px; line-height: 1.65; color: #5c6478; margin: 0 0 16px; white-space: pre-line; }
  .fb-popup-btn {
    width: 100%; min-height: 50px; border: 0; border-radius: 14px; cursor: pointer;
    color: #fff; font-weight: 700; font-size: 15px; font-family: inherit;
    background: linear-gradient(120deg, #1877F2, #7C5CFC);
    box-shadow: 0 12px 24px -12px rgba(24, 119, 242, .8);
  }
</style>
<?php if (trim($customCss) !== ''): ?>
<style id="admin-custom-css">
<?php echo $customCss; ?>
</style>
<?php endif; ?>
<?php if ($googleAnalytics !== ''): ?>
<!-- Google Analytics (GA4) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo e($googleAnalytics); ?>"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '<?php echo e($googleAnalytics); ?>');
</script>
<?php endif; ?>
<?php if ($googleAdsense !== ''): ?>
<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=<?php echo e($googleAdsense); ?>" crossorigin="anonymous"></script>
<?php endif; ?>
<?php if ($facebookPixel !== ''): ?>
<!-- Facebook Pixel -->
<script>
  !function(f,b,e,v,n,t,s)
  {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
  n.callMethod.apply(n,arguments):n.queue.push(arguments)};
  if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
  n.queue=[];t=b.createElement(e);t.async=!0;
  t.src=v;s=b.getElementsByTagName(e)[0];
  s.parentNode.insertBefore(t,s)}(window, document,'script',
  'https://connect.facebook.net/en_US/fbevents.js');
  fbq('init', '<?php echo e($facebookPixel); ?>');
  fbq('track', 'PageView');
</script>
<?php endif; ?>
</head>
<body>

<div class="blob blob-1"></div>
<div class="blob blob-2"></div>

<?php if (!empty($paidAdsByPlacement['header_banner'])): ?>
<div class="ad-box" style="padding:12px 16px 0">
    <?php fb_render_paid_ads('header_banner', $paidAdsByPlacement); ?>
</div>
<?php endif; ?>

  <!-- HEADER BAR -->
  <header class="header">
    <div class="header-content">
      <a href="<?php echo e(app_url('')); ?>" class="header-brand">
        <img src="<?php echo e($siteLogo); ?>" width="36" height="36" class="header-brand-mark-img" alt="<?php echo e($siteName); ?> Facebook Video Downloader Logo" />
        <span class="header-brand-copy">
          <span class="header-brand-name"><?php echo e($siteName); ?></span>
          <span class="header-brand-tagline"><?php echo e($siteTagline); ?></span>
        </span>
      </a>
      <nav class="header-links">
        <a href="<?php echo e(app_url('')); ?>" class="header-link"><i class="fa-solid fa-home"></i> Home</a>
        <a href="#how-to-use" class="header-link"><i class="fa-solid fa-list-ol"></i> How to Use</a>
        <a href="#faq" class="header-link"><i class="fa-solid fa-circle-question"></i> FAQ</a>
        <a href="<?php echo e(app_url('contact.html')); ?>" class="header-link"><i class="fa-solid fa-envelope"></i> Contact</a>
      </nav>

      <!-- Hamburger Menu Button -->
      <button class="hamburger" id="hamburger" aria-label="Toggle menu" aria-expanded="false">
        <span></span>
        <span></span>
        <span></span>
      </button>
    </div>

    <!-- Mobile Menu -->
    <nav class="mobile-menu" id="mobile-menu">
      <a href="<?php echo e(app_url('')); ?>" class="header-link"><i class="fa-solid fa-home"></i> Home</a>
      <a href="#how-to-use" class="header-link"><i class="fa-solid fa-list-ol"></i> How to Use</a>
      <a href="#faq" class="header-link"><i class="fa-solid fa-circle-question"></i> FAQ</a>
      <a href="<?php echo e(app_url('contact.html')); ?>" class="header-link"><i class="fa-solid fa-envelope"></i> Contact</a>
    </nav>
  </header>

  <!-- MAIN CONTENT -->
  <div class="main-wrapper">
<div class="wrapper">

  <main>
  <section class="hero" aria-label="Introduction">
    <span class="eyebrow"><i class="fa-solid fa-bolt"></i> Free Facebook Video Downloader</span>
    <h1>Facebook Video Downloader — <span class="grad">Save FB Videos in HD</span></h1>
    <p>Download public Facebook videos, Reels and Stories in HD up to 1080p where available — free, with no login and no watermark.</p>

    <div class="trust-strip">
      <div class="trust-item"><i class="fa-solid fa-circle-check"></i>No sign-up required</div>
      <div class="trust-item"><i class="fa-solid fa-circle-check"></i>HD up to 1080p</div>
      <div class="trust-item"><i class="fa-solid fa-circle-check"></i>100% Free</div>
      <div class="trust-item"><i class="fa-solid fa-circle-check"></i>Reels &amp; Stories</div>
    </div>
  </section>


  <section class="card" aria-label="Facebook video downloader tool">
    <div id="input-section">
      <label class="field-label" for="fb-url"><i class="fa-solid fa-link"></i> Facebook Video Link</label>
      <div class="input-row">
        <div class="input-shell">
          <i class="fa-brands fa-facebook"></i>
          <input type="url" inputmode="url" id="fb-url" placeholder="Paste Facebook video link..." autocomplete="off" spellcheck="false" aria-describedby="error-box" />
          <button type="button" class="clear-btn" id="clear-btn" aria-label="Clear link"><i class="fa-solid fa-xmark"></i></button>
          <button type="button" class="paste-btn" id="paste-btn" aria-label="Paste link">
            <i class="fa-solid fa-clipboard"></i><span class="paste-label">Paste</span>
          </button>
        </div>
        <button class="btn" id="dl-btn">
          <span class="spinner" id="spinner"><i class="fa-solid fa-circle-notch fa-spin"></i></span>
          <span class="btn-label" id="btn-label">
            <i class="fa-solid fa-download"></i> Download Now
          </span>
        </button>
      </div>

      <div class="error-box" id="error-box" role="alert" aria-live="polite">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span id="error-text"></span>
      </div>
      <div class="error-box" id="rate-hint" role="status" style="display:none">
        <i class="fa-solid fa-circle-info"></i>
        <span>Too many requests. Please wait a moment and try again.</span>
      </div>

      <div class="progress-track" id="progress-track">
        <div class="progress-bar"><div class="progress-bar-fill" id="progress-fill"></div></div>
        <div class="progress-label"><i class="fa-solid fa-gear"></i><span id="progress-label-text">Verifying link...</span></div>
      </div>

      <div class="hints">
        <span><i class="fa-solid fa-link"></i>facebook.com/watch/</span>
        <span><i class="fa-solid fa-bolt"></i>fb.watch short links</span>
        <span><i class="fa-solid fa-video"></i>/videos/ URLs</span>
        <span><i class="fa-solid fa-clapperboard"></i>Reels &amp; Stories</span>
      </div>
      <p class="tool-disclaimer">FB2MATE is not affiliated with Facebook or Meta. Only download public content that you own or have permission to save.</p>
    </div>

    <div id="result-section">
      <div class="video-wrap" id="video-wrap" style="display:none">
        <span class="ready-badge"><i class="fa-solid fa-check"></i> READY</span>
        <video id="preview-video" playsinline preload="metadata"></video>
        <img id="preview-thumb" class="preview-thumb" alt="Video thumbnail preview" referrerpolicy="no-referrer" />
        <div class="video-overlay" id="video-overlay">
          <button type="button" class="play-pause-btn" id="play-pause-btn" aria-label="Play video">
            <i class="fa-solid fa-play"></i>
          </button>
        </div>
        <div class="video-progress-bar" id="video-progress-bar">
          <div class="video-progress-fill" id="video-progress-fill"></div>
        </div>
        <div class="thumb-fallback"><i class="fa-solid fa-video-slash"></i>Preview not available</div>
      </div>
      <div class="video-meta">
        <div class="video-title" id="video-title"></div>
        <div class="video-id" id="video-id"></div>
      </div>
      <div>
        <div class="link-list-heading">Download Options</div>
        <div class="link-list" id="link-list"></div>
      </div>
      <button class="reset-btn"><i class="fa-solid fa-rotate-left"></i> Download another video</button>
    </div>
  </section>

  <?php if (!empty($paidAdsByPlacement['video_preview'])): ?>
  <div class="ad-box"><?php fb_render_paid_ads('video_preview', $paidAdsByPlacement); ?></div>
  <?php endif; ?>

  <?php
  $activeCustomAds = $db->isConnected() ? $db->fetchAll('SELECT * FROM custom_ads WHERE is_enabled = 1 ORDER BY created_at DESC') : [];
  foreach ($activeCustomAds as $ad):
  ?>
  <div class="ad-card ad-box">
    <?php if ($ad['ad_type'] === 'image' || $ad['ad_type'] === 'gif'): ?>
      <img src="<?php echo e($ad['content_url']); ?>" alt="Advertisement" loading="lazy" style="max-width:100%;border-radius:14px">
    <?php elseif ($ad['ad_type'] === 'video'): ?>
      <video controls playsinline muted <?php echo !empty($ad['autoplay']) ? 'autoplay preload="auto"' : 'preload="metadata"'; ?> style="max-width:100%;border-radius:14px">
        <source src="<?php echo e($ad['content_url']); ?>" type="video/mp4">
      </video>
    <?php elseif (in_array($ad['ad_type'], ['youtube', 'facebook', 'gdrive'], true)): ?>
      <?php echo xvd_render_embed($ad['ad_type'], $ad['content_url']); ?>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>

  <section class="steps-section" id="how-to-use" aria-label="How to use FB2MATE to save Facebook content">
    <h2 class="steps-heading">How to Use FB2MATE to Save Facebook Content Instantly</h2>
    <div class="steps">
      <div class="step"><div class="step-num">1</div><div><div class="step-title">Step 1: Copy the Social Media Video URL</div><div class="step-desc">Open the Facebook video, Reel, or Story and copy the URL from your browser address bar or the share menu.</div></div></div>
      <div class="step"><div class="step-num">2</div><div><div class="step-title">Step 2: Paste the Link into FB2MATE</div><div class="step-desc">Paste the copied Facebook link into the input box above and click the Download Now button.</div></div></div>
      <div class="step"><div class="step-num">3</div><div><div class="step-title">Step 3: Choose Quality and Save</div><div class="step-desc">Select your preferred resolution — Full HD 1080p, HD 720p, or SD — and save directly to your device.</div></div></div>
    </div>
  </section>

  <section class="features-section" aria-label="All-in-One Facebook Media Download Features">
    <h2 class="steps-heading">All-in-One Facebook Media Download Features</h2>
    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-gauge-high"></i></div>
        <div class="feature-title">HD Quality up to 1080p</div>
        <div class="feature-desc">Download Facebook videos at the highest resolution Facebook provides for that upload — up to Full HD 1080p where available, with a smaller SD option for mobile data.</div>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-film"></i></div>
        <div class="feature-title">Facebook Reels and Short-Form Video Downloader</div>
        <div class="feature-desc">Save Facebook Reels directly to your device in seconds. Paste the Reel URL and download in your preferred quality — no app needed.</div>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-lock-open"></i></div>
        <div class="feature-title">No Facebook Login Needed</div>
        <div class="feature-desc">FB2MATE works with public videos only and never asks for your Facebook password. Private and friends-only videos stay private.</div>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-bolt"></i></div>
        <div class="feature-title">Fast, No Installation</div>
        <div class="feature-desc">Nothing to install. Paste a public Facebook link and the HD and SD options appear in seconds.</div>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-mobile-screen"></i></div>
        <div class="feature-title">Works on Any Device</div>
        <div class="feature-desc">Use FB2MATE from mobile, tablet, or desktop — Windows, macOS, Android, iOS, and ChromeOS all supported.</div>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><i class="fa-solid fa-coins"></i></div>
        <div class="feature-title">Completely Free — No Sign-Up</div>
        <div class="feature-desc">No subscriptions, hidden fees, or download limits. Download unlimited Facebook videos for free with no account required.</div>
      </div>
    </div>
  </section>

  <section class="faq-section" id="faq" aria-label="Frequently Asked Questions">
    <h2 class="steps-heading">Frequently Asked Questions (FAQ)</h2>
    <?php if (!empty($paidAdsByPlacement['faq_banner'])): ?>
    <div class="ad-box" style="margin-top:0;margin-bottom:18px"><?php fb_render_paid_ads('faq_banner', $paidAdsByPlacement); ?></div>
    <?php endif; ?>
    <details class="faq-item">
      <summary>Is it free to download Facebook videos using FB2MATE? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">Yes, FB2MATE is free to use. You can download public Facebook videos, Reels and Stories in the quality Facebook provides (SD, HD 720p or Full HD 1080p where available) without registering an account.</div>
    </details>
    <details class="faq-item">
      <summary>How do I download a Facebook video in HD quality? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">Copy the Facebook video link, paste it into the input box on FB2MATE, and click Download Now. Choose HD or SD, whichever Facebook provides for that video, to save it to your device.</div>
    </details>
    <details class="faq-item">
      <summary>Does FB2MATE support downloading Facebook Reels and Stories? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">Yes, FB2MATE fully supports downloading Facebook Reels and Stories. Paste the Reel or Story URL into the search box, click Download, and choose the output format and resolution you want.</div>
    </details>
    <details class="faq-item">
      <summary>Can I download private Facebook videos? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">No. FB2MATE can only access videos that are public. Private, friends-only and closed-group videos cannot be downloaded, and FB2MATE never asks for your Facebook login.</div>
    </details>
    <details class="faq-item">
      <summary>Where are the downloaded Facebook videos saved on my device? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">The files are automatically saved in the default Downloads folder of your web browser, unless you have configured your browser settings to ask where to save files before downloading.</div>
    </details>
    <details class="faq-item">
      <summary>Is it completely safe to use FB2MATE? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">FB2MATE never asks for your Facebook password or login. The link you paste is sent to our server only to find the public video file. Only download content you own or have permission to save.</div>
    </details>
    <details class="faq-item">
      <summary>What video formats and qualities are available? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">Videos are available in MP4 format, which is compatible with most devices and players. Depending on the original video, quality options include Full HD 1080p, HD 720p, and SD. Higher quality files are larger; SD files are smaller and download faster.</div>
    </details>
    <details class="faq-item">
      <summary>Is there a file size or download limit? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">There is no file size limit or daily download cap. Your browser's download capability and available storage space are the only limits. Very large HD videos may take a little longer to process.</div>
    </details>
    <details class="faq-item">
      <summary>Is FB2MATE affiliated with Facebook or Meta? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">No. FB2MATE is an independently operated tool and is not affiliated with, endorsed by, or connected to Facebook or Meta Platforms Inc. We respect their intellectual property and comply with applicable laws.</div>
    </details>
    <details class="faq-item">
      <summary>Is it legal to use FB2MATE? <i class="fa-solid fa-chevron-down chev"></i></summary>
      <div class="faq-body">FB2MATE is a neutral download utility. However, downloading copyrighted content without the rights holder's permission may violate copyright laws in your jurisdiction. You are responsible for ensuring your downloads comply with local laws and Facebook's Terms of Service.</div>
    </details>
  </section>
  </main>

</div>

<script>
  const API_URL = "api/v1.php";

  const input          = document.getElementById("fb-url");
  const dlBtn          = document.getElementById("dl-btn");
  const spinner        = document.getElementById("spinner");
  const btnLabel       = document.getElementById("btn-label");
  const errorBox       = document.getElementById("error-box");
  const errorText      = document.getElementById("error-text");
  const inputSection   = document.getElementById("input-section");
  const resultSec      = document.getElementById("result-section");
  const stepsSection   = document.getElementById("how-to-use");
  const progressTrack  = document.getElementById("progress-track");
  const progressFill   = document.getElementById("progress-fill");
  const progressLabel  = document.getElementById("progress-label-text");
  const pasteBtn       = document.getElementById("paste-btn");
  const clearBtn       = document.getElementById("clear-btn");
  const videoWrap      = document.getElementById("video-wrap");
  const previewVideo   = document.getElementById("preview-video");
  const playPauseBtn   = document.getElementById("play-pause-btn");
  const videoProgressBar  = document.getElementById("video-progress-bar");
  const videoProgressFill = document.getElementById("video-progress-fill");
  const previewThumb   = document.getElementById("preview-thumb");
  let previewSrc = null;   // video URL kept aside until user presses play

  dlBtn.addEventListener("click", handleDownload);
  const resetBtn = document.querySelector(".reset-btn");
  if (resetBtn) resetBtn.addEventListener("click", resetApp);
  input.addEventListener("keydown", (e) => { if (e.key === "Enter") handleDownload(); });
  input.addEventListener("input", () => { hideError(); toggleClear(); });
  function toggleClear() { if (clearBtn) clearBtn.classList.toggle("show", input.value.length > 0); }
  if (clearBtn) clearBtn.addEventListener("click", () => { input.value = ""; hideError(); toggleClear(); input.focus(); });
  if (pasteBtn) pasteBtn.addEventListener("click", handlePaste);

  async function handlePaste() {
    try {
      const text = await navigator.clipboard.readText();
      if (text) {
        input.value = text.trim();
        input.focus();
        hideError();
        toggleClear();
        pasteBtn.classList.add("pasted");
        pasteBtn.innerHTML = '<i class="fa-solid fa-check"></i><span class="paste-label">Pasted</span>';
        setTimeout(() => {
          pasteBtn.classList.remove("pasted");
          pasteBtn.innerHTML = '<i class="fa-solid fa-clipboard"></i><span class="paste-label">Paste</span>';
        }, 1500);
      }
    } catch (e) {
      showError("Couldn't access clipboard — please paste the link manually.");
    }
  }

  function togglePlay() {
    if (!previewVideo.currentSrc && previewSrc) {
      previewVideo.src = previewSrc;
    }
    if (!previewVideo.currentSrc) return;
    if (previewVideo.paused || previewVideo.ended) previewVideo.play();
    else previewVideo.pause();
  }
  if (playPauseBtn) playPauseBtn.addEventListener("click", (e) => { e.stopPropagation(); togglePlay(); });
  if (videoWrap) videoWrap.addEventListener("click", togglePlay);
  if (videoProgressBar) videoProgressBar.addEventListener("click", (e) => {
    e.stopPropagation();
    if (!previewVideo.duration) return;
    const rect = videoProgressBar.getBoundingClientRect();
    const pct = Math.min(1, Math.max(0, (e.clientX - rect.left) / rect.width));
    previewVideo.currentTime = pct * previewVideo.duration;
  });
  previewVideo.addEventListener("play", () => {
    previewThumb.classList.remove("show");
    videoWrap.classList.add("playing");
    playPauseBtn.innerHTML = '<i class="fa-solid fa-pause"></i>';
  });
  previewVideo.addEventListener("pause", () => {
    videoWrap.classList.remove("playing");
    playPauseBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
  });
  previewVideo.addEventListener("ended", () => {
    if (previewThumb.getAttribute("src")) previewThumb.classList.add("show");
    videoWrap.classList.remove("playing");
    playPauseBtn.innerHTML = '<i class="fa-solid fa-play"></i>';
    videoProgressFill.style.width = "0%";
  });
  previewVideo.addEventListener("timeupdate", () => {
    if (previewVideo.duration) {
      videoProgressFill.style.width = (previewVideo.currentTime / previewVideo.duration * 100) + "%";
    }
  });
  previewVideo.addEventListener("waiting", () => videoWrap.classList.add("buffering"));
  previewVideo.addEventListener("playing", () => videoWrap.classList.remove("buffering"));
  previewVideo.addEventListener("canplay", () => videoWrap.classList.remove("buffering"));
  previewVideo.addEventListener("error", () => {
    videoWrap.classList.add("no-video");
  });

  function showError(msg) {
    errorText.textContent = msg;
    errorBox.classList.add("show");
    input.setAttribute("aria-invalid", "true");
  }
  function hideError() {
    errorBox.classList.remove("show");
    input.removeAttribute("aria-invalid");
  }

  const STAGES = [
    { pct: 22, text: "Verifying link..." },
    { pct: 55, text: "Extracting video..." },
    { pct: 85, text: "Almost done..." }
  ];
  let progressTimer = null;

  function startProgress() {
    let i = 0;
    progressTrack.classList.add("show");
    progressFill.style.width = STAGES[0].pct + "%";
    progressLabel.textContent = STAGES[0].text;
    progressTimer = setInterval(() => {
      i++;
      if (i < STAGES.length) {
        progressFill.style.width = STAGES[i].pct + "%";
        progressLabel.textContent = STAGES[i].text;
      }
    }, 900);
  }
  function finishProgress(success) {
    clearInterval(progressTimer);
    if (success) {
      progressFill.style.width = "100%";
      progressLabel.textContent = "Done!";
    }
    setTimeout(() => {
      progressTrack.classList.remove("show");
      progressFill.style.width = "8%";
    }, success ? 400 : 0);
  }

  function setLoading(on) {
    dlBtn.disabled = on;
    spinner.classList.toggle("show", on);
    btnLabel.style.display = on ? "none" : "flex";
    if (on) startProgress();
  }

  async function handleDownload() {
    const url = input.value.trim();
    hideError();
    if (!url) { showError("Please paste a Facebook video link first."); input.focus(); return; }
    if (!/facebook\.com|fb\.watch/i.test(url)) {
      showError("That doesn't look like a valid Facebook link. Please check and try again."); input.focus();
      return;
    }
    setLoading(true);
    try {
      const res = await fetch(`${API_URL}?url=${encodeURIComponent(url)}`);
      const data = await res.json();
      if (!data.success) {
        finishProgress(false);
        if (res.status === 429) {
          const rh = document.getElementById("rate-hint");
          if (rh) { rh.style.display = "flex"; setTimeout(() => { rh.style.display = "none"; }, 4000); }
        }
        showError(data.error || "Video not found.");
      } else {
        finishProgress(true);
        showResult(data);
      }
    } catch (e) {
      finishProgress(false);
      showError("Couldn't connect to the server. Please try again.");
    } finally {
      setLoading(false);
    }
  }

  function pickPreviewUrl(data) {
    if (!data.links || !data.links.length) return null;
    const hd = data.links.find((l) => l.quality === "hd");
    return (hd || data.links[0]).url;
  }

  function showResult(data) {
    videoWrap.classList.remove("no-video", "playing", "buffering");
    previewVideo.pause();
    previewVideo.removeAttribute("src");
    previewVideo.load();
    videoProgressFill.style.width = "0%";
    playPauseBtn.innerHTML = '<i class="fa-solid fa-play"></i>';

    // Preview thumbnail: show the poster image on top until play is pressed.
    // (Setting the video src right away replaces the poster with a black
    // first frame in most browsers, so the src is loaded lazily on play.)
    previewThumb.classList.remove("show");
    previewThumb.removeAttribute("src");
    if (data.thumbnail) {
      previewVideo.poster = data.thumbnail;
      previewThumb.onerror = () => previewThumb.classList.remove("show");
      previewThumb.onload = () => previewThumb.classList.add("show");
      previewThumb.src = data.thumbnail;
    } else {
      previewVideo.removeAttribute("poster");
    }

    const previewUrl = pickPreviewUrl(data);
    // Strip the forced-download flag for in-page playback
    previewSrc = previewUrl ? previewUrl.replace(/([?&])dl=1(&|$)/, "$1").replace(/[?&]$/, "") : null;
    videoWrap.style.display = "flex";
    if (!previewUrl && !data.thumbnail) {
      videoWrap.classList.add("no-video");
    } else if (!data.thumbnail && previewSrc) {
      // No poster from the API: load metadata and seek a little into the
      // video so the browser paints a real frame as the preview.
      previewVideo.preload = "metadata";
      previewVideo.src = previewSrc + "#t=0.5";
    }

    document.getElementById("video-title").textContent = data.title || "Facebook Video";
    document.getElementById("video-id").textContent    = data.video_id ? "Video ID: " + data.video_id : "";
    const linkList = document.getElementById("link-list");
    linkList.innerHTML = "";
    if (data.links && data.links.length > 0) {
      data.links.forEach((link) => {
        const isHD = link.quality === "hd";
        const a = document.createElement("a");
        a.href = link.url;
        a.target = "_blank";
        a.rel = "noopener noreferrer";
        a.className = "dl-btn " + (isHD ? "hd" : "sd");
        a.innerHTML = `
          <span class="icon-box"><i class="fa-solid ${isHD ? "fa-gauge-high" : "fa-video"}"></i></span>
          <span class="labels">
            <span class="q-title">${isHD ? "HD Quality" : "SD Quality"}</span>
            <span class="q-desc">${isHD ? "Best visual quality" : "Smaller size, faster download"}</span>
          </span>
          <i class="fa-solid fa-chevron-right arrow"></i>
        `;
        linkList.appendChild(a);
      });
    } else {
      linkList.innerHTML = '<p style="color:var(--text-dim);font-size:14px;text-align:center;padding:14px 0">No download link found.</p>';
    }
    inputSection.style.display = "none";
    stepsSection.style.display = "none";
    resultSec.classList.add("show");
  }

  function resetApp() {
    previewSrc = null;
    previewThumb.classList.remove("show");
    previewThumb.removeAttribute("src");
    input.value = "";
    hideError();
    toggleClear();
    previewVideo.pause();
    previewVideo.removeAttribute("src");
    previewVideo.load();
    resultSec.classList.remove("show");
    inputSection.style.display = "block";
    stepsSection.style.display = "block";
  }
</script>
  </div>
  <!-- END MAIN WRAPPER -->

  <!-- FOOTER -->
  <footer class="footer">
    <div class="footer-content">
      <div class="footer-links-section">
        <div class="footer-text">
          <strong><?php echo e($siteName); ?></strong> — <?php echo e($siteDescription); ?>
        </div>
        <div class="footer-nav">
          <a href="<?php echo e(app_url('privacy-policy.html')); ?>" class="footer-nav-link">Privacy Policy</a>
          <a href="<?php echo e(app_url('terms-of-service.html')); ?>" class="footer-nav-link">Terms of Service</a>
          <a href="<?php echo e(app_url('contact.html')); ?>" class="footer-nav-link">Contact</a>
          <a href="<?php echo e(app_url('sitemap.xml')); ?>" class="footer-nav-link">Sitemap</a>
        </div>
      </div>
      <div class="footer-credit">
        © <span id="year"></span> <?php echo e($siteName); ?> | Powered by: <a href="https://saieed.unaux.com" target="_blank" rel="noopener noreferrer">SidMan Solution</a>
      </div>
    </div>
  </footer>

<script>
  // Set current year in footer
  document.getElementById("year").textContent = new Date().getFullYear();

  // Header Scroll Effect
  const header = document.querySelector(".header");
  window.addEventListener("scroll", () => {
    if (window.scrollY > 0) {
      header.style.boxShadow = "0 8px 32px rgba(30,50,110,0.15)";
    } else {
      header.style.boxShadow = "var(--shadow-soft)";
    }
  });

  // Hamburger Menu Toggle
  const hamburger = document.getElementById("hamburger");
  const mobileMenu = document.getElementById("mobile-menu");
  
  hamburger.addEventListener("click", () => {
    hamburger.classList.toggle("active");
    mobileMenu.classList.toggle("active");
    hamburger.setAttribute("aria-expanded", hamburger.classList.contains("active"));
  });

  // Close menu when clicking on links
  const mobileLinks = mobileMenu.querySelectorAll(".header-link");
  mobileLinks.forEach(link => {
    link.addEventListener("click", () => {
      hamburger.classList.remove("active");
      mobileMenu.classList.remove("active");
      hamburger.setAttribute("aria-expanded", "false");
    });
  });

  // Close menu when clicking outside
  document.addEventListener("click", (e) => {
    if (!e.target.closest(".header")) {
      hamburger.classList.remove("active");
      mobileMenu.classList.remove("active");
      hamburger.setAttribute("aria-expanded", "false");
    }
  });
</script>

<?php if (($system['popup_enabled'] ?? '0') === '1'): ?>
<!-- ADMIN MANAGED POPUP -->
<div class="fb-popup-overlay" id="fb-popup-overlay" role="dialog" aria-modal="true" aria-labelledby="fb-popup-title" aria-hidden="true">
    <div class="fb-popup-box">
        <button type="button" class="fb-popup-close" id="fb-popup-close" aria-label="Close popup"><i class="fa-solid fa-xmark"></i></button>
        <?php
        $popupType = $system['popup_type'] ?? 'message';
        $popupImg  = $system['popup_image_url'] ?? '';
        $popupTitle = $system['popup_title'] ?? '';
        $popupMsg  = $system['popup_message'] ?? '';
        $popupBtn  = ($system['popup_button_text'] ?? '') !== '' ? $system['popup_button_text'] : 'Close';
        $popupUrl  = $system['popup_button_url'] ?? '';
        // শুধু নিরাপদ http/https লিংকই চলবে
        $popupUrlSafe = preg_match('~^https?://~i', $popupUrl) ? $popupUrl : '';
        ?>
        <?php if ($popupTitle !== ''): ?>
        <h3 class="fb-popup-title" id="fb-popup-title"><?php echo e($popupTitle); ?></h3>
        <?php endif; ?>
        <?php if (in_array($popupType, ['image', 'both'], true) && $popupImg !== ''): ?>
        <img class="fb-popup-img" src="<?php echo e($popupImg); ?>" alt="<?php echo e($popupTitle); ?>" loading="lazy">
        <?php endif; ?>
        <?php if (in_array($popupType, ['message', 'both'], true) && $popupMsg !== ''): ?>
        <p class="fb-popup-msg"><?php echo e($popupMsg); ?></p>
        <?php endif; ?>
        <button type="button" class="fb-popup-btn" id="fb-popup-btn"
                data-url="<?php echo e($popupUrlSafe); ?>"
                data-version="<?php echo e($system['popup_version'] ?? ''); ?>">
            <?php echo e($popupBtn); ?>
        </button>
    </div>
</div>
<script>
(function () {
    var overlay = document.getElementById('fb-popup-overlay');
    var closeBtn = document.getElementById('fb-popup-close');
    var actionBtn = document.getElementById('fb-popup-btn');
    if (!overlay || !closeBtn || !actionBtn) return;

    var version = actionBtn.getAttribute('data-version') || 'default';
    var storageKey = 'fbPopupSeen_' + version;
    var seen = false;
    try { seen = sessionStorage.getItem(storageKey) === '1'; } catch (e) {}

    function openPopup() {
        overlay.classList.add('open');
        overlay.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }
    function closePopup() {
        overlay.classList.remove('open');
        overlay.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        try { sessionStorage.setItem(storageKey, '1'); } catch (e) {}
    }

    if (!seen) {
        // সাথে সাথে দেখাবে — কোনো ডিলে নেই
        openPopup();
    }
    closeBtn.addEventListener('click', closePopup);
    overlay.addEventListener('click', function (e) { if (e.target === overlay) closePopup(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && overlay.classList.contains('open')) closePopup(); });
    actionBtn.addEventListener('click', function () {
        var url = actionBtn.getAttribute('data-url') || '';
        if (url) window.open(url, '_blank', 'noopener');
        closePopup();
    });
})();
</script>
<?php endif; ?>

<?php if (!empty($paidAdsByPlacement['social_bar'])) { fb_render_paid_ads('social_bar', $paidAdsByPlacement); } ?>
<?php
if (!empty($paidAdsByPlacement['popunder'])) {
    foreach ($paidAdsByPlacement['popunder'] as $ad) {
        echo $ad['ad_code'], "\n";
    }
}
?>
</body>
</html>