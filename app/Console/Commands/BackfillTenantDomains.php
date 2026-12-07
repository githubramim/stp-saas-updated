<?php

namespace App\Console\Commands;

use App\Models\Institute;
use App\Services\Tenancy\TenantDomainService;
use Illuminate\Console\Command;

/**
 * Generate a workspace subdomain for tenants created before host-based
 * tenancy was introduced. Safe to re-run: tenants that already have a
 * subdomain are left untouched.
 */
class BackfillTenantDomains extends Command
{
    protected $signature = 'tenants:backfill-domains';

    protected $description = 'Generate missing workspace subdomains for existing tenants';

    public function handle(TenantDomainService $domains): int
    {
        $created = 0;

        Institute::query()
            ->whereNull('subdomain')
            ->orderBy('id')
            ->each(function (Institute $institute) use ($domains, &$created) {
                $institute->forceFill([
                    'subdomain' => $domains->suggestSubdomain(
                        (string) $institute->name,
                        (string) $institute->code,
                        $institute->id
                    ),
                ])->save();

                $created++;
            });

        $this->info("Generated {$created} workspace subdomain(s).");

        return self::SUCCESS;
    }
}
