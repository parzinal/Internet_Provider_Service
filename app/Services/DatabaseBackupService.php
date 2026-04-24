<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

final class DatabaseBackupService
{
    private PDO $db;
    private AuditService $audit;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->audit = new AuditService();
    }

    public function createStaticBackup(int $actorUserId): array
    {
        $databaseName = $this->exportDatabaseName();

        return $this->createBackup(
            $databaseName . '_' . date('Ymd_His') . '.sql',
            $actorUserId,
            'settings.backup.created'
        );
    }

    public function ensureMonthEndBackup(int $actorUserId, bool $force = false): ?array
    {
        if (!$force && !$this->isLastDayOfMonth()) {
            return null;
        }

        $databaseName = $this->exportDatabaseName();
        $monthKey = date('Ym');
        $fileName = $databaseName . '_month_end_' . $monthKey . '.sql';
        $existingPath = $this->backupDirectory() . DIRECTORY_SEPARATOR . $fileName;

        if (is_file($existingPath)) {
            return null;
        }

        return $this->createBackup(
            $fileName,
            $actorUserId,
            'settings.backup.month_end_auto_created',
            [
                'schedule' => 'month_end',
                'month' => $monthKey,
            ]
        );
    }

    public function findBackupForDownload(string $fileName): ?array
    {
        $trimmed = trim($fileName);
        if ($trimmed === '') {
            return null;
        }

        $safeFileName = basename($trimmed);
        if ($safeFileName !== $trimmed) {
            return null;
        }

        if (!preg_match('/^[A-Za-z0-9._-]+\.sql$/', $safeFileName)) {
            return null;
        }

        $absolutePath = $this->backupDirectory() . DIRECTORY_SEPARATOR . $safeFileName;
        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            return null;
        }

        return [
            'file_name' => $safeFileName,
            'absolute_path' => $absolutePath,
            'size_bytes' => (int) (filesize($absolutePath) ?: 0),
        ];
    }

    public function exportDatabaseName(): string
    {
        $name = trim((string) config('database.database', 'internet_cable_provider'));
        if ($name === '' || !preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            return 'internet_cable_provider';
        }

        return $name;
    }

    private function createBackup(string $fileName, int $actorUserId, string $eventType, array $eventPayload = []): array
    {
        $backupDirectory = $this->backupDirectory();
        if (!is_dir($backupDirectory) && !mkdir($backupDirectory, 0755, true) && !is_dir($backupDirectory)) {
            throw new RuntimeException('Unable to create backup directory.');
        }

        $filePath = $backupDirectory . DIRECTORY_SEPARATOR . $fileName;

        $tables = $this->listTables();
        if ($tables === []) {
            throw new RuntimeException('No database tables found to backup.');
        }

        $databaseName = $this->exportDatabaseName();
        $host = trim((string) config('database.host', 'localhost'));
        $port = (int) config('database.port', 3306);
        $serverVersion = $this->serverVersion();
        $generatedAt = date('M d, Y \a\t h:i A');

        $lines = [
            '-- phpMyAdmin SQL Dump',
            '-- version 5.2.x',
            '-- https://www.phpmyadmin.net/',
            '--',
            '-- Host: ' . ($host !== '' ? $host : 'localhost') . ':' . $port,
            '-- Generation Time: ' . $generatedAt,
            '-- Server version: ' . $serverVersion,
            '-- PHP Version: ' . PHP_VERSION,
            '',
            'SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";',
            'START TRANSACTION;',
            'SET time_zone = "+00:00";',
            '',
            '/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;',
            '/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;',
            '/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;',
            '/*!40101 SET NAMES utf8mb4 */;',
            '',
            '--',
            '-- Database: `' . $databaseName . '`',
            '--',
            '',
            'SET FOREIGN_KEY_CHECKS = 0;',
            '',
        ];

        $totalRows = 0;

        foreach ($tables as $tableName) {
            $safeTable = str_replace('`', '``', $tableName);
            $createTableSql = $this->tableCreateSql($safeTable);
            $rows = $this->tableRows($safeTable);

            $lines[] = '-- --------------------------------------------------------';
            $lines[] = '';
            $lines[] = '--';
            $lines[] = '-- Table structure for table `' . $safeTable . '`';
            $lines[] = '--';
            $lines[] = '';
            $lines[] = 'DROP TABLE IF EXISTS `' . $safeTable . '`;';
            $lines[] = $createTableSql . ';';
            $lines[] = '';

            if ($rows !== []) {
                $lines[] = '--';
                $lines[] = '-- Dumping data for table `' . $safeTable . '`';
                $lines[] = '--';
                $lines[] = '';

                foreach ($rows as $row) {
                    $columns = array_keys($row);
                    $columnList = implode(', ', array_map(
                        static fn (string $column): string => '`' . str_replace('`', '``', $column) . '`',
                        $columns
                    ));

                    $valueList = implode(', ', array_map(
                        fn (mixed $value): string => $this->sqlLiteral($value),
                        array_values($row)
                    ));

                    $lines[] = 'INSERT INTO `' . $safeTable . '` (' . $columnList . ') VALUES (' . $valueList . ');';
                    $totalRows++;
                }

                $lines[] = '';
            }
        }

        $lines[] = 'SET FOREIGN_KEY_CHECKS = 1;';
        $lines[] = 'COMMIT;';
        $lines[] = '';
        $lines[] = '/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;';
        $lines[] = '/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;';
        $lines[] = '/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;';

        $content = implode("\n", $lines) . "\n";
        if (file_put_contents($filePath, $content) === false) {
            throw new RuntimeException('Failed to write backup file.');
        }

        $relativePath = 'storage/exports/db_backups/' . $fileName;
        $auditPayload = array_merge(
            $eventPayload,
            [
                'file_name' => $fileName,
                'path' => $relativePath,
                'table_count' => count($tables),
                'row_count' => $totalRows,
            ]
        );

        $this->audit->log(
            $eventType,
            'backup',
            null,
            $auditPayload,
            $actorUserId
        );

        return [
            'file_name' => $fileName,
            'path' => $relativePath,
            'table_count' => count($tables),
            'row_count' => $totalRows,
            'size_human' => $this->formatBytes((int) (filesize($filePath) ?: 0)),
        ];
    }

    public function deleteBackup(string $fileName, int $actorUserId): bool
    {
        $match = $this->findBackupForDownload($fileName);
        if (!is_array($match)) {
            return false;
        }

        $absolutePath = (string) $match['absolute_path'];
        if (!@unlink($absolutePath)) {
            throw new RuntimeException('Failed to delete backup file.');
        }

        $safeFileName = (string) $match['file_name'];
        $this->audit->log(
            'settings.backup.deleted',
            'backup',
            null,
            [
                'file_name' => $safeFileName,
                'path' => 'storage/exports/db_backups/' . $safeFileName,
                'size_bytes' => (int) ($match['size_bytes'] ?? 0),
            ],
            $actorUserId
        );

        return true;
    }

    public function listBackups(int $limit = 12): array
    {
        $listing = $this->listBackupsPage(1, $limit);
        return $listing['items'];
    }

    public function listBackupsPage(int $page = 1, int $perPage = 25): array
    {
        $safePerPage = max(1, min(25, $perPage));
        $safePage = max(1, $page);

        $directory = $this->backupDirectory();
        if (!is_dir($directory)) {
            return [
                'items' => [],
                'pagination' => [
                    'page' => 1,
                    'per_page' => $safePerPage,
                    'total_items' => 0,
                    'total_pages' => 1,
                    'from_item' => 0,
                    'to_item' => 0,
                    'has_prev' => false,
                    'has_next' => false,
                ],
            ];
        }

        $files = glob($directory . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        usort(
            $files,
            static fn (string $left, string $right): int => (int) (filemtime($right) ?: 0) <=> (int) (filemtime($left) ?: 0)
        );

        $totalItems = count($files);
        $totalPages = max(1, (int) ceil($totalItems / $safePerPage));
        if ($safePage > $totalPages) {
            $safePage = $totalPages;
        }

        $offset = ($safePage - 1) * $safePerPage;
        $pageFiles = $totalItems === 0 ? [] : array_slice($files, $offset, $safePerPage);

        $result = [];
        foreach ($pageFiles as $file) {
            $size = (int) (filesize($file) ?: 0);
            $mtime = (int) (filemtime($file) ?: time());
            $name = basename($file);

            $result[] = [
                'file_name' => $name,
                'path' => 'storage/exports/db_backups/' . $name,
                'created_at' => date('Y-m-d H:i:s', $mtime),
                'size_human' => $this->formatBytes($size),
            ];
        }

        $fromItem = $totalItems === 0 ? 0 : ($offset + 1);
        $toItem = $totalItems === 0 ? 0 : ($offset + count($result));

        return [
            'items' => $result,
            'pagination' => [
                'page' => $safePage,
                'per_page' => $safePerPage,
                'total_items' => $totalItems,
                'total_pages' => $totalPages,
                'from_item' => $fromItem,
                'to_item' => $toItem,
                'has_prev' => $safePage > 1,
                'has_next' => $safePage < $totalPages,
            ],
        ];
    }

    private function backupDirectory(): string
    {
        return base_path('storage/exports/db_backups');
    }

    private function isLastDayOfMonth(): bool
    {
        return date('j') === date('t');
    }

    private function serverVersion(): string
    {
        try {
            $value = $this->db->query('SELECT VERSION()')->fetchColumn();
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        } catch (\Throwable) {
            // Keep backup generation resilient even if version lookup fails.
        }

        return 'unknown';
    }

    private function listTables(): array
    {
        $stmt = $this->db->query('SHOW TABLES');
        $tables = [];

        while (($tableName = $stmt->fetchColumn()) !== false) {
            $tables[] = (string) $tableName;
        }

        sort($tables, SORT_STRING);

        return $tables;
    }

    private function tableCreateSql(string $safeTableName): string
    {
        $stmt = $this->db->query('SHOW CREATE TABLE `' . $safeTableName . '`');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row) || !isset($row['Create Table'])) {
            throw new RuntimeException('Failed to read table structure for ' . $safeTableName . '.');
        }

        return (string) $row['Create Table'];
    }

    private function tableRows(string $safeTableName): array
    {
        $stmt = $this->db->query('SELECT * FROM `' . $safeTableName . '`');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return is_array($rows) ? $rows : [];
    }

    private function sqlLiteral(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $this->db->quote((string) $value);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 2) . ' KB';
        }

        return number_format($bytes / 1048576, 2) . ' MB';
    }
}
