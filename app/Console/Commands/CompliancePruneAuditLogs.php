<?php

namespace App\Console\Commands;

use App\Services\Platform\PlatformAuditService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Enforces the audit-log retention policy.
 *
 * Tenant audit tables and the platform console trail are pruned independently:
 * the platform trail uses its own window because it is the stronger control and
 * commonly needs a longer (or unlimited) retention period. Pass --days=0 to
 * keep everything.
 */
class CompliancePruneAuditLogs extends Command
{
    protected $signature = 'compliance:prune-audit-logs
        {--days= : Override both retention windows}
        {--dry-run : Report what would be deleted without deleting it}';

    protected $description = 'Delete audit-log rows older than the retention policy';

    public function handle(PlatformAuditService $audit): int
    {
        $override = $this->option('days') !== null ? (int) $this->option('days') : null;

        $tenantDays = $override ?? (int) config('compliance.audit_retention_days', 730);
        $platformDays = $override ?? (int) config('compliance.platform_audit_retention_days', 0);

        $tenantTotal = $this->pruneTables(
            (array) config('compliance.audit_tables', []),
            $tenantDays,
            'tenant',
        );

        $platformTotal = $this->pruneTables(
            (array) config('compliance.platform_audit_tables', ['platform_audit_logs']),
            $platformDays,
            'platform',
        );

        $total = $tenantTotal + $platformTotal;

        // Successful destructive runs are themselves audited so there is a
        // record of when retention enforcement happened and how many rows went.
        if (! $this->option('dry-run') && $total > 0) {
            try {
                $audit->record(
                    'platform.audit.pruned',
                    null,
                    'Audit retention removed '.$total.' row(s).',
                    oldValues: [
                        'tenant_rows' => $tenantTotal,
                        'platform_rows' => $platformTotal,
                        'tenant_days' => $tenantDays,
                        'platform_days' => $platformDays,
                    ],
                );
            } catch (Throwable $exception) {
                // Pruning already happened; do not turn a reporting failure
                // into a command failure.
                report($exception);
            }
        }

        $this->info(sprintf(
            '%s %d audit row(s) older than the configured retention windows.',
            $this->option('dry-run') ? 'Matched' : 'Deleted',
            $total
        ));

        return self::SUCCESS;
    }

    /**
     * @param  array<int, string>  $tables
     */
    private function pruneTables(array $tables, int $days, string $scope): int
    {
        if ($days <= 0) {
            $this->line(sprintf('%s audit retention is unlimited; nothing to prune.', ucfirst($scope)));

            return 0;
        }

        $cutoff = now()->subDays($days);
        $total = 0;

        foreach ($tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'created_at')) {
                continue;
            }

            $query = DB::table($table)->where('created_at', '<', $cutoff);
            $count = (int) $query->count();

            if ($count === 0) {
                continue;
            }

            if (! $this->option('dry-run')) {
                DB::table($table)->where('created_at', '<', $cutoff)->delete();
            }

            $total += $count;
            $this->line(sprintf(
                '%s %s (%s) %s: %d row(s).',
                $this->option('dry-run') ? 'Would prune' : 'Pruned',
                $scope,
                $table,
                $cutoff->toDateString(),
                $count
            ));
        }

        return $total;
    }
}
