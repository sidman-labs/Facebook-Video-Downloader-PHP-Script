<?php
/**
 * @File Name: Database - PDO Connection Wrapper
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Singleton PDO database class — connects to MySQL, creates the database if missing and provides safe query, fetch, fetchAll and execute helpers.
 */
require_once __DIR__ . '/config.php';

class Database
{
    private static ?Database $instance = null;
    private ?PDO $conn = null;
    private string $lastError = '';

    private function __construct()
    {
        $dbName = str_replace('`', '', DB_NAME);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            // Connect directly to the database first
            $this->conn = new PDO(
                'mysql:host=' . DB_HOST . ';dbname=' . $dbName . ';charset=utf8mb4',
                DB_USER,
                DB_PASS,
                $options
            );
        } catch (PDOException $e) {
            // Database may not exist yet: create it, then reconnect
            try {
                $tmp = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
                $tmp->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $this->conn = new PDO(
                    'mysql:host=' . DB_HOST . ';dbname=' . $dbName . ';charset=utf8mb4',
                    DB_USER,
                    DB_PASS,
                    $options
                );
            } catch (PDOException $e2) {
                $this->lastError = $e2->getMessage();
                error_log('Database Connection Error: ' . $e2->getMessage());
                $this->conn = null;
            }
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): ?PDO
    {
        return $this->conn;
    }

    public function isConnected(): bool
    {
        return $this->conn !== null;
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    public function query(string $sql, array $params = [])
    {
        if (!$this->isConnected()) {
            return false;
        }
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            $this->lastError = $e->getMessage();
            error_log('Query Error: ' . $e->getMessage());
            return false;
        }
    }

    public function fetch(string $sql, array $params = [])
    {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetch() : false;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->query($sql, $params);
        return $stmt ? $stmt->fetchAll() : [];
    }

    public function execute(string $sql, array $params = []): bool
    {
        return $this->query($sql, $params) !== false;
    }

    public function lastInsertId(): string
    {
        return $this->conn ? $this->conn->lastInsertId() : '0';
    }
}

function getDB(): Database
{
    return Database::getInstance();
}
