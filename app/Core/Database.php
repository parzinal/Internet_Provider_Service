<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connect(array $config): void
    {
        if (self::$connection instanceof PDO) {
            return;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            (string) ($config['host'] ?? '127.0.0.1'),
            (int) ($config['port'] ?? 3306),
            (string) ($config['database'] ?? ''),
            (string) ($config['charset'] ?? 'utf8mb4')
        );

        try {
            self::$connection = new PDO(
                $dsn,
                (string) ($config['username'] ?? ''),
                (string) ($config['password'] ?? ''),
                (array) ($config['options'] ?? [])
            );
        } catch (PDOException $exception) {
            throw new PDOException('Database connection failed. Check your .env configuration.', 0, $exception);
        }
    }

    public static function connection(): PDO
    {
        if (!self::$connection instanceof PDO) {
            throw new PDOException('Database connection has not been initialized.');
        }

        return self::$connection;
    }
}
