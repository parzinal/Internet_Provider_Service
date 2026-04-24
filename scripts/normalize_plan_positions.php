<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap_cli.php';

use App\Core\Database;

$pdo = Database::connection();
$rows = $pdo->query('SELECT id FROM plans ORDER BY display_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);

if (!is_array($rows) || $rows === []) {
    fwrite(STDOUT, "No plans found.\n");
    exit(0);
}

$update = $pdo->prepare('UPDATE plans SET display_order = :display_order, updated_at = NOW() WHERE id = :id');
$position = 1;

foreach ($rows as $row) {
    $update->execute([
        'display_order' => $position,
        'id' => (int) ($row['id'] ?? 0),
    ]);
    $position++;
}

fwrite(STDOUT, 'Normalized plan positions: ' . (string) ($position - 1) . PHP_EOL);
