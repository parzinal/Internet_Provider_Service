<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap_cli.php';

use App\Core\Database;

$db = Database::connection();

$db->exec(
    'CREATE TABLE IF NOT EXISTS schema_seeders (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        version VARCHAR(255) NOT NULL UNIQUE,
        executed_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);

$files = glob(base_path('database/seeders/*.sql')) ?: [];
sort($files, SORT_STRING);

foreach ($files as $file) {
    $version = basename($file);

    $check = $db->prepare('SELECT id FROM schema_seeders WHERE version = :version LIMIT 1');
    $check->execute(['version' => $version]);
    if ($check->fetch()) {
        fwrite(STDOUT, "[SKIP] {$version}\n");
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "[FAIL] Cannot read {$version}\n");
        exit(1);
    }

    try {
        $db->beginTransaction();
        $db->exec($sql);

        $insert = $db->prepare('INSERT INTO schema_seeders (version, executed_at) VALUES (:version, NOW())');
        $insert->execute(['version' => $version]);

        $db->commit();
        fwrite(STDOUT, "[OK] {$version}\n");
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        fwrite(STDERR, "[FAIL] {$version}: {$exception->getMessage()}\n");
        exit(1);
    }
}

fwrite(STDOUT, "Seeding complete.\n");
