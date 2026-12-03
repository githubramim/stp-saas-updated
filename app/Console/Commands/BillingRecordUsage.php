<?php

namespace App\Console\Commands;

use App\Models\Institute;
use App\Services\Billing\UsageService;
use Illuminate\Console\Command;

class BillingRecordUsage extends Command
{
    protected $signature = 'billing:record-usage';

    protected $description = 'Record a usage snapshot (students, branches, users, storage) for every tenant';

    public function handle(UsageService $usage): int
    {
        $count = 0;

        Institute::query()->chunkById(100, function ($institutes) use ($usage, &$count) {
            foreach ($institutes as $institute) {
                try {
                    $usage->record($institute);
                    $count++;
                } catch (\Throwable $e) {
                    $this->warn('Usage snapshot failed for institute '.$institute->id.': '.$e->getMessage());
                }
            }
        });

        $this->info(sprintf('Recorded usage snapshots for %d tenants.', $count));

        return self::SUCCESS;
    }
}
