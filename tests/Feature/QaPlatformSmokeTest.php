<?php

namespace Tests\Feature;

use App\Models\Institute;
use App\Models\PlatformAuditLog;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\QaDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * End-to-end smoke crawl over the platform console using the repeatable QA
 * dataset. Proves every platform module page renders for the owner role, which
 * mirrors the manual Q2 walk-through.
 */
class QaPlatformSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_owner_can_open_every_console_page(): void
    {
        $this->seed(QaDatasetSeeder::class);

        $owner = User::withoutGlobalScope('institute')
            ->where('email', 'qa.owner@stp.test')
            ->firstOrFail();

        $tenant = Institute::where('code', 'QAGROW')->firstOrFail();
        $ticket = SupportTicket::withoutGlobalScope('institute')->firstOrFail();

        $audit = PlatformAuditLog::create([
            'actor_id' => $owner->id,
            'actor_name' => $owner->name,
            'actor_email' => $owner->email,
            'actor_role' => $owner->platform_role,
            'institute_id' => $tenant->id,
            'target_type' => 'institute',
            'target_id' => (string) $tenant->id,
            'action' => 'tenant.viewed',
            'description' => 'QA platform smoke audit event.',
        ]);

        $pages = [
            '/platform',
            '/platform/tenants',
            '/platform/tenants/'.$tenant->id,
            '/platform/tenants/'.$tenant->id.'/export',
            '/platform/demo-requests',
            '/platform/plans',
            '/platform/invoices',
            '/platform/support',
            '/platform/support/'.$ticket->id,
            '/platform/announcements',
            '/platform/users',
            '/platform/audit',
            '/platform/audit/'.$audit->id,
            '/platform/settings',
            '/platform/health',
        ];

        foreach ($pages as $url) {
            $response = $this->actingAs($owner)->get($url);

            $this->assertLessThan(
                400,
                $response->getStatusCode(),
                $url.' returned HTTP '.$response->getStatusCode()
            );
        }
    }
}
