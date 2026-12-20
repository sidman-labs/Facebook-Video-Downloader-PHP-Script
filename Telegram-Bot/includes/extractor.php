<?php
/**
 * @File Name: Telegram Bot Extractor - Facebook Video Extractor
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone Facebook video link extractor for the Telegram bot — scrapes public Facebook video pages and returns HD/SD download links. Does not depend on the website or its API.
 */

if (!function_exists('tg_is_valid_fb_url')) {
    /** Validates that the URL is a Facebook video URL */
    function tg_is_valid_fb_url(string $url): bool
    {
        $pattern = '/^https?:\/\/(www\.|m\.|web\.|mbasic\.)?(facebook\.com|fb\.watch)\/.+/i';
        return (bool) preg_match($pattern, $url);
    }

    /** Extracts a Facebook video ID from the URL (best effort) */
    if (!function_exists('tg_extract_video_id')) {
        function tg_extract_video_id(string $url): string
        {
            $patterns = [
                '/\/videos\/(\d+)/',
                '/\/video\/(\d+)/',
                '/[?&]v=(\d+)/',
                '/\/(\d{10,})/',
            ];
            foreach ($patterns as $p) {
                if (preg_match($p, $url, $m)) {
                    return $m[1];
                }
            }
            return '';
        }
    }

    /** Fetches a URL with cURL */
    function tg_curl_fetch(string $url, array $headers = [], int $timeout = 15): ?string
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
        $data  = curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        if ($error || !$data) {
            return null;
        }
        return $data;
    }

    /** Resolves fb.watch short link to its final URL */
    function tg_resolve_short_url(string $url): ?string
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

    /** Cleans JSON-escaped strings from Facebook HTML */
    function tg_clean_json_string(string $str): string
    {
        $decoded = json_decode('"' . $str . '"');
        return $decoded ?? $str;
    }

    /** Extracts page title from HTML */
    function tg_extract_title(string $html): string
    {
        if (preg_match('/<title[^>]*>(.*?)<\/title>/si', $html, $m)) {
            $t = html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8');
            $t = preg_replace('/\s+/', ' ', trim($t));
            $t = preg_replace('/\s*[\|–\-]\s*Facebook\s*$/i', '', $t);
            return $t ?: 'Facebook Video';
        }
        return 'Facebook Video';
    }

    /** Extracts thumbnail URL from HTML */
    function tg_extract_thumbnail(string $html): ?string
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
            if (preg_match($p, $html, $m)) {
                return html_entity_decode(tg_clean_json_string($m[1]), ENT_QUOTES, 'UTF-8');
            }
        }
        return null;
    }

    /** Parses HD/SD links, title and thumbnail from Facebook HTML */
    function tg_parse_html_for_links(string $html): array
    {
        $links     = [];
        $title     = tg_extract_title($html);
        $thumbnail = tg_extract_thumbnail($html);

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
                $hdUrl = tg_clean_json_string($m[1]);
                break;
            }
        }
        foreach ($patterns['sd'] as $pattern) {
            if (preg_match($pattern, $html, $m)) {
                $sdUrl = tg_clean_json_string($m[1]);
                break;
            }
        }

        if ($hdUrl && $hdUrl !== $sdUrl) {
            $links[] = ['quality' => 'hd', 'url' => $hdUrl . (strpos($hdUrl, '?') !== false ? '&dl=1' : '?dl=1'), 'label' => 'Download HD'];
        }
        if ($sdUrl) {
            $links[] = ['quality' => 'sd', 'url' => $sdUrl . (strpos($sdUrl, '?') !== false ? '&dl=1' : '?dl=1'), 'label' => 'Download SD'];
        }

        if (empty($links)) {
            return ['success' => false, 'title' => $title, 'thumbnail' => $thumbnail, 'links' => []];
        }

        return ['success' => true, 'title' => $title, 'thumbnail' => $thumbnail, 'links' => $links];
    }

    /** Scrapes desktop Facebook page */
    function tg_method_fb_scrape(string $url): array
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
        $html = tg_curl_fetch($url, $headers);
        if (!$html) {
            return ['success' => false];
        }
        return tg_parse_html_for_links($html);
    }

    /** Scrapes mobile Facebook page */
    function tg_method_fb_mobile_scrape(string $url): array
    {
        $mobileUrl = preg_replace('/^https?:\/\/(m\.|web\.|mbasic\.)?facebook\.com/', 'https://www.facebook.com', $url);
        $headers = [
            'user-agent: Mozilla/5.0 (Linux; Android 12; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.6099.144 Mobile Safari/537.36',
            'accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'accept-language: en-US,en;q=0.9',
            'cache-control: max-age=0',
        ];
        $html = tg_curl_fetch($mobileUrl, $headers);
        if (!$html) {
            return ['success' => false];
        }
        return tg_parse_html_for_links($html);
    }

    /** Scrapes mbasic Facebook page */
    function tg_method_mbasic(string $url, string $videoId): array
    {
        if (empty($videoId)) {
            return ['success' => false];
        }
        $mbasicUrl = "https://mbasic.facebook.com/video/video.php?v={$videoId}";
        $headers = [
            'user-agent: Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Mobile Safari/537.36',
            'accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'accept-language: en-US,en;q=0.9',
        ];
        $html = tg_curl_fetch($mbasicUrl, $headers);
        if (!$html) {
            return ['success' => false];
        }
        $result = tg_parse_html_for_links($html);
        if (empty($result['links'])) {
            if (preg_match_all('/<video[^>]+src=["\']([^"\']+)["\'][^>]*>/i', $html, $matches)) {
                foreach ($matches[1] as $src) {
                    $src = html_entity_decode($src);
                    $result['links'][] = ['quality' => 'sd', 'url' => $src . '&dl=1', 'label' => 'Download SD'];
                }
                if (!empty($result['links'])) {
                    $result['success'] = true;
                    $result['title']   = $result['title'] ?? 'Facebook Video';
                }
            }
        }
        return $result;
    }

    /**
     * Main entry: extracts video info from a Facebook URL.
     * Returns ['success' => bool, 'title', 'thumbnail', 'video_id', 'links' => [...], 'error' => ...]
     */
    function tg_extract_video_info(string $url): array
    {
        $videoId = tg_extract_video_id($url);

        $result = tg_method_fb_scrape($url);
        if ($result['success'] && !empty($result['links'])) {
            $result['method']   = 'fb_scrape';
            $result['video_id'] = $videoId;
            return $result;
        }

        $result = tg_method_fb_mobile_scrape($url);
        if ($result['success'] && !empty($result['links'])) {
            $result['method']   = 'fb_mobile_scrape';
            $result['video_id'] = $videoId;
            return $result;
        }

        $result = tg_method_mbasic($url, $videoId);
        if ($result['success'] && !empty($result['links'])) {
            $result['method']   = 'mbasic';
            $result['video_id'] = $videoId;
            return $result;
        }

        if (strpos($url, 'fb.watch') !== false) {
            $resolved = tg_resolve_short_url($url);
            if ($resolved && $resolved !== $url) {
                $result = tg_method_fb_scrape($resolved);
                if ($result['success'] && !empty($result['links'])) {
                    $result['method']   = 'fb_scrape_resolved';
                    $result['video_id'] = tg_extract_video_id($resolved);
                    return $result;
                }
            }
        }

        return [
            'success'  => false,
            'error'    => 'Could not extract video links. The video may be private, age-restricted, or Facebook has blocked scraping.',
            'video_id' => $videoId,
            'url'      => $url,
        ];
    }
}
