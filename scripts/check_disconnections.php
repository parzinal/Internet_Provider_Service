<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap_cli.php';

use App\Services\DisconnectionService;

$actorUserId = isset($argv[1]) ? (int) $argv[1] : 1;

$service = new DisconnectionService();
$count = $service->processOverdueDisconnects($actorUserId);

fwrite(STDOUT, "Processed disconnections: {$count}\n");
