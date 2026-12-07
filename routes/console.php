<?php

use App\Services\FeeReminderService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('fees:send-due-reminders {--days=0 : Include installments due within this many days}', function (FeeReminderService $service) {
    $result = $service->sendDueReminders((int) $this->option('days'));

    $this->info(sprintf(
        'Due reminders: %d checked, %d SMS sent, %d failed, %d skipped.',
        $result['total'],
        $result['sent'],
        $result['failed'],
        $result['skipped']
    ));
})->purpose('Send automated SMS fee-due reminders and publish portal dues');

Schedule::command('fees:send-due-reminders')
    ->dailyAt('08:00')
    ->withoutOverlapping();

// Commercial SaaS lifecycle: expire overdue tenants, run dunning and capture
// usage snapshots for plan limits. Both are safe to re-run.
Schedule::command('billing:run-lifecycle')
    ->dailyAt('06:00')
    ->withoutOverlapping();

Schedule::command('billing:record-usage')
    ->dailyAt('06:30')
    ->withoutOverlapping();

// Reliability: prove the scheduler is alive, take a nightly backup and verify
// the newest archive weekly so a corrupt backup is caught before an incident.
Schedule::command('ops:heartbeat')->everyMinute();

Schedule::command('ops:backup --verify')
    ->dailyAt('02:30')
    ->withoutOverlapping();

Schedule::command('ops:restore-drill')
    ->weeklyOn(1, '03:30')
    ->withoutOverlapping();

// Data-protection retention. Safe to re-run and supports --dry-run manually.
Schedule::command('compliance:prune-audit-logs')
    ->dailyAt('04:30')
    ->withoutOverlapping();

// Tenant deletion retention: permanently erase tenants whose soft-delete
// window has elapsed. Performs an audited, irreversible purge.
Schedule::command('tenants:purge')
    ->dailyAt('05:00')
    ->withoutOverlapping();
