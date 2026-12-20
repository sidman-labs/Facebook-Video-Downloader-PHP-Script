<?php
/**
 * @File Name: Embeds - Provider Embed Helper
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Converts YouTube, Facebook and Google Drive URLs or iframe snippets into safe, responsive embed iframe HTML for custom ads.
 */
require_once __DIR__ . '/functions.php';

if (!function_exists('xvd_extract_iframe_src')) {
    function xvd_extract_iframe_src(string $content): ?string
    {
        if (preg_match('/<iframe\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\']/i', $content, $match)) {
            return html_entity_decode(trim($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return null;
    }

    function xvd_extract_youtube_id(string $content): ?string
    {
        $content = html_entity_decode(trim($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match(
            '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~i',
            $content,
            $match
        )) {
            return $match[1];
        }
        return null;
    }

    function xvd_extract_drive_id(string $content): ?string
    {
        $content = html_entity_decode(trim($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('~/(?:file/d|document/d|presentation/d|spreadsheets/d)/([A-Za-z0-9_-]+)~i', $content, $match)) {
            return $match[1];
        }
        $url = filter_var($content, FILTER_VALIDATE_URL);
        if ($url) {
            $parts = parse_url($url);
            parse_str($parts['query'] ?? '', $query);
            if (!empty($query['id']) && preg_match('/^[A-Za-z0-9_-]+$/', $query['id'])) {
                return $query['id'];
            }
        }
        return null;
    }

    function xvd_is_host(string $url, array $allowedHosts): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host);
        foreach ($allowedHosts as $allowedHost) {
            if ($host === $allowedHost || substr($host, -strlen('.' . $allowedHost)) === '.' . $allowedHost) {
                return true;
            }
        }
        return false;
    }

    function xvd_get_facebook_href(string $content): ?string
    {
        $content = html_entity_decode(trim($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (preg_match('~\bdata-href\s*=\s*["\']([^"\']+)["\']~i', $content, $match)) {
            $href = html_entity_decode(trim($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (xvd_is_host($href, ['facebook.com', 'fb.watch'])) {
                return $href;
            }
        }
        if (preg_match('~https?://(?:www\.)?(?:facebook\.com|fb\.watch)/[^\s"\']+~i', $content, $match)) {
            $href = rtrim($match[0], '.,;');
            if (stripos($href, '/plugins/') === false) {
                return $href;
            }
        }
        return null;
    }

    function xvd_get_embed_src(string $type, string $content): ?string
    {
        $content = html_entity_decode(trim($content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $iframeSrc = xvd_extract_iframe_src($content);

        if ($type === 'youtube') {
            $videoId = xvd_extract_youtube_id($iframeSrc ?: $content);
            return $videoId ? 'https://www.youtube.com/embed/' . rawurlencode($videoId) . '?rel=0' : null;
        }
        if ($type === 'facebook') {
            if ($iframeSrc && xvd_is_host($iframeSrc, ['facebook.com'])) {
                $pluginPath = strtolower((string) parse_url($iframeSrc, PHP_URL_PATH));
                if (strpos($pluginPath, '/plugins/video.php') !== false) {
                    return $iframeSrc;
                }
            }
            $facebookHref = xvd_get_facebook_href($content);
            return $facebookHref
                ? 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($facebookHref) . '&show_text=false&width=500'
                : null;
        }
        if ($type === 'gdrive') {
            $driveId = xvd_extract_drive_id($iframeSrc ?: $content);
            return $driveId ? 'https://drive.google.com/file/d/' . rawurlencode($driveId) . '/preview' : null;
        }
        return null;
    }

    function xvd_render_embed(string $type, string $content): string
    {
        $src = xvd_get_embed_src($type, $content);
        if (!$src) {
            return '<p class="embed-error">The saved ' . e(strtoupper($type)) . ' link is not valid or is not publicly accessible.</p>';
        }
        return '<div class="embed-frame"><iframe src="' . e($src) . '" title="' . e(ucfirst($type) . ' advertisement') . '" '
            . 'loading="lazy" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" '
            . 'referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>';
    }
}
