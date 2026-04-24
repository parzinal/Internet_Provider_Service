<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap_cli.php';

$service = new App\Services\SubscriberService();
$db = App\Core\Database::connection();

$account = 'SEED-IMPORT-RUN-' . date('His');
$payload = [
    'account_number' => $account,
    'first_name' => 'Imported',
    'last_name' => 'PastMonth',
    'middle_name' => '',
    'status' => 'active',
    'activated_at' => date('Y-m-d', strtotime('-3 months')),
    'plan_name' => '100Mbps Package',
    'id_type' => 'other',
    'id_photo_path' => '',
    'contact_number' => '',
    'email' => '',
    'address' => '',
    'total_cable_meters' => '50',
    'free_cable_meters' => '50',
    'extra_meter_rate' => '10',
    'modem_cost' => '0',
    'misc_fee' => '0',
    'due_day_override' => '15',
    'internet_fee' => '2500',
];

$id = $service->create($payload, 1);

$stmt = $db->prepare('SELECT subscriber_type FROM subscribers WHERE id = :id');
$stmt->execute(['id' => $id]);
$type = (string) ($stmt->fetchColumn() ?: '');

$stmt2 = $db->prepare("SELECT COUNT(*) FROM bills WHERE subscriber_id = :id AND status = 'unpaid'");
$stmt2->execute(['id' => $id]);
$unpaid = (int) $stmt2->fetchColumn();

echo 'id=' . $id . ';account=' . $account . ';type=' . $type . ';unpaid=' . $unpaid . PHP_EOL;
<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap_cli.php';

use App\Core\Database;
use App\Services\SubscriberService;

$service = new SubscriberService();
$db = Database::connection();

$account = 'SEED-IMPORT-RUN-' . date('His');
$payload = [
    'account_number' => $account,
    'first_name' => 'Imported',
    'last_name' => 'PastMonth',
    'middle_name' => '',
    'status' => 'active',
    'activated_at' => date('Y-m-d', strtotime('-3 months')),
    'plan_name' => '100Mbps Package',
    'id_type' => 'other',
    'id_photo_path' => '',
    'contact_number' => '',
    'email' => '',
    'address' => '',
    'total_cable_meters' => '50',
    'free_cable_meters' => '50',
    'extra_meter_rate' => '10',
    'modem_cost' => '0',
    'misc_fee' => '0',
    'due_day_override' => '15',
    'internet_fee' => '2500',
];

$id = $service->create($payload, 1);

$stmt = $db->prepare('SELECT subscriber_type FROM subscribers WHERE id = :id');
$stmt->execute(['id' => $id]);
$type = (string) ($stmt->fetchColumn() ?: '');

$stmt2 = $db->prepare("SELECT COUNT(*) FROM bills WHERE subscriber_id = :id AND status = 'unpaid'");
$stmt2->execute(['id' => $id]);
$unpaid = (int) $stmt2->fetchColumn();

echo 'id=' . $id . ';account=' . $account . ';type=' . $type . ';unpaid=' . $unpaid . PHP_EOL;
<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap_cli.php';

use App\Core\Database;
use App\Services\SubscriberService;

$service = new SubscriberService();
$db = Database::connection();

$account = 'SEED-IMPORT-RUN-' . date('His');
$payload = [
    'account_number' => $account,
    'first_name' => 'Imported',
    'last_name' => 'PastMonth',
    'middle_name' => '',
    'status' => 'active',
    'activated_at' => date('Y-m-d', strtotime('-3 months')),
    'plan_name' => '100Mbps Package',
    'id_type' => 'other',
    'id_photo_path' => '',
    'contact_number' => '',
    'email' => '',
    'address' => '',
    'total_cable_meters' => '50',
    'free_cable_meters' => '50',
    'extra_meter_rate' => '10',
    'modem_cost' => '0',
    'misc_fee' => '0',
    'due_day_override' => '15',
    'internet_fee' => '2500',
];

$id = $service->create($payload, 1);

$stmt = $db->prepare('SELECT subscriber_type FROM subscribers WHERE id = :id');
$stmt->execute(['id' => $id]);
$type = (string) ($stmt->fetchColumn() ?: '');

$stmt2 = $db->prepare("SELECT COUNT(*) FROM bills WHERE subscriber_id = :id AND status = 'unpaid'");
$stmt2->execute(['id' => $id]);
$unpaid = (int) $stmt2->fetchColumn();

echo 'id=' . $id . ';account=' . $account . ';type=' . $type . ';unpaid=' . $unpaid . PHP_EOL;
