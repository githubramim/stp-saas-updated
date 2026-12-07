<?php

namespace App\Services\Platform;

use App\Models\PlatformAuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * MS5: read-only security posture for the audit viewer.
 *
 * Everything here is derived from existing tables; the service never mutates
 * audit data. Counts are intentionally cheap and bounded so the page remains
 * fast on a large trail.
 */
class PlatformSecurityService
{
    public const FAILED_AUTH_ACTIONS = [
        'platform.auth.login_failed',
        'platform.auth.two_factor_failed',
        'platform.auth.two_factor_expired',
    ];

    public function __construct(private readonly PlatformSettingService $settings) {}

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $timezone = (string) config('app.display_timezone', 'Asia/Dhaka');
        $todayStart = Carbon::now($timezone)->startOfDay()->utc();
        $failedSince = now()->subDays(7);

        $operators = User::withoutGlobalScope('institute')
            ->where('is_super_admin', true);

        $totalOperators = (clone $operators)->count();
        $suspendedOperators = (clone $operators)
            ->where('platform_status', 'suspended')
            ->count();

        $lastPrunedAt = PlatformAuditLog::query()
            ->where('action', 'platform.audit.pruned')
            ->latest('id')
            ->value('created_at');

        $lastPrunedAt = $lastPrunedAt ? Carbon::parse($lastPrunedAt) : null;

        return [
            'events_today' => PlatformAuditLog::query()
                ->where('created_at', '>=', $todayStart)
                ->count(),
            'failed_auth_7d' => PlatformAuditLog::query()
                ->where('created_at', '>=', $failedSince)
                ->whereIn('action', self::FAILED_AUTH_ACTIONS)
                ->count(),
            'total_operators' => $totalOperators,
            'active_operators' => max(0, $totalOperators - $suspendedOperators),
            'suspended_operators' => $suspendedOperators,
            'two_factor_enabled' => (bool) config('security.two_factor.enabled', true),
            'two_factor_roles' => array_values((array) config('security.two_factor.roles', ['admin'])),
            'tenant_retention_days' => $this->retentionDays('compliance.audit_retention_days', 730),
            'platform_retention_days' => $this->retentionDays('compliance.platform_audit_retention_days', 0),
            'last_pruned_at' => $lastPrunedAt,
            'audit_rows' => PlatformAuditLog::query()->count(),
            'database_driver' => DB::connection()->getDriverName(),
        ];
    }

    private function retentionDays(string $key, int $fallback): int
    {
        $value = $this->settings->get($key, config($key, $fallback));

        return max(0, (int) $value);
    }
}
