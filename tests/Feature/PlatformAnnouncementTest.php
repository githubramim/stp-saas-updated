<?php

namespace Tests\Feature;

use App\Mail\Platform\PlatformAnnouncementMail;
use App\Models\Branch;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformAnnouncementDelivery;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformAnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishing_announcement_snapshots_active_tenants_and_tracks_reads(): void
    {
        Mail::fake();

        [$institute, $tenantUser] = $this->makeTenant('ANN');
        $plan = $this->makePlan();
        $this->makeSubscription($institute, $plan, Subscription::STATUS_ACTIVE);
        $operator = $this->makeOperator('owner');

        $this->actingAs($operator)->post(route('platform.announcements.store'), [
            'title' => 'Scheduled maintenance this weekend',
            'body' => 'The platform will be unavailable on Saturday between 2am and 4am.',
            'severity' => PlatformAnnouncement::SEVERITY_WARNING,
            'audience' => PlatformAnnouncement::AUDIENCE_ACTIVE,
            'action' => 'draft',
        ])->assertRedirect(route('platform.announcements.index'));

        $announcement = PlatformAnnouncement::firstOrFail();

        $this->assertSame(PlatformAnnouncement::STATUS_DRAFT, $announcement->status);
        $this->assertSame(0, $announcement->deliveries()->count());

        $this->actingAs($tenantUser)
            ->get(route('support.index'))
            ->assertOk()
            ->assertDontSee('Scheduled maintenance this weekend');

        $this->actingAs($operator)
            ->post(route('platform.announcements.publish', $announcement))
            ->assertRedirect(route('platform.announcements.index'));

        $announcement->refresh();

        $this->assertSame(PlatformAnnouncement::STATUS_PUBLISHED, $announcement->status);
        $this->assertSame(1, $announcement->recipients_count);
        $this->assertDatabaseHas('platform_announcement_deliveries', [
            'announcement_id' => $announcement->id,
            'institute_id' => $institute->id,
            'read_at' => null,
        ]);

        Mail::assertSent(PlatformAnnouncementMail::class, function (PlatformAnnouncementMail $mail) use ($institute) {
            return $mail->institute->is($institute);
        });

        $this->actingAs($tenantUser)
            ->get(route('support.index'))
            ->assertOk()
            ->assertSee('Scheduled maintenance this weekend')
            ->assertViewHas('unreadAnnouncements', 1);

        $this->actingAs($tenantUser)
            ->post(route('support.announcements.read', $announcement))
            ->assertRedirect(route('support.index'));

        $delivery = PlatformAnnouncementDelivery::where('announcement_id', $announcement->id)
            ->where('institute_id', $institute->id)
            ->firstOrFail();

        $this->assertNotNull($delivery->read_at);

        $this->actingAs($tenantUser)
            ->get(route('support.index'))
            ->assertViewHas('unreadAnnouncements', 0);

        $this->actingAs($operator)
            ->post(route('platform.announcements.archive', $announcement))
            ->assertRedirect(route('platform.announcements.index'));

        $this->assertSame(PlatformAnnouncement::STATUS_ARCHIVED, $announcement->refresh()->status);

        $this->actingAs($tenantUser)
            ->get(route('support.index'))
            ->assertOk()
            ->assertDontSee('Scheduled maintenance this weekend');
    }

    public function test_plan_audience_targets_only_that_plan_and_never_the_platform_hq(): void
    {
        Mail::fake();

        $growth = $this->makePlan(['name' => 'Growth', 'code' => 'growth-'.Str::lower(Str::random(6))]);
        $starter = $this->makePlan(['name' => 'Starter', 'code' => 'starter-'.Str::lower(Str::random(6))]);

        [$growthInstitute] = $this->makeTenant('GROW');
        [$starterInstitute] = $this->makeTenant('STAR');

        $this->makeSubscription($growthInstitute, $growth, Subscription::STATUS_ACTIVE);
        $this->makeSubscription($starterInstitute, $starter, Subscription::STATUS_ACTIVE);

        $operator = $this->makeOperator('owner');

        $this->actingAs($operator)->post(route('platform.announcements.store'), [
            'title' => 'New Growth plan limits',
            'body' => 'Growth workspaces now include more students and branches.',
            'severity' => PlatformAnnouncement::SEVERITY_SUCCESS,
            'audience' => PlatformAnnouncement::AUDIENCE_PLAN,
            'plan_id' => $growth->id,
            'action' => 'publish',
        ])->assertRedirect(route('platform.announcements.index'));

        $announcement = PlatformAnnouncement::firstOrFail();

        $this->assertSame(1, $announcement->recipients_count);
        $this->assertDatabaseHas('platform_announcement_deliveries', [
            'announcement_id' => $announcement->id,
            'institute_id' => $growthInstitute->id,
        ]);
        $this->assertDatabaseMissing('platform_announcement_deliveries', [
            'announcement_id' => $announcement->id,
            'institute_id' => $starterInstitute->id,
        ]);

        $hqInstituteIds = Institute::query()
            ->whereHas('users', fn ($query) => $query->where('is_super_admin', true))
            ->pluck('id');

        $this->assertNotEmpty($hqInstituteIds);

        foreach ($hqInstituteIds as $hqId) {
            $this->assertDatabaseMissing('platform_announcement_deliveries', [
                'announcement_id' => $announcement->id,
                'institute_id' => $hqId,
            ]);
        }
    }

    public function test_communication_permission_controls_viewing_and_managing_announcements(): void
    {
        $developer = $this->makeOperator('developer');
        $billing = $this->makeOperator('billing');

        $this->actingAs($developer)
            ->get(route('platform.announcements.index'))
            ->assertOk();

        $this->actingAs($developer)->post(route('platform.announcements.store'), [
            'title' => 'Developer cannot broadcast',
            'body' => 'This request should be rejected by the platform permission middleware.',
            'severity' => PlatformAnnouncement::SEVERITY_INFO,
            'audience' => PlatformAnnouncement::AUDIENCE_ALL,
        ])->assertForbidden();

        $this->actingAs($billing)
            ->get(route('platform.announcements.index'))
            ->assertForbidden();
    }

    public function test_tenant_admin_cannot_publish_or_archive_announcements(): void
    {
        [, $tenantUser] = $this->makeTenant('GUARD');
        $operator = $this->makeOperator('owner');

        $this->actingAs($operator)->post(route('platform.announcements.store'), [
            'title' => 'Draft for permission checks',
            'body' => 'Tenants must never be able to publish or archive platform messages.',
            'severity' => PlatformAnnouncement::SEVERITY_INFO,
            'audience' => PlatformAnnouncement::AUDIENCE_ALL,
        ])->assertRedirect();

        $announcement = PlatformAnnouncement::firstOrFail();

        $this->actingAs($tenantUser)
            ->post(route('platform.announcements.publish', $announcement))
            ->assertForbidden();

        $this->actingAs($tenantUser)
            ->post(route('platform.announcements.archive', $announcement))
            ->assertForbidden();
    }

    private function makeOperator(string $role): User
    {
        $institute = Institute::create([
            'name' => 'Platform HQ',
            'code' => 'HQ-'.Str::upper(Str::random(5)),
            'mobile' => '01700000000',
            'email' => 'hq.'.Str::lower(Str::random(5)).'@example.test',
            'status' => 'active',
        ]);

        return User::forceCreate([
            'name' => 'Platform Operator',
            'email' => 'operator.'.Str::lower(Str::random(6)).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'admin',
            'is_super_admin' => true,
            'platform_role' => $role,
        ]);
    }

    /**
     * @return array{0: Institute, 1: User}
     */
    private function makeTenant(string $code): array
    {
        $suffix = Str::upper(Str::random(5));

        $institute = Institute::create([
            'name' => 'Tenant '.$code.' '.$suffix,
            'code' => $code.'-'.$suffix,
            'mobile' => '01700000000',
            'email' => strtolower($code).'.'.strtolower($suffix).'@example.test',
            'status' => 'active',
        ]);

        $branch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'Main Branch',
            'status' => 'active',
        ]);

        $user = User::forceCreate([
            'name' => 'Owner '.$code,
            'email' => strtolower($code).'.owner.'.strtolower($suffix).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'admin',
        ]);

        return [$institute, $user];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makePlan(array $overrides = []): Plan
    {
        return Plan::create(array_merge([
            'name' => 'Announcement Plan',
            'code' => 'announcement-'.Str::lower(Str::random(8)),
            'description' => 'Announcement test plan',
            'price' => 1500,
            'currency' => 'BDT',
            'billing_interval' => 'month',
            'trial_days' => 14,
            'max_students' => 500,
            'max_branches' => 1,
            'max_users' => 5,
            'max_storage_mb' => 1024,
            'sms_credits' => 100,
            'features' => [],
            'is_active' => true,
        ], $overrides));
    }

    private function makeSubscription(Institute $institute, Plan $plan, string $status): Subscription
    {
        return Subscription::create([
            'institute_id' => $institute->id,
            'plan_id' => $plan->id,
            'status' => $status,
            'current_period_start' => now()->toDateString(),
            'current_period_end' => now()->addMonth()->toDateString(),
        ]);
    }
}
