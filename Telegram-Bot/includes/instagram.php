<?php
/**
 * @File Name: TG Instagram Extractor - Instagram Video Extractor
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone Instagram video/reel extractor for the Telegram bot. Tries several public sources in order — Instagram embed pages, the media info JSON API, the post page and a public mirror — and returns the available MP4 download link(s), thumbnail and caption. Works only for public posts; private or login-walled content cannot be downloaded.
 */

if (!function_exists('tg_is_valid_ig_url')) {

    /** Validates that the string looks like an Instagram post / reel / tv link */
    function tg_is_valid_ig_url(string $url): bool
    {
        return (bool) preg_match('~^https?://(www\.|m\.)?(instagram\.com|instagr\.am)/.+~i', trim($url));
    }

    /** Extracts the shortcode from an Instagram URL (e.g. /p/ABC123/, /reel/ABC123/) */
    function tg_extract_ig_shortcode(string $url): ?string
    {
        $url = trim($url);
        if (preg_match('~instagram\.com/(?:[^/?#]+/)?(?:p|reel|reels|tv)/([A-Za-z0-9_-]{5,})~i', $url, $m)) {
            return $m[1];
        }
        if (preg_match('~instagr\.am/(?:p|reel|tv)/([A-Za-z0-9_-]{5,})~i', $url, $m)) {
            return $m[1];
        }
        return null;
    }

    /**
     * Converts an Instagram shortcode to its numeric media id (shortcodes are base64url of the id).
     * Uses simple string math so it works without bcmath/gmp.
     */
    function tg_ig_shortcode_to_id(string $shortcode): ?string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
        $id = '0';
        $len = strlen($shortcode);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos($alphabet, $shortcode[$i]);
            if ($pos === false) {
                return null;
            }
            // $id = $id * 64 + $pos  (big integer as decimal string)
            $carry = $pos;
            $out = '';
            for ($j = strlen($id) - 1; $j >= 0; $j--) {
                $n = ((int)$id[$j]) * 64 + $carry;
                $out = ($n % 10) . $out;
                $carry = intdiv($n, 10);
            }
            while ($carry > 0) {
                $out = ($carry % 10) . $out;
                $carry = intdiv($carry, 10);
            }
            $id = ltrim($out, '0');
            if ($id === '') {
                $id = '0';
            }
        }
        return $id === '0' ? null : $id;
    }

    /** Decodes HTML entities and JSON escaping from the fetched page so URLs become plain text */
    function tg_ig_prepare_html(string $html): string
    {
        $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return str_replace(['\\/', '\\"', '\\u0026', '\\u003d', '\\u003D'], ['/', '"', '&', '=', '='], $html);
    }

    /** Cleans a single URL found inside the page (entities, escaped slashes, unicode ampersand) */
    function tg_ig_clean_url(string $url): string
    {
        $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return str_replace(['\\/', '\\u0026', '\\u003d', '\\u003D'], ['/', '&', '=', '='], $url);
    }

    /**
     * Simple GET with status code — used for the Instagram fetch strategies.
     * Returns ['body' => string, 'code' => int, 'error' => string, 'url' => string]
     */
    function tg_ig_http_get(string $url, array $headers, int $timeout = 15): array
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
        $body  = curl_exec($ch);
        $code  = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $final = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        $err   = curl_error($ch);
        curl_close($ch);

        return [
            'body'  => $body === false ? '' : (string)$body,
            'code'  => $code,
            'error' => $err,
            'url'   => $final !== '' ? $final : $url,
        ];
    }

    /** Filters, validates and de-duplicates a list of candidate video URLs */
    function tg_ig_normalize_videos(array $found): array
    {
        $out  = [];
        $seen = [];
        foreach ($found as $v) {
            $u = isset($v['url']) ? tg_ig_clean_url((string)$v['url']) : '';
            if ($u === '' || !preg_match('~^https?://~i', $u)) {
                continue;
            }
            if (stripos($u, '.mp4') === false && stripos($u, 'cdninstagram') === false && stripos($u, 'fbcdn') === false) {
                continue;
            }
            // Skip tiny thumbnails / non-video assets
            if (preg_match('~\.(jpg|jpeg|png|webp)(\?|$)~i', $u)) {
                continue;
            }
            $key = strtok($u, '?') ?: $u;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = ['url' => $u, 'width' => (int)($v['width'] ?? 0)];
        }
        return $out;
    }

    /**
     * Finds video URLs in the prepared HTML.
     * Returns a list of ['url' => string, 'width' => int] (width 0 when unknown).
     */
    function tg_ig_find_videos(string $html): array
    {
        $found = [];

        // 1) JSON "video_versions" array (may include several qualities with width/height)
        if (preg_match_all('/"video_versions"\s*:\s*\[(.*?)\]/s', $html, $blocks)) {
            foreach ($blocks[1] as $block) {
                if (preg_match_all('/\{[^{}]*\}/', $block, $objs)) {
                    foreach ($objs[0] as $obj) {
                        if (preg_match('/"url"\s*:\s*"([^"]+)"/', $obj, $u)) {
                            $width = preg_match('/"width"\s*:\s*(\d+)/', $obj, $wm) ? (int)$wm[1] : 0;
                            $found[] = ['url' => tg_ig_clean_url($u[1]), 'width' => $width];
                        }
                    }
                }
            }
        }

        // 2) Meta tags / inline JSON / <video> / <source> tag fallbacks
        $patterns = [
            '/<meta[^>]+property=["\']og:video(?::secure_url)?["\'][^>]*content=["\']([^"\']+)["\']/i',
            '/<meta[^>]+content=["\']([^"\']+)["\'][^>]*property=["\']og:video(?::secure_url)?["\']/i',
            '/"video_url"\s*:\s*"([^"]+)"/',
            '/"playable_url(?:_quality_hd)?"\s*:\s*"([^"]+)"/',
            '/"contentUrl"\s*:\s*"([^"]+)"/',
            '/<video[^>]+src=["\']([^"\']+)["\']/i',
            '/<source[^>]+src=["\']([^"\']+)["\']/i',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match_all($pattern, $html, $ms)) {
                foreach ($ms[1] as $raw) {
                    $found[] = ['url' => tg_ig_clean_url($raw), 'width' => 0];
                }
            }
        }

        return tg_ig_normalize_videos($found);
    }

    /**
     * Parses an Instagram JSON response (API media info / ?__a=1 / GraphQL shape).
     * Returns ['videos' => [...], 'thumbnail' => ?string, 'title' => string]
     */
    function tg_ig_parse_json_data(array $data): array
    {
        $item = null;

        if (isset($data['items'][0]) && is_array($data['items'][0])) {
            $item = $data['items'][0];
        } elseif (isset($data['data']['xdt_shortcode_media']) && is_array($data['data']['xdt_shortcode_media'])) {
            $item = $data['data']['xdt_shortcode_media'];
        } elseif (isset($data['shortcode_media']) && is_array($data['shortcode_media'])) {
            $item = $data['shortcode_media'];
        } elseif (isset($data['graphql']['shortcode_media']) && is_array($data['graphql']['shortcode_media'])) {
            $item = $data['graphql']['shortcode_media'];
        }

        if (!$item) {
            return ['videos' => [], 'thumbnail' => null, 'title' => ''];
        }

        $found = [];
        if (!empty($item['video_versions']) && is_array($item['video_versions'])) {
            foreach ($item['video_versions'] as $vv) {
                if (!empty($vv['url'])) {
                    $found[] = ['url' => $vv['url'], 'width' => (int)($vv['width'] ?? 0)];
                }
            }
        }
        if (!empty($item['video_url'])) {
            $found[] = ['url' => $item['video_url'], 'width' => 0];
        }

        $thumb = null;
        if (!empty($item['image_versions2']['candidates'][0]['url'])) {
            $thumb = $item['image_versions2']['candidates'][0]['url'];
        } elseif (!empty($item['display_url'])) {
            $thumb = $item['display_url'];
        } elseif (!empty($item['display_resources'][0]['src'])) {
            $thumb = $item['display_resources'][0]['src'];
        }

        $title = '';
        if (!empty($item['caption']['text'])) {
            $title = (string)$item['caption']['text'];
        } elseif (!empty($item['edge_media_to_caption']['edges'][0]['node']['text'])) {
            $title = (string)$item['edge_media_to_caption']['edges'][0]['node']['text'];
        } elseif (!empty($item['accessibility_caption'])) {
            $title = (string)$item['accessibility_caption'];
        }

        return ['videos' => tg_ig_normalize_videos($found), 'thumbnail' => $thumb, 'title' => $title];
    }

    /** Finds the preview thumbnail URL in the prepared HTML */
    function tg_ig_find_thumbnail(string $html): ?string
    {
        $patterns = [
            '/<meta[^>]+property=["\']og:image["\'][^>]*content=["\']([^"\']+)["\']/i',
            '/<meta[^>]+content=["\']([^"\']+)["\'][^>]*property=["\']og:image["\']/i',
            '/"display_url"\s*:\s*"([^"]+)"/',
            '/"thumbnail_src"\s*:\s*"([^"]+)"/',
            '/<img[^>]+src=["\']([^"\']+cdninstagram[^"\']+)["\']/i',
            '/<img[^>]+src=["\']([^"\']+fbcdn[^"\']+)["\']/i',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $m)) {
                $u = tg_ig_clean_url($m[1]);
                if (preg_match('~^https?://~i', $u)) {
                    return $u;
                }
            }
        }
        return null;
    }

    /** Builds a short title from the caption / og tags */
    function tg_ig_find_title(string $html): string
    {
        $caption = '';

        if (preg_match('/"caption"\s*:\s*\{[^{}]*?"text"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/s', $html, $m)) {
            $caption = $m[1];
        } elseif (preg_match('/"accessibility_caption"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/s', $html, $m)) {
            $caption = $m[1];
        }
        if ($caption === '' && preg_match('/property=["\']og:description["\'][^>]*content=["\']([^"\']+)["\']/i', $html, $m)) {
            $caption = $m[1];
        }
        if ($caption === '' && preg_match('/property=["\']og:title["\'][^>]*content=["\']([^"\']+)["\']/i', $html, $m)) {
            $caption = $m[1];
        }

        return tg_ig_format_title($caption);
    }

    /** Cleans up a caption/title string (max 120 chars, single line, fallback text) */
    function tg_ig_format_title(string $caption): string
    {
        $caption = str_replace(['\\n', '\\r', '\\"', '\\/'], ["\n", '', '"', '/'], $caption);
        $caption = trim(preg_replace('/\s+/u', ' ', $caption));
        if ($caption === '') {
            $caption = 'Instagram Video';
        }
        return function_exists('mb_substr') ? mb_substr($caption, 0, 120) : substr($caption, 0, 120);
    }

    /** Builds the HD/SD links list from a normalized video list */
    function tg_ig_build_links(array $videos): array
    {
        // Largest width first
        usort($videos, static function ($a, $b) {
            return $b['width'] <=> $a['width'];
        });

        $links = [];
        if (count($videos) > 1 && $videos[0]['url'] !== $videos[count($videos) - 1]['url']) {
            $links[] = ['quality' => 'hd', 'url' => $videos[0]['url'], 'label' => 'HD (High Quality)'];
            $links[] = ['quality' => 'sd', 'url' => $videos[count($videos) - 1]['url'], 'label' => 'SD (Standard)'];
        } else {
            $links[] = ['quality' => 'hd', 'url' => $videos[0]['url'], 'label' => 'Download Video'];
        }
        return $links;
    }

    /**
     * Main entry: extracts video info from an Instagram URL.
     * Returns ['success' => bool, 'platform' => 'instagram', 'title', 'thumbnail', 'video_id', 'links' => [...], 'error' => ...]
     */
    function tg_extract_instagram_info(string $url): array
    {
        $url       = trim($url);
        $shortcode = tg_extract_ig_shortcode($url);

        if (!$shortcode) {
            return [
                'success'  => false,
                'platform' => 'instagram',
                'error'    => 'Invalid Instagram link. Please send a public post, Reel or TV link.',
            ];
        }

        $mediaId = tg_ig_shortcode_to_id($shortcode);
        $isReel  = (bool) preg_match('~/(reel|reels)/~i', $url);

        // ── HTTP header sets ───────────────────────────────────────────────────
        $desktopUA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
        $mobileUA  = 'Mozilla/5.0 (Linux; Android 13; Pixel 7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Mobile Safari/537.36';

        $htmlHeaders = [
            'user-agent: ' . $desktopUA,
            'accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'accept-language: en-US,en;q=0.9',
            'referer: https://www.instagram.com/',
            'x-ig-app-id: 936619743392459',
            'sec-fetch-dest: document',
            'sec-fetch-mode: navigate',
            'sec-fetch-site: none',
        ];
        $mobileHeaders = [
            'user-agent: ' . $mobileUA,
            'accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
            'accept-language: en-US,en;q=0.9',
            'referer: https://www.instagram.com/',
            'x-ig-app-id: 936619743392459',
        ];
        $apiHeaders = [
            'user-agent: ' . $desktopUA,
            'accept: */*',
            'accept-language: en-US,en;q=0.9',
            'referer: https://www.instagram.com/',
            'x-ig-app-id: 936619743392459',
            'x-requested-with: XMLHttpRequest',
        ];

        // ── Strategy list (URL + headers) — tried in order until a video is found ──
        $prefixes = $isReel ? ['reel', 'p'] : ['p', 'reel'];
        $strategies = [];
        foreach ($prefixes as $pfx) {
            $strategies[] = ['name' => "embed/{$pfx}/captioned", 'url' => "https://www.instagram.com/{$pfx}/{$shortcode}/embed/captioned/", 'headers' => $htmlHeaders];
        }
        foreach ($prefixes as $pfx) {
            $strategies[] = ['name' => "embed/{$pfx}", 'url' => "https://www.instagram.com/{$pfx}/{$shortcode}/embed/", 'headers' => $htmlHeaders];
        }
        if ($mediaId) {
            $strategies[] = ['name' => 'api/media-info', 'url' => "https://www.instagram.com/api/v1/media/{$mediaId}/info/", 'headers' => $apiHeaders];
            $strategies[] = ['name' => 'api/media-info-mobile', 'url' => "https://i.instagram.com/api/v1/media/{$mediaId}/info/", 'headers' => $mobileHeaders];
        }
        foreach ($prefixes as $pfx) {
            $strategies[] = ['name' => "page/{$pfx}", 'url' => "https://www.instagram.com/{$pfx}/{$shortcode}/", 'headers' => $htmlHeaders];
        }
        foreach ($prefixes as $pfx) {
            $strategies[] = ['name' => "disco/{$pfx}", 'url' => "https://www.instagram.com/{$pfx}/{$shortcode}/?__a=1&__d=dis", 'headers' => $apiHeaders];
        }
        // Public mirror fallbacks (serve the reel with og:video meta tags)
        $strategies[] = ['name' => 'mirror/ddinstagram', 'url' => "https://www.ddinstagram.com/" . ($isReel ? 'reel' : 'p') . "/{$shortcode}/", 'headers' => $htmlHeaders];
        $strategies[] = ['name' => 'mirror/kkinstagram', 'url' => "https://www.kkinstagram.com/" . ($isReel ? 'reel' : 'p') . "/{$shortcode}/", 'headers' => $htmlHeaders];

        $videos      = [];
        $thumb       = null;
        $title       = '';
        $debug       = [];
        $sawAnyReply = false;

        foreach ($strategies as $s) {
            $res  = tg_ig_http_get($s['url'], $s['headers'], 15);
            $body = $res['body'];
            $code = $res['code'];
            $len  = strlen($body);
            $debug[] = $s['name'] . ' http=' . $code . ' bytes=' . $len;

            if ($body === '' || $code === 0) {
                continue;
            }
            $sawAnyReply = true;

            $trim = ltrim($body);
            $isJson = ($trim !== '' && ($trim[0] === '{' || $trim[0] === '['));

            if ($isJson) {
                $json = json_decode($body, true);
                if (is_array($json)) {
                    $parsed = tg_ig_parse_json_data($json);
                    if (!empty($parsed['videos'])) {
                        $videos = $parsed['videos'];
                        $thumb  = $parsed['thumbnail'];
                        $title  = $parsed['title'];
                        $debug[] = $s['name'] . ' videos=' . count($videos);
                        break;
                    }
                }
                continue;
            }

            $prepared = tg_ig_prepare_html($body);
            $found    = tg_ig_find_videos($prepared);

            if (!empty($found)) {
                $videos = $found;
                $thumb  = tg_ig_find_thumbnail($prepared);
                $title  = tg_ig_find_title($prepared);
                $debug[] = $s['name'] . ' videos=' . count($videos);
                break;
            }

            // Keep the first usable thumbnail/title as fallback metadata
            if ($thumb === null) {
                $thumb = tg_ig_find_thumbnail($prepared);
            }
            if ($title === '') {
                $candidateTitle = tg_ig_find_title($prepared);
                if ($candidateTitle !== 'Instagram Video') {
                    $title = $candidateTitle;
                }
            }
        }

        // Log the attempt summary so failures can be diagnosed from Bot Logs → Errors
        if (function_exists('tg_log_line') && (empty($videos) || empty($thumb))) {
            tg_log_line('errors.log', '[IG] shortcode=' . $shortcode . ' media_id=' . ($mediaId ?: '?') . ' | ' . implode(' | ', array_slice($debug, 0, 12)));
        }

        if (empty($videos)) {
            return [
                'success'  => false,
                'platform' => 'instagram',
                'video_id' => $shortcode,
                'error'    => $sawAnyReply
                    ? 'No video found. This post may be private, a photo post, or Instagram has blocked scraping.'
                    : 'Could not reach Instagram. Please try again later.',
            ];
        }

        $links = tg_ig_build_links($videos);

        return [
            'success'   => true,
            'platform'  => 'instagram',
            'title'     => $title !== '' ? tg_ig_format_title($title) : 'Instagram Video',
            'thumbnail' => $thumb,
            'video_id'  => $shortcode,
            'links'     => $links,
        ];
    }
}
