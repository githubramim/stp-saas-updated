<?php

namespace App\Console\Commands;

use App\Models\Institute;
use App\Services\Platform\TenantLifecycleService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Enforces the tenant deletion retention window.
 *
 * Deleting a tenant from the platform console only soft-deletes it. This
 * command is the only automated path to a permanent purge and refuses to touch
 * a tenant until its configured retention window has elapsed. The purge is
 * audited by TenantLifecycleService before the data is erased.
 */
class TenantsPurge extends Command
{
    protected $signature = 'tenants:purge
        {--dry-run : Report tenants eligible for permanent deletion without deleting them}';

    protected $description = 'Permanently erase soft-deleted tenants whose retention window has elapsed';

    public function handle(TenantLifecycleService $lifecycle): int
    {
        $eligible = Institute::onlyTrashed()
            ->whereNotNull('purge_after')
            ->where('purge_after', '<=', now())
            ->orderBy('purge_after')
            ->get();

        if ($eligible->isEmpty()) {
            $this->info('No tenants are eligible for permanent deletion.');

            return self::SUCCESS;
        }

        $purged = 0;
        $failed = 0;

        foreach ($eligible as $institute) {
            if ($this->option('dry-run')) {
                $this->line(sprintf(
                    'Would purge %s (%s), eligible since %s.',
                    $institute->name,
                    $institute->code,
                    $institute->purge_after?->toDateString() ?? 'n/a'
                ));

                $purged++;

                continue;
            }

            try {
                $lifecycle->purge($institute);

                $this->line(sprintf('Purged %s (%s).', $institute->name, $institute->code));
                $purged++;
            } catch (Throwable $exception) {
                // A single failure must not stop the rest of the batch.
                report($exception);
                $this->error(sprintf('Failed to purge %s (%s): %s', $institute->name, $institute->code, $exception->getMessage()));
                $failed++;
            }
        }

        $this->info(sprintf(
            '%s %d tenant(s)%s.',
            $this->option('dry-run') ? 'Matched' : 'Permanently deleted',
            $purged,
            $failed > 0 ? sprintf(', %d failed', $failed) : ''
        ));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
