<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap_cli.php';

use App\Services\BillingService;

$month = $argv[1] ?? date('Y-m');
$actorUserId = isset($argv[2]) ? (int) $argv[2] : 1;

if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    fwrite(STDERR, "Invalid month format. Use YYYY-MM.\n");
    exit(1);
}

$service = new BillingService();
$count = $service->generateForMonth($month, $actorUserId);

fwrite(STDOUT, "Generated {$count} bills for {$month}.\n");
