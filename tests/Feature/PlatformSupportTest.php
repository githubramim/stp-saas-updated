<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_tenant_can_open_and_reply_to_a_support_ticket(): void
    {
        [$institute, $user] = $this->makeTenant('OPEN');

        $this->actingAs($user)->post(route('support.store'), [
            'subject' => 'Cannot export the attendance report',
            'message' => 'The export button returns a 500 error for last month.',
            'category' => SupportTicket::CATEGORY_TECHNICAL,
            'priority' => SupportTicket::PRIORITY_HIGH,
        ])->assertRedirect();

        $ticket = SupportTicket::withoutGlobalScope('institute')->firstOrFail();

        $this->assertSame($institute->id, $ticket->institute_id);
        $this->assertSame($user->id, $ticket->user_id);
        $this->assertSame(SupportTicket::STATUS_OPEN, $ticket->status);

        $this->actingAs($user)->get(route('support.index'))
            ->assertOk()
            ->assertSee('Cannot export the attendance report');

        $this->actingAs($user)->get(route('support.show', $ticket))
            ->assertOk()
            ->assertSee('The export button returns a 500 error');

        $this->actingAs($user)->post(route('support.reply', $ticket), [
            'body' => 'It also happens for the CSV format.',
        ])->assertRedirect(route('support.show', $ticket));

        $this->assertDatabaseHas('support_ticket_replies', [
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'is_staff' => false,
        ]);
    }

    public function test_tenant_cannot_read_another_tenants_ticket(): void
    {
        [$instituteA, $userA] = $this->makeTenant('AAA');
        [, $userB] = $this->makeTenant('BBB');

        $ticket = SupportTicket::withoutGlobalScope('institute')->create([
            'institute_id' => $instituteA->id,
            'user_id' => $userA->id,
            'subject' => 'Private tenant issue',
            'message' => 'Only tenant A should see this conversation.',
            'category' => SupportTicket::CATEGORY_OTHER,
            'priority' => SupportTicket::PRIORITY_NORMAL,
            'status' => SupportTicket::STATUS_OPEN,
        ]);

        $this->actingAs($userB)->get(route('support.show', $ticket))->assertNotFound();
        $this->actingAs($userB)->post(route('support.reply', $ticket), ['body' => 'Hijack attempt'])
            ->assertNotFound();

        $this->assertSame(0, SupportTicketReply::count());
    }

    public function test_platform_team_can_reply_and_resolve_a_ticket(): void
    {
        $super = $this->makeSuperAdmin();
        [, $user] = $this->makeTenant('TEAM');

        $this->actingAs($user)->post(route('support.store'), [
            'subject' => 'Invoice does not show our new plan',
            'message' => 'We upgraded yesterday but the invoice still shows the old plan.',
            'category' => SupportTicket::CATEGORY_BILLING,
            'priority' => SupportTicket::PRIORITY_NORMAL,
        ]);

        $ticket = SupportTicket::withoutGlobalScope('institute')->firstOrFail();

        $this->actingAs($super)->get(route('platform.support.index'))
            ->assertOk()
            ->assertSee('Invoice does not show our new plan');

        $this->actingAs($super)->get(route('platform.support.show', $ticket))
            ->assertOk()
            ->assertSee('We upgraded yesterday');

        $this->actingAs($super)->post(route('platform.support.reply', $ticket), [
            'body' => 'We have re-issued the invoice with the correct plan.',
        ])->assertRedirect(route('platform.support.show', $ticket));

        $ticket->refresh();

        $this->assertSame(SupportTicket::STATUS_PENDING, $ticket->status);
        $this->assertSame($super->id, $ticket->assigned_to);
        $this->assertTrue($ticket->replies()->where('is_staff', true)->exists());

        $this->actingAs($super)->post(route('platform.support.status', $ticket), [
            'status' => SupportTicket::STATUS_RESOLVED,
        ])->assertRedirect(route('platform.support.show', $ticket));

        $ticket->refresh();

        $this->assertSame(SupportTicket::STATUS_RESOLVED, $ticket->status);
        $this->assertNotNull($ticket->resolved_at);
    }

    public function test_tenant_admin_cannot_open_the_platform_support_inbox(): void
    {
        [, $user] = $this->makeTenant('DENY');

        $this->actingAs($user)->get(route('platform.support.index'))->assertForbidden();
    }

    private function makeSuperAdmin(): User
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
}
