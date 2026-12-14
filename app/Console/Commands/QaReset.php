<?php

namespace App\Console\Commands;

use App\Models\Institute;
use App\Models\PlatformAnnouncement;
use App\Models\User;
use App\Services\Platform\TenantLifecycleService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Permanently remove every QA-prefixed tenant and operator account.
 *
 * The reset uses the normal soft-delete + retention + audited purge path so it
 * behaves exactly like a real owner-initiated purge: the audit trail survives,
 * and a failure leaves the tenant soft-deleted rather than half-erased.
 */
class QaReset extends Command
{
    protected $signature = 'qa:reset
        {--force : Skip the confirmation prompt}';

    protected $description = 'Permanently remove the QA tenants, operators and announcements';

    public function handle(TenantLifecycleService $lifecycle): int
    {
        $institutes = Institute::withTrashed()
            ->where('code', 'like', 'QA%')
            ->orderBy('code')
            ->get();

        if ($institutes->isEmpty()) {
            $this->info('No QA tenants found.');
        } elseif (! $this->option('force') && ! $this->confirm(
            sprintf('Permanently delete %d QA tenant(s) and all of their data?', $institutes->count())
        )) {
            $this->warn('Aborted.');

            return self::SUCCESS;
        }

        $failed = 0;

        foreach ($institutes as $institute) {
            try {
                if (! $institute->trashed()) {
                    $institute->forceFill(['purge_after' => now()->subMinute()])->save();
                    $institute->delete();
                }

                $fresh = Institute::withTrashed()->find($institute->id);

                if (! $fresh) {
                    continue;
                }

                if ($fresh->purge_after === null) {
                    $fresh->forceFill(['purge_after' => now()->subMinute()])->save();
                }

                $lifecycle->purge($fresh);

                $this->line(sprintf('Purged QA tenant %s (%s).', $fresh->name, $fresh->code));
            } catch (Throwable $exception) {
                report($exception);
                $this->error(sprintf('Failed to purge %s: %s', $institute->code, $exception->getMessage()));
                $failed++;
            }
        }

        PlatformAnnouncement::where('title', 'like', 'QA %')->delete();

        $operators = User::withoutGlobalScope('institute')
            ->where('email', 'like', 'qa.%@stp.test')
            ->delete();

        $this->info(sprintf(
            'QA reset complete: %d tenant(s) purged, %d operator account(s) removed%s.',
            $institutes->count() - $failed,
            $operators,
            $failed > 0 ? sprintf(', %d failure(s)', $failed) : ''
        ));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
