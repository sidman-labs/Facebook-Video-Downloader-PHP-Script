<?php
/**
 * @File Name: API v1 - Facebook Video Downloader Endpoint
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: REST API endpoint — validates the request/API key, checks maintenance mode, extracts Facebook video download links (SD/HD) and logs each request for the admin panel.
 */
// fb2mate/api/v1.php
require_once __DIR__ . '/../config.php';

// Optional admin DB integration (visitor + download tracking, maintenance gate).
// If includes/config.php is missing or DB is unavailable the API still works standalone.
$fbDb = null;
if (file_exists(__DIR__ . '/../includes/db.php')) {
    require_once __DIR__ . '/../includes/functions.php';
    require_once __DIR__ . '/../includes/analytics.php';
    $fbDb = getDB();
    if ($fbDb->isConnected()) {
        ensure_schema($fbDb);
        $fbAnalytics = new Analytics();
        $fbAnalytics->ensureTables();
        $fbSystem = load_settings($fbDb, 'system_settings');
        if (($fbSystem['maintenance_mode'] ?? '0') === '1') {
            http_response_code(503);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Service temporarily under maintenance.']);
            exit();
        }
        $fbAnalytics->trackVisitor();
    }
}

// ============================================================
// Facebook Video Downloader API - v1
// ============================================================

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: X-RapidAPI-Proxy-Secret, X-API-Key, Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// --- Auth Check (using constants from config.php) ---
// SECURITY: never hard-code a real secret/key in this file. Put real values
// only in config.php, and rotate any key that was ever committed/shared.
$incomingSecret = $_SERVER['HTTP_X_RAPIDAPI_PROXY_SECRET'] ?? '';
$incomingApiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';

$placeholders = ['', 'your_rapidapi_secret_here', 'your_direct_api_key_here', 'change_me'];
$rapidConfigured  = defined('RAPIDAPI_PROXY_SECRET') && !in_array(RAPIDAPI_PROXY_SECRET, $placeholders, true);
$directConfigured = defined('DIRECT_API_KEY') && !in_array(DIRECT_API_KEY, $placeholders, true);

$rapidOk  = $rapidConfigured  && $incomingSecret !== '' && hash_equals(RAPIDAPI_PROXY_SECRET, $incomingSecret);
$directOk = $directConfigured && $incomingApiKey !== '' && hash_equals(DIRECT_API_KEY, $incomingApiKey);

// The website front-end calls this API without a key, so allow same-origin
// browser requests (Origin/Referer host == this host).
$sameOrigin = false;
foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $h) {
    if (!empty($_SERVER[$h])) {
        $host = parse_url($_SERVER[$h], PHP_URL_HOST);
        $self = preg_replace('/:[0-9]+$/', '', $_SERVER['HTTP_HOST'] ?? '');
        if ($host && $self && strcasecmp($host, $self) === 0) {
            $sameOrigin = true;
        }
        break;
    }
}

if (!$rapidOk && !$directOk && !$sameOrigin) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error'   => 'Unauthorized. Invalid API key.'
    ]);
    exit();
}

// --- Get URL parameter ---
$fbUrl = trim($_REQUEST['url'] ?? '');

if (empty($fbUrl)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error'   => 'Missing required parameter: url'
    ]);
    exit();
}

if (!isValidFacebookUrl($fbUrl)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error'   => 'Invalid Facebook URL. Please provide a valid facebook.com video URL.'
    ]);
    exit();
}

$result = extractVideoInfo($fbUrl);

// Admin panel-এ Pasted Links / Downloads দেখানোর জন্য লগ করা হয়
if ($fbDb && $fbDb->isConnected() && isset($fbAnalytics)) {
    $videoIdForLog = $result['video_id'] ?? extractVideoId($fbUrl);
    $firstLink = '';
    if (!empty($result['links'][0]['url'])) {
        $firstLink = $result['links'][0]['url'];
    } elseif (!empty($result['links'][0])) {
        $firstLink = is_string($result['links'][0]) ? $result['links'][0] : '';
    }
    $fbAnalytics->trackDownload(
        (string)$fbUrl,
        $videoIdForLog ?: null,
        $firstLink ?: null,
        $result['thumbnail'] ?? null
    );
}

