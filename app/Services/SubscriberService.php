<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Repositories\SubscriberRepository;
use DateTimeImmutable;
use RuntimeException;

final class SubscriberService
{
    private SubscriberRepository $subscribers;
    private PlanService $plans;
    private CryptoService $crypto;
    private AuditService $audit;
    private BillingService $billing;

    public function __construct()
    {
        $this->subscribers = new SubscriberRepository();
        $this->plans = new PlanService();
        $this->crypto = new CryptoService();
        $this->audit = new AuditService();
        $this->billing = new BillingService();
    }

    public function create(array $payload, int $actorUserId): int
    {
        $activatedAt = $this->resolveActivatedAt((string) ($payload['activated_at'] ?? ''));
        $subscriberType = $this->resolveSubscriberTypeByActivationDate($activatedAt);

        $freeMeters = isset($payload['free_cable_meters']) && $payload['free_cable_meters'] !== ''
            ? (float) $payload['free_cable_meters']
            : (float) config('billing.default_free_cable_meters', 50);

        $totalMeters = (float) ($payload['total_cable_meters'] ?? 0);
        $extraMeterRate = isset($payload['extra_meter_rate']) && $payload['extra_meter_rate'] !== ''
            ? (float) $payload['extra_meter_rate']
            : (float) config('billing.default_extra_meter_rate', 15);

        $modemCost = (float) ($payload['modem_cost'] ?? 0);
        $miscFee = (float) ($payload['misc_fee'] ?? 0);
        $dueDayRaw = $payload['due_day_override'] ?? '';
        $dueDayOverride = $dueDayRaw !== ''
            ? (int) $dueDayRaw
            : min(30, (int) date('j', strtotime($activatedAt)));

        $extraMeters = max(0, $totalMeters - $freeMeters);
        $extraMeterCharge = $extraMeters * $extraMeterRate;
        $planAmount = $this->resolvePlanAmount(
            (string) ($payload['plan_name'] ?? ''),
            (float) ($payload['internet_fee'] ?? config('billing.default_internet_fee', 250))
        );

        $accountNumber = strtoupper(trim((string) ($payload['account_number'] ?? '')));
        if ($accountNumber === '') {
            throw new RuntimeException('Account number is required.');
        }

        if ($this->subscribers->accountNumberExists($accountNumber)) {
            throw new RuntimeException('Account number already exists. Please enter a different account number.');
        }

        $subscriberData = [
            'account_number' => $accountNumber,
            'first_name' => (string) ($payload['first_name'] ?? ''),
            'last_name' => (string) ($payload['last_name'] ?? ''),
            'middle_name' => (string) ($payload['middle_name'] ?? ''),
            'status' => (string) ($payload['status'] ?? 'active'),
            'subscriber_type' => $subscriberType,
            'plan_name' => (string) ($payload['plan_name'] ?? ''),
            'id_type' => (string) ($payload['id_type'] ?? 'other'),
            'id_photo_path' => $this->encryptNullableValue((string) ($payload['id_photo_path'] ?? '')),
            'contact_number_enc' => $this->encryptNullableValue((string) ($payload['contact_number'] ?? '')),
            'email_enc' => $this->encryptNullableValue((string) ($payload['email'] ?? '')),
            'address_enc' => $this->encryptNullableValue((string) ($payload['address'] ?? '')),
            'activated_at' => $activatedAt,
        ];

        $db = Database::connection();
        $db->beginTransaction();

        try {
            $subscriberId = $this->subscribers->createSubscriber($subscriberData);
            $backlogBillsCreated = 0;

            $this->subscribers->createSubscription([
                'subscriber_id' => $subscriberId,
                'cable_fee' => $extraMeterCharge,
                'internet_fee' => $planAmount,
                'free_cable_meters' => $freeMeters,
                'total_cable_meters' => $totalMeters,
                'extra_meter_rate' => $extraMeterRate,
                'modem_cost' => $modemCost,
                'misc_fee' => $miscFee,
                'due_day_override' => $dueDayOverride,
            ]);

            if (
                $subscriberType === 'regular'
                && in_array((string) $subscriberData['status'], ['active', 'for_reactivation'], true)
            ) {
                $backlogBillsCreated = $this->billing->generateMissingForSubscriberUntilCurrentMonth($subscriberId, $actorUserId);
            }

            $this->audit->log(
                'subscriber.created',
                'subscriber',
                $subscriberId,
                [
                    'account_number' => $subscriberData['account_number'],
                    'subscriber_type' => $subscriberData['subscriber_type'],
                    'activation_date' => substr($activatedAt, 0, 10),
                    'plan_name' => $subscriberData['plan_name'],
                    'plan_amount' => $planAmount,
                    'id_type' => $subscriberData['id_type'],
                    'extra_meter_charge' => $extraMeterCharge,
                    'modem_cost' => $modemCost,
                    'misc_fee' => $miscFee,
                    'import_backlog_bills_created' => $backlogBillsCreated,
                ],
                $actorUserId
            );

            $db->commit();

            return $subscriberId;
        } catch (\Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }

    public function generateNextAccountNumber(): string
    {
        $nextSequence = $this->subscribers->highestAccountNumberSequence() + 1;
        return sprintf('SUB-%04d', $nextSequence);
    }

    public function search(array $filters): array
    {
        $rows = $this->subscribers->search($filters);
        $addressFilter = strtolower(trim((string) ($filters['address'] ?? '')));
        $activatedFrom = trim((string) ($filters['activated_from'] ?? ''));
        $activatedTo = trim((string) ($filters['activated_to'] ?? ''));

        if (!$this->isValidDateFilterValue($activatedFrom)) {
            $activatedFrom = '';
        }

        if (!$this->isValidDateFilterValue($activatedTo)) {
            $activatedTo = '';
        }

        if ($activatedFrom !== '' && $activatedTo !== '' && $activatedFrom > $activatedTo) {
            [$activatedFrom, $activatedTo] = [$activatedTo, $activatedFrom];
        }

        $result = [];

        foreach ($rows as $row) {
            $contactNumber = $this->decryptNullableValue((string) ($row['contact_number_enc'] ?? ''), true) ?? '';
            $email = $this->decryptNullableValue((string) ($row['email_enc'] ?? ''), true) ?? '';
            $address = $this->decryptNullableValue((string) ($row['address_enc'] ?? ''), true) ?? '';
            $idPhotoPath = $this->decryptNullableValue((string) ($row['id_photo_path'] ?? ''), true) ?? '';
            $activatedAt = substr(trim((string) ($row['activated_at'] ?? '')), 0, 10);

            if ($addressFilter !== '' && stripos($address, $addressFilter) === false) {
                continue;
            }

            if ($activatedFrom !== '' && ($activatedAt === '' || $activatedAt < $activatedFrom)) {
                continue;
            }

            if ($activatedTo !== '' && ($activatedAt === '' || $activatedAt > $activatedTo)) {
                continue;
            }

            $row['contact_number'] = $contactNumber;
            $row['email'] = $email;
            $row['address'] = $address;
            $row['id_photo_path'] = $idPhotoPath;
            $result[] = $row;
        }

        return $result;
    }

    private function isValidDateFilterValue(string $value): bool
    {
        if ($value === '') {
            return true;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date instanceof DateTimeImmutable && $date->format('Y-m-d') === $value;
    }

    public function detailsWithPayments(int $subscriberId): ?array
    {
        $row = $this->subscribers->findWithSubscription($subscriberId);

        if (!is_array($row)) {
            return null;
        }

        $status = (string) ($row['status'] ?? 'active');
        $subscriberType = (string) ($row['subscriber_type'] ?? 'new_subscriber');
        $contactNumber = $this->decryptNullableValue((string) ($row['contact_number_enc'] ?? ''), true) ?? '';
        $email = $this->decryptNullableValue((string) ($row['email_enc'] ?? ''), true) ?? '';
        $address = $this->decryptNullableValue((string) ($row['address_enc'] ?? ''), true) ?? '';
        $idPhotoPath = $this->decryptNullableValue((string) ($row['id_photo_path'] ?? ''), true) ?? '';

        $subscriber = [
            'id' => (int) ($row['id'] ?? 0),
            'account_number' => (string) ($row['account_number'] ?? ''),
            'first_name' => (string) ($row['first_name'] ?? ''),
            'last_name' => (string) ($row['last_name'] ?? ''),
            'middle_name' => (string) ($row['middle_name'] ?? ''),
            'status' => $status,
            'status_label' => str_replace('_', ' ', ucwords(strtolower($status), '_')),
            'subscriber_type' => $subscriberType,
            'subscriber_type_label' => $subscriberType === 'regular' ? 'Regular' : 'New Subscriber',
            'plan_name' => (string) ($row['plan_name'] ?? ''),
            'id_type' => (string) ($row['id_type'] ?? ''),
            'id_photo_path' => $idPhotoPath,
            'contact_number' => $contactNumber,
            'email' => $email,
            'address' => $address,
            'activated_at' => (string) ($row['activated_at'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'total_cable_meters' => (float) ($row['total_cable_meters'] ?? 0),
            'free_cable_meters' => (float) ($row['free_cable_meters'] ?? 0),
            'extra_meter_rate' => (float) ($row['extra_meter_rate'] ?? 0),
            'cable_fee' => (float) ($row['cable_fee'] ?? 0),
            'internet_fee' => (float) ($row['internet_fee'] ?? 0),
            'modem_cost' => (float) ($row['modem_cost'] ?? 0),
            'misc_fee' => (float) ($row['misc_fee'] ?? 0),
            'due_day_override' => (int) ($row['due_day_override'] ?? 0),
            'monthly_fee' => (float) ($row['cable_fee'] ?? 0) + (float) ($row['internet_fee'] ?? 0),
        ];

        $paymentRows = $this->subscribers->listPostedPaymentsBySubscriber($subscriberId, 80);
        $payments = [];
        $totalPaid = 0.0;

        foreach ($paymentRows as $paymentRow) {
            $amount = (float) ($paymentRow['amount_paid'] ?? 0);
            $totalPaid += $amount;

            $payments[] = [
                'id' => (int) ($paymentRow['id'] ?? 0),
                'bill_id' => (int) ($paymentRow['bill_id'] ?? 0),
                'billing_month' => (string) ($paymentRow['billing_month'] ?? ''),
                'amount_paid' => $amount,
                'paid_at' => (string) ($paymentRow['paid_at'] ?? ''),
                'or_number' => (string) ($paymentRow['or_number'] ?? ''),
                'status' => (string) ($paymentRow['status'] ?? 'posted'),
                'notes' => (string) ($paymentRow['notes'] ?? ''),
            ];
        }

        $openBillRows = $this->subscribers->listOpenBillsBySubscriber($subscriberId, 80);
        $unpaidBills = [];
        $totalUnpaid = 0.0;

        foreach ($openBillRows as $openBillRow) {
            $balanceDue = (float) ($openBillRow['balance_due'] ?? 0);
            $totalUnpaid += $balanceDue;

            $unpaidBills[] = [
                'id' => (int) ($openBillRow['id'] ?? 0),
                'billing_month' => (string) ($openBillRow['billing_month'] ?? ''),
                'due_date' => (string) ($openBillRow['due_date'] ?? ''),
                'status' => (string) ($openBillRow['status'] ?? 'unpaid'),
                'total_amount' => (float) ($openBillRow['total_amount'] ?? 0),
                'penalty_amount' => (float) ($openBillRow['penalty_amount'] ?? 0),
                'total_paid' => (float) ($openBillRow['total_paid'] ?? 0),
                'balance_due' => $balanceDue,
            ];
        }

        return [
            'subscriber' => $subscriber,
            'payments' => $payments,
            'payment_summary' => [
                'count' => count($payments),
                'total_paid' => $totalPaid,
            ],
            'unpaid_bills' => $unpaidBills,
            'unpaid_summary' => [
                'count' => count($unpaidBills),
                'total_unpaid' => $totalUnpaid,
            ],
        ];
    }

    public function update(int $subscriberId, array $payload, int $actorUserId): void
    {
        $freeMeters = isset($payload['free_cable_meters']) && $payload['free_cable_meters'] !== ''
            ? (float) $payload['free_cable_meters']
            : (float) config('billing.default_free_cable_meters', 50);

        $totalMeters = (float) ($payload['total_cable_meters'] ?? 0);
        $extraMeterRate = isset($payload['extra_meter_rate']) && $payload['extra_meter_rate'] !== ''
            ? (float) $payload['extra_meter_rate']
            : (float) config('billing.default_extra_meter_rate', 15);
        $extraMeters = max(0, $totalMeters - $freeMeters);
        $extraMeterCharge = $extraMeters * $extraMeterRate;
        $planAmount = $this->resolvePlanAmount(
            (string) ($payload['plan_name'] ?? ''),
            (float) ($payload['internet_fee'] ?? config('billing.default_internet_fee', 250))
        );

        $dueDayRaw = $payload['due_day_override'] ?? '';
        $dueDayOverride = $dueDayRaw !== '' ? (int) $dueDayRaw : null;

        $subscriberData = [
            'account_number' => (string) ($payload['account_number'] ?? ''),
            'first_name' => (string) ($payload['first_name'] ?? ''),
            'last_name' => (string) ($payload['last_name'] ?? ''),
            'middle_name' => (string) ($payload['middle_name'] ?? ''),
            'status' => (string) ($payload['status'] ?? 'active'),
            'plan_name' => (string) ($payload['plan_name'] ?? ''),
            'id_type' => (string) ($payload['id_type'] ?? 'other'),
            'id_photo_path' => array_key_exists('id_photo_path', $payload) && $payload['id_photo_path'] !== null
                ? $this->encryptNullableValue((string) $payload['id_photo_path'])
                : null,
            'contact_number_enc' => $this->encryptNullableValue((string) ($payload['contact_number'] ?? '')),
            'email_enc' => $this->encryptNullableValue((string) ($payload['email'] ?? '')),
            'address_enc' => $this->encryptNullableValue((string) ($payload['address'] ?? '')),
        ];

        $subscriptionData = [
            'cable_fee' => $extraMeterCharge,
            'internet_fee' => $planAmount,
            'free_cable_meters' => $freeMeters,
            'total_cable_meters' => $totalMeters,
            'extra_meter_rate' => $extraMeterRate,
            'modem_cost' => (float) ($payload['modem_cost'] ?? 0),
            'misc_fee' => (float) ($payload['misc_fee'] ?? 0),
            'due_day_override' => $dueDayOverride,
        ];

        $db = Database::connection();
        $db->beginTransaction();

        try {
            $this->subscribers->updateSubscriber($subscriberId, $subscriberData);
            $this->subscribers->updateSubscriptionBySubscriberId($subscriberId, $subscriptionData);

            $this->audit->log(
                'subscriber.updated',
                'subscriber',
                $subscriberId,
                ['account_number' => $subscriberData['account_number']],
                $actorUserId
            );

            $db->commit();
        } catch (\Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }

    public function delete(int $subscriberId, int $actorUserId): void
    {
        $this->subscribers->deleteSubscriber($subscriberId);

        $this->audit->log(
            'subscriber.deleted',
            'subscriber',
            $subscriberId,
            ['subscriber_id' => $subscriberId],
            $actorUserId
        );
    }

    public function updateStatus(int $subscriberId, string $status, int $actorUserId): void
    {
        $this->subscribers->updateSubscriberStatus($subscriberId, $status);

        $this->audit->log(
            'subscriber.status.updated',
            'subscriber',
            $subscriberId,
            [
                'subscriber_id' => $subscriberId,
                'status' => $status,
            ],
            $actorUserId
        );
    }

    private function encryptNullableValue(?string $value): ?string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        return $this->crypto->encrypt($trimmed);
    }

    private function decryptNullableValue(?string $value, bool $allowPlainFallback = false): ?string
    {
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        try {
            return $this->crypto->decrypt($trimmed);
        } catch (\Throwable) {
            if ($allowPlainFallback) {
                return $trimmed;
            }

            return null;
        }
    }

    private function resolvePlanAmount(string $planName, float $fallbackAmount): float
    {
        return $this->plans->resolveMonthlyFee($planName, $fallbackAmount);
    }

    private function resolveSubscriberTypeByActivationDate(string $activatedAt): string
    {
        try {
            $activationMonth = (new DateTimeImmutable($activatedAt))->format('Y-m');
            return $activationMonth < date('Y-m') ? 'regular' : 'new_subscriber';
        } catch (\Throwable) {
            return 'new_subscriber';
        }
    }

    private function resolveActivatedAt(string $value): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return date('Y-m-d H:i:s');
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $trimmed);
        if (!$date instanceof \DateTimeImmutable || $date->format('Y-m-d') !== $trimmed) {
            return date('Y-m-d H:i:s');
        }

        return $date->format('Y-m-d 00:00:00');
    }
}
