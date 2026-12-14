<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A platform (SaaS) pricing plan. Plans are global, not tenant-owned.
 */
class Plan extends Model
{
    public const FEATURE_ADMISSIONS = 'admissions';

    public const FEATURE_ATTENDANCE = 'attendance';

    public const FEATURE_FEES = 'fees';

    public const FEATURE_EXAMS = 'exams';

    public const FEATURE_REPORTS = 'reports';

    public const FEATURE_FINANCE = 'finance';

    public const FEATURE_PAYROLL = 'payroll';

    public const FEATURE_CRM = 'crm';

    public const FEATURE_BRANCHES = 'branches';

    public const FEATURE_QUESTION_BANK = 'question_bank';

    public const FEATURE_SMS = 'sms';

    public const FEATURE_SUPPORT = 'support';

    protected $fillable = [
        'name', 'code', 'description', 'price', 'currency', 'billing_interval',
        'trial_days', 'max_students', 'max_branches', 'max_users',
        'max_storage_mb', 'sms_credits', 'features',
        'is_active', 'is_featured', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'trial_days' => 'integer',
            'max_students' => 'integer',
            'max_branches' => 'integer',
            'max_users' => 'integer',
            'max_storage_mb' => 'integer',
            'sms_credits' => 'integer',
            'features' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * The configured limit for a metric, or null when the plan is unlimited.
     */
    public function limit(string $metric): ?int
    {
        $value = match ($metric) {
            'students' => $this->max_students,
            'branches' => $this->max_branches,
            'users' => $this->max_users,
            'storage_mb' => $this->max_storage_mb,
            'sms' => $this->sms_credits,
            default => null,
        };

        return $value === null ? null : (int) $value;
    }

    /**
     * @return array<int, string>
     */
    public function featureKeys(): array
    {
        $features = $this->features;

        return is_array($features) ? array_values(array_filter($features, 'is_string')) : [];
    }

    /**
     * Plans with no configured feature list are unrestricted for backwards
     * compatibility with plan rows created before feature flags existed.
     */
    public function hasFeature(string $feature): bool
    {
        $features = $this->featureKeys();

        if ($features === []) {
            return true;
        }

        return in_array($feature, $features, true);
    }

    /**
     * @return array<int, string>
     */
    public function featureLabels(): array
    {
        $labels = config('billing.features', []);

        return array_map(
            fn (string $key) => $labels[$key] ?? ucfirst(str_replace('_', ' ', $key)),
            $this->featureKeys()
        );
    }

    /**
     * Price for a billing interval.
     *
     * `plans.price` is stored in the plan's own `billing_interval`, so a
     * yearly-priced plan is not multiplied again when billed yearly. A
     * monthly-priced plan billed yearly gets the configured annual discount
     * (10x monthly by default); a yearly-priced plan billed monthly is
     * pro-rated across twelve months.
     */
    public function priceForInterval(string $interval = 'month'): float
    {
        $interval = $interval === 'year' ? 'year' : 'month';
        $configured = $this->billing_interval === 'year' ? 'year' : 'month';
        $price = (float) $this->price;

        if ($interval === $configured) {
            return round($price, 2);
        }

        if ($interval === 'year') {
            return round($price * (int) config('billing.annual_multiplier', 10), 2);
        }

        return round($price / 12, 2);
    }
}
