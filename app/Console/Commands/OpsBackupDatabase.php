<?php

namespace App\Console\Commands;

use App\Services\Ops\DatabaseBackupService;
use Illuminate\Console\Command;
use Throwable;

class OpsBackupDatabase extends Command
{
    protected $signature = 'ops:backup {--verify : Verify the archive immediately after writing it}';

    protected $description = 'Create a gzipped database backup and prune old archives';

    public function handle(DatabaseBackupService $backups): int
    {
        if (! config('ops.backup.enabled', true)) {
            $this->warn('Backups are disabled (OPS_BACKUP_ENABLED=false).');

            return self::SUCCESS;
        }

        try {
            $result = $backups->create();

            $this->info(sprintf(
                'Backup written to %s (%d bytes, driver: %s).',
                $result['path'],
                $result['bytes'],
                $result['driver']
            ));

            if ($this->option('verify')) {
                $verified = $backups->verify($result['path']);
                $this->info(sprintf('Archive verified (%d bytes decompressed).', $verified['bytes']));
            }

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