if ($result['success']) {
    http_response_code(200);
} else {
    http_response_code(422);
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
exit();

// ============================================================
// All functions below are identical to your original index.php
// ============================================================

function isValidFacebookUrl(string $url): bool
{
    $pattern = '/^https?:\/\/(www\.|m\.|web\.|mbasic\.)?(facebook\.com|fb\.watch)\/.+/i';
    return (bool) preg_match($pattern, $url);
}

function extractVideoInfo(string $url): array
{
    $videoId = extractVideoId($url);

    $result = method_fbScrape($url);
    if ($result['success'] && !empty($result['links'])) {
        $result['method'] = 'fb_scrape';
        $result['video_id'] = $videoId;
        return $result;
    }

    $result = method_fbMobileScrape($url);
    if ($result['success'] && !empty($result['links'])) {
        $result['method'] = 'fb_mobile_scrape';
        $result['video_id'] = $videoId;
        return $result;
    }

    $result = method_mbasic($url, $videoId);
    if ($result['success'] && !empty($result['links'])) {
        $result['method'] = 'mbasic';
        $result['video_id'] = $videoId;
        return $result;
    }

    if (strpos($url, 'fb.watch') !== false) {
        $resolved = resolveShortUrl($url);
        if ($resolved && $resolved !== $url) {
            $result = method_fbScrape($resolved);
            if ($result['success'] && !empty($result['links'])) {
                $result['method'] = 'fb_scrape_resolved';
                $result['video_id'] = extractVideoId($resolved);
                return $result;
            }
        }
    }

    return [
        'success' => false,
        'error'   => 'Could not extract video links. The video may be private, age-restricted, or Facebook has blocked scraping.',
        'video_id' => $videoId,
        'url'      => $url,
    ];
}

function method_fbScrape(string $url): array
{
    $headers = [
        'authority: www.facebook.com',
        'cache-control: max-age=0',
        'upgrade-insecure-requests: 1',
        'user-agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        'accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.9',
        'accept-language: en-US,en;q=0.9',
        'sec-fetch-dest: document',
        'sec-fetch-mode: navigate',
        'sec-fetch-site: none',
        'sec-fetch-user: ?1',
        'sec-ch-ua: "Google Chrome";v="120", "Chromium";v="120", "Not=A?Brand";v="24"',
        'sec-ch-ua-mobile: ?0',
        'sec-ch-ua-platform: "Windows"',
    ];
    $html = curlFetch($url, $headers);
    if (!$html) return ['success' => false];
    return parseHtmlForLinks($html);
}

function method_fbMobileScrape(string $url): array
{
    $mobileUrl = preg_replace('/^https?:\/\/(m\.|web\.|mbasic\.)?facebook\.com/', 'https://www.facebook.com', $url);
    $headers = [
        'user-agent: Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.6099.144 Mobile Safari/537.36',
        'accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
        'accept-language: en-US,en;q=0.9',
        'cache-control: max-age=0',
    ];
    $html = curlFetch($mobileUrl, $headers);
    if (!$html) return ['success' => false];
    return parseHtmlForLinks($html);
}

function method_mbasic(string $url, string $videoId): array
{
    if (empty($videoId)) return ['success' => false];
    $mbasicUrl = "https://mbasic.facebook.com/video/video.php?v={$videoId}";
    $headers = [
        'user-agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Mobile Safari/537.36',
        'accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'accept-language: en-US,en;q=0.9',
    ];
    $html = curlFetch($mbasicUrl, $headers);
    if (!$html) return ['success' => false];
    $result = parseHtmlForLinks($html);
    if (empty($result['links'])) {
        if (preg_match_all('/<video[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $html, $matches)) {
            foreach ($matches[1] as $src) {
                $src = html_entity_decode($src);
                $result['links'][] = [
                    'quality' => 'sd',
                    'url'     => $src . '&dl=1',
                    'label'   => 'Download SD',
                ];
            }
            if (!empty($result['links'])) {
                $result['success'] = true;
                $result['title']   = $result['title'] ?? 'Facebook Video';
            }
        }
    }
    return $result;
}

function parseHtmlForLinks(string $html): array
{
    $links     = [];
    $title     = extractTitle($html);
    $thumbnail = extractThumbnail($html);

    $patterns = [
        'hd' => [
            '/browser_native_hd_url":"([^"]+)"/',
            '/"hd_src_no_ratelimit":"([^"]+)"/',
            '/"hd_src":"([^"]+)"/',
            '/playable_url_quality_hd":"([^"]+)"/',
        ],
        'sd' => [
            '/browser_native_sd_url":"([^"]+)"/',
            '/"sd_src_no_ratelimit":"([^"]+)"/',
            '/"sd_src":"([^"]+)"/',
            '/playable_url":"([^"]+)"/',
            '/playable_url_quality_hd":"([^"]+)"/',
        ],
    ];

    $hdUrl = null;
    $sdUrl = null;

    foreach ($patterns['hd'] as $pattern) {
        if (preg_match($pattern, $html, $m)) {
            $hdUrl = cleanJsonString($m[1]);
            break;
        }
    }

    foreach ($patterns['sd'] as $pattern) {
        if (preg_match($pattern, $html, $m)) {
            $sdUrl = cleanJsonString($m[1]);
            break;
        }
    }

    if ($hdUrl && $hdUrl !== $sdUrl) {
        $links[] = [
            'quality' => 'hd',
            'url'     => $hdUrl . (strpos($hdUrl, '?') !== false ? '&dl=1' : '?dl=1'),
            'label'   => 'Download HD',
        ];
    }

    if ($sdUrl) {
        $links[] = [
            'quality' => 'sd',
            'url'     => $sdUrl . (strpos($sdUrl, '?') !== false ? '&dl=1' : '?dl=1'),
            'label'   => 'Download SD',
        ];
    }

    if (empty($links)) {
        return ['success' => false, 'title' => $title, 'thumbnail' => $thumbnail, 'links' => []];
    }

    return [
        'success'   => true,
        'title'     => $title,
        'thumbnail' => $thumbnail,
        'links'     => $links,
    ];
}

function curlFetch(string $url, array $headers = [], int $timeout = 15): ?string
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_ENCODING       => 'gzip, deflate',
    ]);
    $data = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    if ($error || !$data) return null;
    return $data;
}

