<?php

namespace App\Services\Billing;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\UsageRecord;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;

/**
 * Reads live tenant usage and records periodic snapshots for plan limits.
 */
class UsageService
{
    /**
     * Live usage for every metered metric.
     *
     * @return array<string, int>
     */
    public function current(Institute $institute): array
    {
        return [
            // Plan head-count limits apply to enrolled students, not to open
            // applications that have not been admitted yet.
            UsageRecord::METRIC_STUDENTS => Student::withoutGlobalScope('branch')
                ->withoutGlobalScope('institute')
                ->where('institute_id', $institute->id)
                ->whereIn('status', ['admitted', 'active'])
                ->count(),
            UsageRecord::METRIC_BRANCHES => Branch::withoutGlobalScope('institute')
                ->where('institute_id', $institute->id)
                ->count(),
            UsageRecord::METRIC_USERS => User::withoutGlobalScope('institute')
                ->where('institute_id', $institute->id)
                ->count(),
            UsageRecord::METRIC_STORAGE_MB => $this->storageMegabytes($institute),
            UsageRecord::METRIC_SMS => $this->smsUsedThisMonth($institute),
        ];
    }

    /**
     * Persist append-only snapshots for the snapshot metrics. SMS is excluded
     * because it is recorded as incremental consumption at send time.
     *
     * @return array<string, int>
     */
    public function record(Institute $institute, ?Subscription $subscription = null): array
    {
        $usage = $this->current($institute);
        $subscription ??= $this->currentSubscription($institute);

        foreach ([
            UsageRecord::METRIC_STUDENTS,
            UsageRecord::METRIC_BRANCHES,
            UsageRecord::METRIC_USERS,
            UsageRecord::METRIC_STORAGE_MB,
        ] as $metric) {
            TenantContext::runAs($institute->id, function () use ($institute, $subscription, $metric, $usage) {
                UsageRecord::create([
                    'institute_id' => $institute->id,
                    'subscription_id' => $subscription?->id,
                    'metric' => $metric,
                    'value' => $usage[$metric] ?? 0,
                    'recorded_at' => now(),
                ]);
            });
        }

        return $usage;
    }

    /**
     * Record SMS consumption. Safe to call from background jobs because the
     * tenant is always explicit.
     */
    public function recordSms(int $instituteId, int $messages = 1): void
    {
        if ($instituteId <= 0 || $messages <= 0) {
            return;
        }

        TenantContext::runAs($instituteId, function () use ($instituteId, $messages) {
            UsageRecord::create([
                'institute_id' => $instituteId,
                'subscription_id' => $this->currentSubscription($instituteId)?->id,
                'metric' => UsageRecord::METRIC_SMS,
                'value' => $messages,
                'recorded_at' => now(),
                'metadata' => ['kind' => 'consumption'],
            ]);
        });
    }

    public function smsUsedThisMonth(Institute $institute): int
    {
        return (int) UsageRecord::withoutGlobalScope('institute')
            ->where('institute_id', $institute->id)
            ->where('metric', UsageRecord::METRIC_SMS)
            ->where('recorded_at', '>=', now()->startOfMonth())
            ->sum('value');
    }

    /**
     * Most recent snapshot for one metric, used by the platform console.
     */
    public function latestRecord(Institute $institute, string $metric): ?UsageRecord
    {
        return UsageRecord::withoutGlobalScope('institute')
            ->where('institute_id', $institute->id)
            ->where('metric', $metric)
            ->latest('recorded_at')
            ->first();
    }

    public function currentSubscription(Institute|int $institute): ?Subscription
    {
        $instituteId = $institute instanceof Institute ? $institute->id : $institute;

        return Subscription::withoutGlobalScope('institute')
            ->where('institute_id', $instituteId)
            ->latest('id')
            ->first();
    }

    /**
     * Tenant files live on the public disk (photos, attachments, notices) and
     * the local disk (online-assessment answers and reference files). Both are
     * metered so a tenant cannot dodge the quota by uploading answer files.
     */
    public function storageBytes(Institute $institute): int
    {
        $prefix = 'institutes/'.$institute->id;
        $bytes = 0;

        foreach (['public', 'local'] as $name) {
            try {
                $disk = Storage::disk($name);

                foreach ($disk->allFiles($prefix) as $file) {
                    $bytes += $disk->size($file);
                }
            } catch (\Throwable) {
                // A misconfigured disk must not take down the whole app; the
                // other disks still count towards the quota.
            }
        }

        return $bytes;
    }

    private function storageMegabytes(Institute $institute): int
    {
        return (int) ceil($this->storageBytes($institute) / 1024 / 1024);
    }
}
