<?php

namespace App\Services\Billing;

use App\Models\Institute;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageRecord;

/**
 * Resolves a tenant's current plan and compares live usage with its limits.
 */
class PlanLimitService
{
    public function __construct(private readonly UsageService $usage) {}

    public function currentSubscription(Institute $institute): ?Subscription
    {
        return Subscription::withoutGlobalScope('institute')
            ->with('plan')
            ->where('institute_id', $institute->id)
            ->latest('id')
            ->first();
    }

    public function currentPlan(Institute $institute): ?Plan
    {
        return $this->currentSubscription($institute)?->plan;
    }

    /**
     * @return array<string, array{
     *     metric: string, label: string, used: int, limit: ?int,
     *     unlimited: bool, percent: int, remaining: ?int, exceeded: bool
     * }>
     */
    public function summary(Institute $institute): array
    {
        $plan = $this->currentPlan($institute);
        $usage = $this->usage->current($institute);
        $labels = config('billing.metrics', []);
        $summary = [];

        foreach ([
            UsageRecord::METRIC_STUDENTS,
            UsageRecord::METRIC_BRANCHES,
            UsageRecord::METRIC_USERS,
            UsageRecord::METRIC_STORAGE_MB,
            UsageRecord::METRIC_SMS,
        ] as $metric) {
            $limit = $plan?->limit($metric);
            $used = (int) ($usage[$metric] ?? 0);

            $summary[$metric] = [
                'metric' => $metric,
                'label' => $labels[$metric] ?? ucfirst($metric),
                'used' => $used,
                'limit' => $limit,
                'unlimited' => $limit === null,
                'percent' => $limit === null || $limit <= 0
                    ? 0
                    : min(100, (int) round($used / $limit * 100)),
                'remaining' => $limit === null ? null : max(0, $limit - $used),
                'exceeded' => $limit !== null && $used >= $limit,
            ];
        }

        return $summary;
    }

    /**
     * Whether the tenant can add $amount more of a metric. No plan or a null
     * limit means unlimited (legacy tenants are never blocked).
     */
    public function canAdd(Institute $institute, string $metric, int $amount = 1): bool
    {
        $limit = $this->currentPlan($institute)?->limit($metric);

        if ($limit === null) {
            return true;
        }

        $used = $this->usage->current($institute)[$metric] ?? 0;

        return ($used + $amount) <= $limit;
    }

    public function limitMessage(Institute $institute, string $metric): string
    {
        $plan = $this->currentPlan($institute);
        $limit = $plan?->limit($metric);
        $label = config('billing.metrics.'.$metric, ucfirst($metric));

        if ($limit === null) {
            return $label.' limit reached.';
        }

        return sprintf(
            'Your %s plan allows %s %s. Upgrade your plan to add more.',
            $plan?->name ?? 'current',
            number_format($limit),
            strtolower($label)
        );
    }
}
