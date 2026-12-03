<?php

namespace App\Console\Commands;

use App\Services\Ops\DatabaseBackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * A backup that has never been restored is not a backup. This command verifies
 * the newest archive can be decompressed and contains a valid schema, then
 * records the result so the platform console/health report can surface it.
 */
class OpsRestoreDrill extends Command
{
    protected $signature = 'ops:restore-drill {--path= : Verify a specific backup path instead of the latest}';

    protected $description = 'Verify the latest database backup (restore drill)';

    public function handle(DatabaseBackupService $backups): int
    {
        try {
            $path = (string) $this->option('path');
            $result = $path !== '' ? $backups->verify($path) : $backups->verifyLatest();

            Cache::put('ops:backup:last_drill', [
                'status' => 'passed',
                'path' => $result['path'],
                'bytes' => $result['bytes'],
                'verified_at' => $result['verified_at'],
            ], now()->addDays(30));

            $this->info(sprintf(
                'Restore drill passed for %s (%d bytes).',
                $result['path'],
                $result['bytes']
            ));

            return self::SUCCESS;
        } catch (Throwable $e) {
            Cache::put('ops:backup:last_drill', [
                'status' => 'failed',
                'error' => $e->getMessage(),
                'verified_at' => now()->toIso8601String(),
            ], now()->addDays(30));

            $this->error('Restore drill failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
