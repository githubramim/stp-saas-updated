<?php

namespace App\Console\Commands;

use Database\Seeders\QaDatasetSeeder;
use Illuminate\Console\Command;

/**
 * Insert (or refresh) the repeatable QA/demo dataset.
 *
 * The seeder itself is idempotent, so this command can be run repeatedly. Use
 * --fresh to erase the previous QA tenants first when a clean slate is needed.
 */
class QaSeed extends Command
{
    protected $signature = 'qa:seed
        {--fresh : Erase the existing QA dataset before seeding}';

    protected $description = 'Seed the QA tenants, users, students and module data used for end-to-end testing';

    public function handle(): int
    {
        if ($this->option('fresh')) {
            $this->call('qa:reset', ['--force' => true]);
        }

        $this->call('db:seed', [
            '--class' => QaDatasetSeeder::class,
            '--force' => true,
        ]);

        $this->info('QA dataset seeded. Log in with any qa.*@stp.test account (password: password123).');

        return self::SUCCESS;
    }
}
