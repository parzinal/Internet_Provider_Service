<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PlanRepository;
use RuntimeException;

final class PlanService
{
    private const FALLBACK_PLANS = [
        [
            'id' => 0,
            'name' => '100Mbps Package',
            'monthly_fee' => 2500.0,
            'description' => 'Internet + Cable TV 100Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.',
            'is_active' => 1,
            'display_order' => 1,
        ],
        [
            'id' => 0,
            'name' => '50Mbps Package',
            'monthly_fee' => 1500.0,
            'description' => 'Internet + Cable TV 50Mbps. Install free or 1500 regular. ONU/Modem 2500. Free accessories. 50m free fiber, 10/m excess.',
            'is_active' => 1,
            'display_order' => 2,
        ],
        [
            'id' => 0,
            'name' => 'Cable TV Only',
            'monthly_fee' => 250.0,
            'description' => 'Cable TV only. Install free or 550 regular. Fiber-to-RF converter 100. Free accessories. 50m free fiber, 10/m excess.',
            'is_active' => 1,
            'display_order' => 3,
        ],
    ];

    private PlanRepository $plans;
    private AuditService $audit;

    public function __construct()
    {
        $this->plans = new PlanRepository();
        $this->audit = new AuditService();
    }

    public function listAll(): array
    {
        try {
            $rows = $this->plans->all();
            return $rows !== [] ? $rows : self::FALLBACK_PLANS;
        } catch (\Throwable) {
            return self::FALLBACK_PLANS;
        }
    }

    public function listActive(): array
    {
        try {
            $rows = $this->plans->active();
            return $rows !== [] ? $rows : self::FALLBACK_PLANS;
        } catch (\Throwable) {
            return self::FALLBACK_PLANS;
        }
    }

    public function create(array $payload, int $actorUserId): int
    {
        if ($this->plans->existsByName((string) $payload['name'])) {
            throw new RuntimeException('Plan name already exists.');
        }

        $planId = $this->plans->create($payload);

        $this->audit->log(
            'plan.created',
            'plan',
            $planId,
            [
                'name' => $payload['name'],
                'monthly_fee' => $payload['monthly_fee'],
                'is_active' => $payload['is_active'],
            ],
            $actorUserId
        );

        return $planId;
    }

    public function update(int $planId, array $payload, int $actorUserId): void
    {
        if ($this->plans->existsByName((string) $payload['name'], $planId)) {
            throw new RuntimeException('Plan name already exists.');
        }

        $this->plans->update($planId, $payload);

        $this->audit->log(
            'plan.updated',
            'plan',
            $planId,
            [
                'name' => $payload['name'],
                'monthly_fee' => $payload['monthly_fee'],
                'is_active' => $payload['is_active'],
            ],
            $actorUserId
        );
    }

    public function resolveMonthlyFee(string $planName, float $fallbackAmount): float
    {
        $normalizedName = trim($planName);
        if ($normalizedName === '') {
            return $fallbackAmount;
        }

        try {
            $fromDatabase = $this->plans->findMonthlyFeeByName($normalizedName);
            if ($fromDatabase !== null) {
                return $fromDatabase;
            }
        } catch (\Throwable) {
            // Fallback logic below intentionally handles missing plans table.
        }

        foreach (self::FALLBACK_PLANS as $plan) {
            if (strcasecmp($normalizedName, (string) $plan['name']) === 0) {
                return (float) $plan['monthly_fee'];
            }
        }

        return $fallbackAmount;
    }

    public function nextDisplayOrder(): int
    {
        try {
            return $this->plans->nextDisplayOrder();
        } catch (\Throwable) {
            return count(self::FALLBACK_PLANS) + 1;
        }
    }
}
