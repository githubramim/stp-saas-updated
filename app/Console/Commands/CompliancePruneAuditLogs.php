<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enforces the audit-log retention policy. Pass --days=0 to keep everything.
 */
class CompliancePruneAuditLogs extends Command
{
    protected $signature = 'compliance:prune-audit-logs
        {--days= : Override the configured retention window}
        {--dry-run : Report what would be deleted without deleting it}';

    protected $description = 'Delete audit-log rows older than the retention policy';

    public function handle(): int
    {
        $days = $this->option('days') !== null
            ? (int) $this->option('days')
            : (int) config('compliance.audit_retention_days', 730);

        if ($days <= 0) {
            $this->info('Audit retention is unlimited; nothing to prune.');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($days);
        $tables = (array) config('compliance.audit_tables', []);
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
            $this->line(sprintf('%s %s: %d row(s).', $this->option('dry-run') ? 'Would prune' : 'Pruned', $table, $count));
        }

        $this->info(sprintf(
            '%s %d audit row(s) older than %s.',
            $this->option('dry-run') ? 'Matched' : 'Deleted',
            $total,
            $cutoff->toDateString()
        ));

        return self::SUCCESS;
    }
}
