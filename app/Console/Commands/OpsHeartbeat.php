<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * Writes a timestamp every minute. The readiness probe reads it to prove the
 * scheduler is actually running (a common silent production failure).
 */
class OpsHeartbeat extends Command
{
    protected $signature = 'ops:heartbeat';

    protected $description = 'Record a scheduler heartbeat for the health probe';

    public function handle(): int
    {
        Cache::put(
            config('ops.health.heartbeat_key', 'ops:scheduler:heartbeat'),
            now()->toIso8601String(),
            now()->addDay()
        );

        $this->info('Scheduler heartbeat recorded at '.now()->toDateTimeString().'.');

        return self::SUCCESS;
    }
}
