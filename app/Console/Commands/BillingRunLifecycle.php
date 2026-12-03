<?php

namespace App\Console\Commands;

use App\Services\Billing\SubscriptionService;
use Illuminate\Console\Command;

class BillingRunLifecycle extends Command
{
    protected $signature = 'billing:run-lifecycle {--no-mail : Do not send dunning emails}';

    protected $description = 'Expire overdue subscriptions, start grace periods and send dunning emails';

    public function handle(SubscriptionService $subscriptions): int
    {
        $stats = $subscriptions->runLifecycle(notify: ! $this->option('no-mail'));

        $this->info(sprintf(
            'Billing lifecycle: %d subscriptions checked, %d moved to past due, %d expired, %d notices sent.',
            $stats['checked'],
            $stats['past_due'],
            $stats['expired'],
            $stats['notices']
        ));

        return self::SUCCESS;
    }
}
