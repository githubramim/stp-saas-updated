<?php

namespace App\Services\Platform;

use App\Models\Institute;
use App\Models\User;
use App\Services\Billing\SubscriptionService;
use App\Services\Compliance\TenantDataService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Tenant lifecycle transitions for the platform console.
 *
 * All writes and their audit rows happen in the same transaction, so a failed
 * transition never leaves an unaudited state change behind. A tenant is only
 * ever erased by purge(), which requires the soft-delete retention window to
 * have elapsed; day-to-day "delete" is a reversible soft delete.
 */
class TenantLifecycleService
{
    public function __construct(
        private readonly PlatformAuditService $audit,
        private readonly SubscriptionService $subscriptions,
        private readonly TenantDataService $tenantData,
    ) {}

    public function suspend(Institute $institute, ?string $reason = null, ?User $actor = null): Institute
    {
        if ($institute->trashed()) {
            throw new RuntimeException('A deleted tenant cannot be suspended.');
        }

        return DB::transaction(function () use ($institute, $reason, $actor) {
            $old = [
                'suspended_at' => $institute->suspended_at?->toIso8601String(),
                'suspended_reason' => $institute->suspended_reason,
                'status' => $institute->status,
            ];

            $institute->forceFill([
                'suspended_at' => now(),
                'suspended_reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
                'status' => 'suspended',
            ])->save();

            $subscription = $this->subscriptions->current($institute);

            if ($subscription && ! $subscription->isSuspended()) {
                $this->subscriptions->suspend($subscription);
            }

            $this->audit->record(
                'tenant.suspended',
                $institute,
                'Tenant suspended by platform operator.',
                $old,
                [
                    'suspended_at' => $institute->suspended_at?->toIso8601String(),
                    'suspended_reason' => $institute->suspended_reason,
                    'status' => $institute->status,
                ],
                actor: $actor,
            );

            return $institute->refresh();
        });
    }

    public function reactivate(Institute $institute, ?User $actor = null): Institute
    {
        if ($institute->trashed()) {
            throw new RuntimeException('Restore the tenant before reactivating it.');
        }

        return DB::transaction(function () use ($institute, $actor) {
            $old = [
                'suspended_at' => $institute->suspended_at?->toIso8601String(),
                'suspended_reason' => $institute->suspended_reason,
                'status' => $institute->status,
            ];

            $institute->forceFill([
                'suspended_at' => null,
                'suspended_reason' => null,
                'status' => 'active',
            ])->save();

            $subscription = $this->subscriptions->current($institute);

            if ($subscription && $subscription->isSuspended()) {
                $this->subscriptions->reactivate($subscription);
            }

            $this->audit->record(
                'tenant.reactivated',
                $institute,
                'Tenant reactivated by platform operator.',
                $old,
                [
                    'suspended_at' => null,
                    'suspended_reason' => null,
                    'status' => $institute->status,
                ],
                actor: $actor,
            );

            return $institute->refresh();
        });
    }

    public function softDelete(Institute $institute, ?User $actor = null, ?int $retentionDays = null): Institute
    {
        if ($institute->trashed()) {
            return $institute;
        }

        $retentionDays = max(0, $retentionDays ?? (int) config('compliance.deletion.retention_days', 30));
        $purgeAfter = now()->addDays($retentionDays);

        return DB::transaction(function () use ($institute, $actor, $purgeAfter, $retentionDays) {
            $old = [
                'status' => $institute->status,
                'deleted_at' => null,
                'purge_after' => null,
            ];

            // Stop billing/dunning while the tenant is in the retention window.
            $subscription = $this->subscriptions->current($institute);

            if ($subscription && ! $subscription->isSuspended()) {
                $this->subscriptions->expire($subscription);
            }

            $institute->forceFill(['purge_after' => $purgeAfter])->save();
            $institute->delete();

            $this->audit->record(
                'tenant.deleted',
                $institute,
                sprintf(
                    'Tenant soft-deleted. Permanent purge allowed after %s (%d-day retention).',
                    $purgeAfter->toIso8601String(),
                    $retentionDays
                ),
                $old,
                [
                    'deleted_at' => $institute->deleted_at?->toIso8601String(),
                    'purge_after' => $purgeAfter->toIso8601String(),
                ],
                actor: $actor,
            );

            return $institute;
        });
    }

    public function restore(Institute $institute, ?User $actor = null): Institute
    {
        if (! $institute->trashed()) {
            return $institute;
        }

        return DB::transaction(function () use ($institute, $actor) {
            $old = [
                'deleted_at' => $institute->deleted_at?->toIso8601String(),
                'purge_after' => $institute->purge_after?->toIso8601String(),
                'status' => $institute->status,
            ];

            $institute->restore();
            $institute->forceFill([
                'purge_after' => null,
                'status' => 'active',
                'suspended_at' => null,
                'suspended_reason' => null,
            ])->save();

            $this->audit->record(
                'tenant.restored',
                $institute,
                'Tenant restored from the retention window.',
                $old,
                [
                    'deleted_at' => null,
                    'purge_after' => null,
                    'status' => 'active',
                ],
                actor: $actor,
            );

            return $institute->refresh();
        });
    }

    /**
     * Irreversibly erase a tenant. Callers must verify the platform permission
     * (owner-only) before invoking this; the retention guard is enforced here.
     *
     * @return array<string, mixed>
     */
    public function purge(Institute $institute, ?User $actor = null): array
    {
        if (! $institute->trashed()) {
            throw new RuntimeException('Only a soft-deleted tenant can be purged.');
        }

        if (! $institute->isPurgeEligible()) {
            throw new RuntimeException('The retention window for this tenant has not elapsed yet.');
        }

        // Record the actor before the institute row disappears; the audit row's
        // institute_id is nullOnDelete so the record survives the purge.
        $this->audit->record(
            'tenant.purged',
            $institute,
            'Tenant permanently erased after the retention window.',
            [
                'name' => $institute->name,
                'code' => $institute->code,
                'email' => $institute->email,
                'deleted_at' => $institute->deleted_at?->toIso8601String(),
                'purge_after' => $institute->purge_after?->toIso8601String(),
            ],
            actor: $actor,
        );

        $summary = $this->tenantData->delete($institute, $actor?->id);

        return $summary;
    }
}
