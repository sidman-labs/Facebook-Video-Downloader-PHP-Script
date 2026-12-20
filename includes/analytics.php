<?php
/**
 * @File Name: Analytics - Visitor & Download Tracker
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Tracks site visitors and download requests, ensures tracking tables exist and returns summary, daily chart, country, device and referrer statistics for the admin panel.
 */
require_once __DIR__ . '/functions.php';

class Analytics
{
    private Database $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function ensureTables(): void
    {
        if (!$this->db->isConnected()) {
            return;
        }
        $this->db->execute(
            "CREATE TABLE IF NOT EXISTS visitors (
                id INT AUTO_INCREMENT PRIMARY KEY,
                ip_address VARCHAR(45),
                user_agent TEXT,
                country VARCHAR(100),
                device_type VARCHAR(50),
                referrer TEXT,
                visited_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_visited_at (visited_at),
                INDEX idx_ip (ip_address)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
        $this->db->execute(
            "CREATE TABLE IF NOT EXISTS downloads (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tweet_url VARCHAR(500) NOT NULL,
                tweet_id VARCHAR(50),
                video_url TEXT,
                thumbnail_url TEXT,
                ip_address VARCHAR(45),
                user_agent TEXT,
                country VARCHAR(100),
                device_type VARCHAR(50),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_tweet_id (tweet_id),
                INDEX idx_created_at (created_at),
                INDEX idx_ip (ip_address)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    /** প্রতি সেশনে একবারই ভিজিটর রেকর্ড করে */
    public function trackVisitor(): void
    {
        if (!$this->db->isConnected() || !empty($_SESSION['visitor_tracked'])) {
            return;
        }
        $_SESSION['visitor_tracked'] = 1;

        $ip     = client_ip();
        $ua     = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $device = device_type($ua);
        $ref    = $_SERVER['HTTP_REFERER'] ?? 'direct';

        $this->db->execute(
            'INSERT INTO visitors (ip_address, user_agent, country, device_type, referrer) VALUES (?, ?, ?, ?, ?)',
            [$ip, $ua, visitor_country($ip), $device, $ref]
        );
    }

    public function trackDownload(string $url, ?string $videoId = null, ?string $videoUrl = null, ?string $thumbnail = null): void
    {
        if (!$this->db->isConnected()) {
            return;
        }
        $ip     = client_ip();
        $ua     = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $device = device_type($ua);

        $this->db->execute(
            'INSERT INTO downloads (tweet_url, tweet_id, video_url, thumbnail_url, ip_address, user_agent, country, device_type)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$url, $videoId, $videoUrl, $thumbnail, $ip, $ua, visitor_country($ip), $device]
        );
    }

    public function summary(): array
    {
        $out = [
            'total_visitors'  => 0,
            'unique_visitors' => 0,
            'total_downloads' => 0,
            'visitors_today'  => 0,
            'downloads_today' => 0,
            'downloads_month' => 0,
        ];
        if (!$this->db->isConnected()) {
            return $out;
        }
        $row = $this->db->fetch("
            SELECT
                (SELECT COUNT(*) FROM visitors) AS total_visitors,
                (SELECT COUNT(DISTINCT ip_address) FROM visitors) AS unique_visitors,
                (SELECT COUNT(*) FROM downloads) AS total_downloads,
                (SELECT COUNT(*) FROM visitors WHERE DATE(visited_at) = CURDATE()) AS visitors_today,
                (SELECT COUNT(*) FROM downloads WHERE DATE(created_at) = CURDATE()) AS downloads_today,
                (SELECT COUNT(*) FROM downloads WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())) AS downloads_month
        ");
        if ($row) {
            foreach ($out as $k => $_) {
                $out[$k] = (int)($row[$k] ?? 0);
            }
        }
        return $out;
    }

    public function daily(int $days = 30): array
    {
        $visitors = [];
        $downloads = [];
        if ($this->db->isConnected()) {
            $days = max(1, min(365, $days));
            $from = $days - 1;
            foreach ($this->db->fetchAll(
                "SELECT DATE(visited_at) AS d, COUNT(*) AS total FROM visitors
                 WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL {$from} DAY) GROUP BY DATE(visited_at)"
            ) as $row) {
                $visitors[$row['d']] = (int)$row['total'];
            }
            foreach ($this->db->fetchAll(
                "SELECT DATE(created_at) AS d, COUNT(*) AS total FROM downloads
                 WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL {$from} DAY) GROUP BY DATE(created_at)"
            ) as $row) {
                $downloads[$row['d']] = (int)$row['total'];
            }
        }
        $labels = $v = $d = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('M j', strtotime($date));
            $v[] = $visitors[$date] ?? 0;
            $d[] = $downloads[$date] ?? 0;
        }
        return ['labels' => $labels, 'visitors' => $v, 'downloads' => $d];
    }

    public function topCountries(int $limit = 8): array
    {
        $limit = max(1, min(100, $limit));
        return $this->db->fetchAll(
            "SELECT COALESCE(NULLIF(country, ''), 'Unknown') AS country, COUNT(*) AS total
             FROM visitors GROUP BY country ORDER BY total DESC LIMIT {$limit}"
        );
    }

    public function deviceStats(): array
    {
        return $this->db->fetchAll(
            "SELECT COALESCE(NULLIF(device_type, ''), 'Unknown') AS device_type, COUNT(*) AS total
             FROM visitors GROUP BY device_type ORDER BY total DESC"
        );
    }

    public function topReferrers(int $limit = 8): array
    {
        $limit = max(1, min(100, $limit));
        return $this->db->fetchAll(
            "SELECT COALESCE(NULLIF(referrer, ''), 'Direct') AS referrer, COUNT(*) AS total
             FROM visitors GROUP BY referrer ORDER BY total DESC LIMIT {$limit}"
        );
    }
}