function resolveShortUrl(string $url): ?string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_NOBODY         => true,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT        => 10,
    ]);
    curl_exec($ch);
    $final = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return $final ?: null;
}

function extractVideoId(string $url): string
{
    $patterns = [
        '/\/videos\/(\d+)/',
        '/\/video\/(\d+)/',
        '/[?&]v=(\d+)/',
        '/\/(\d{10,})/',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $url, $m)) return $m[1];
    }
    return '';
}

function extractTitle(string $html): string
{
    if (preg_match('/<title[^>]*>(.*?)<\/title>/si', $html, $m)) {
        $t = html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8');
        $t = preg_replace('/\s+/', ' ', trim($t));
        $t = preg_replace('/\s*[\|–\-]\s*Facebook\s*$/i', '', $t);
        return $t ?: 'Facebook Video';
    }
    return 'Facebook Video';
}

function extractThumbnail(string $html): ?string
{
    $patterns = [
        '/"preferred_thumbnail":\{"image":\{"uri":"([^"]+)"/',
        '/"preview_image":\{"uri":"([^"]+)"/',
        '/"thumbnailUrl":"([^"]+)"/',
        '/"thumbnail_url":"([^"]+)"/',
        '/"video_thumbnail":\{"uri":"([^"]+)"/',
        '/"image":\{"uri":"([^"]+)"/',
        '/property="og:image"\s+content="([^"]+)"/',
        '/content="([^"]+)"\s+property="og:image"/',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $html, $m)) return html_entity_decode(cleanJsonString($m[1]), ENT_QUOTES, 'UTF-8');
    }
    return null;
}

function cleanJsonString(string $str): string
{
    $decoded = json_decode('"' . $str . '"');
    return $decoded ?? $str;
}
?>