<?php

namespace App\Services\Billing;

use App\Models\Institute;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageRecord;
use App\Services\Platform\PlatformSettingService;

/**
 * Resolves a tenant's current plan and compares live usage with its limits.
 *
 * MS4 adds an optional platform-wide ceiling per metric on top of the plan
 * limit. When no ceiling is configured the plan value is used unchanged.
 */
class PlanLimitService
{
    public function __construct(
        private readonly UsageService $usage,
        private readonly PlatformSettingService $settings,
    ) {}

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
     * The plan's feature keys, or null when the tenant is unrestricted
     * (legacy/no subscription, or a plan with no feature list configured).
     *
     * @return array<int, string>|null
     */
    public function featureKeys(Institute $institute): ?array
    {
        $keys = $this->currentPlan($institute)?->featureKeys() ?? [];

        return $keys === [] ? null : $keys;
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
            $limit = $this->effectiveLimit($plan, $metric);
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
        $limit = $this->effectiveLimit($this->currentPlan($institute), $metric);

        if ($limit === null) {
            return true;
        }

        $used = $this->usage->current($institute)[$metric] ?? 0;

        return ($used + $amount) <= $limit;
    }

    public function limitMessage(Institute $institute, string $metric): string
    {
        $plan = $this->currentPlan($institute);
        $limit = $this->effectiveLimit($plan, $metric);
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

    /**
     * Whether an upload of $bytes would stay inside the plan's storage quota.
     * Storage is metered in megabytes but compared in bytes so a tenant that is
     * just under the limit can still upload a small file.
     */
    public function canStore(Institute $institute, int $bytes): bool
    {
        $limit = $this->effectiveLimit($this->currentPlan($institute), UsageRecord::METRIC_STORAGE_MB);

        if ($limit === null) {
            return true;
        }

        return ($this->usage->storageBytes($institute) + max(0, $bytes)) <= ($limit * 1024 * 1024);
    }

    public function storageLimitMessage(Institute $institute): string
    {
        $plan = $this->currentPlan($institute);
        $limit = $this->effectiveLimit($plan, UsageRecord::METRIC_STORAGE_MB);

        if ($limit === null) {
            return 'Storage limit reached.';
        }

        return sprintf(
            'This upload would exceed your %s plan storage limit of %s MB. Upgrade your plan or delete old files.',
            $plan?->name ?? 'current',
            number_format($limit)
        );
    }

    /**
     * Plan limit, tightened by an optional platform-wide ceiling. A null plan
     * limit still means unlimited unless a ceiling is configured.
     */
    private function effectiveLimit(?Plan $plan, string $metric): ?int
    {
        $planLimit = $plan?->limit($metric);
        $cap = $this->settings->limitCap($metric);

        if ($cap === null) {
            return $planLimit;
        }

        return $planLimit === null ? $cap : min($planLimit, $cap);
    }
}
