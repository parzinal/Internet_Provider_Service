<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap_cli.php';

use App\Services\DatabaseBackupService;

$actorUserId = 1;
$force = false;

foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--force') {
        $force = true;
        continue;
    }

    if (ctype_digit($argument) && (int) $argument > 0) {
        $actorUserId = (int) $argument;
        continue;
    }

    fwrite(STDERR, "Invalid argument: {$argument}\n");
    fwrite(STDERR, "Usage: php scripts/generate_month_end_backup.php [actor_user_id] [--force]\n");
    exit(1);
}

$service = new DatabaseBackupService();

try {
    $result = $service->ensureMonthEndBackup($actorUserId, $force);
} catch (\Throwable $exception) {
    fwrite(STDERR, 'Month-end backup failed: ' . $exception->getMessage() . "\n");
    exit(1);
}

if ($result === null) {
    fwrite(STDOUT, "No month-end backup created (not month-end yet or backup already exists for this month).\n");
    exit(0);
}

fwrite(
    STDOUT,
    'Month-end backup created: '
    . $result['file_name']
    . ' ('
    . $result['size_human']
    . ', '
    . $result['table_count']
    . " tables).\n"
);
