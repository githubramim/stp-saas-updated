<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PlatformSupportDeskTest extends TestCase
{
    use RefreshDatabase;

    public function test_internal_notes_are_hidden_from_the_tenant_but_visible_to_operators(): void
    {
        [$institute, $tenantUser] = $this->makeTenant('NOTE');
        $operator = $this->makeOperator('owner');
        $ticket = $this->makeTicket($institute, $tenantUser);

        $this->actingAs($operator)
            ->post(route('platform.support.internal-note', $ticket), [
                'body' => 'Secret operator context',
            ])
            ->assertRedirect(route('platform.support.show', $ticket));

        $this->assertDatabaseHas('support_ticket_replies', [
            'ticket_id' => $ticket->id,
            'is_internal' => true,
            'is_staff' => true,
        ]);

        $this->actingAs($tenantUser)
            ->get(route('support.show', $ticket))
            ->assertOk()
            ->assertDontSee('Secret operator context');

        $this->actingAs($operator)
            ->get(route('platform.support.show', $ticket))
            ->assertOk()
            ->assertSee('Secret operator context');
    }

    public function test_operator_inbox_flags_first_response_overdue_and_assigns_the_ticket(): void
    {
        [$institute, $tenantUser] = $this->makeTenant('SLA');
        $operator = $this->makeOperator('owner');
        $ticket = $this->makeTicket($institute, $tenantUser, [
            'created_at' => now()->subHours(12),
        ]);

        $this->actingAs($operator)
            ->get(route('platform.support.index', ['sla' => 'overdue']))
            ->assertOk()
            ->assertSee($ticket->subject);

        $this->actingAs($operator)
            ->post(route('platform.support.assign', $ticket), ['assigned_to' => $operator->id])
            ->assertRedirect(route('platform.support.show', $ticket));

        $this->assertSame($operator->id, $ticket->refresh()->assigned_to);

        $this->actingAs($operator)
            ->post(route('platform.support.priority', $ticket), [
                'priority' => SupportTicket::PRIORITY_URGENT,
            ])
            ->assertRedirect(route('platform.support.show', $ticket));

        $this->assertSame(SupportTicket::PRIORITY_URGENT, $ticket->refresh()->priority);

        $this->actingAs($operator)
            ->post(route('platform.support.reply', $ticket), ['body' => 'We are investigating.'])
            ->assertRedirect(route('platform.support.show', $ticket));

        $ticket->refresh();

        $this->assertNotNull($ticket->first_responded_at);
        $this->assertSame(SupportTicket::STATUS_PENDING, $ticket->status);
        $this->assertSame($operator->id, $ticket->assigned_to);
    }

    public function test_tenant_support_inbox_does_not_count_internal_notes_as_replies(): void
    {
        [$institute, $tenantUser] = $this->makeTenant('COUNT');
        $operator = $this->makeOperator('owner');
        $ticket = $this->makeTicket($institute, $tenantUser);

        $this->actingAs($operator)
            ->post(route('platform.support.internal-note', $ticket), ['body' => 'Private note'])
            ->assertRedirect();

        $this->actingAs($tenantUser)
            ->get(route('support.index'))
            ->assertOk()
            ->assertViewHas('tickets', function ($tickets) {
                return (int) $tickets->first()->replies_count === 0;
            });
    }

    public function test_tenant_admin_cannot_open_the_platform_support_or_communication_console(): void
    {
        [, $tenantUser] = $this->makeTenant('DENY');

        $this->actingAs($tenantUser)->get(route('platform.support.index'))->assertForbidden();
        $this->actingAs($tenantUser)->get(route('platform.announcements.index'))->assertForbidden();
    }

    public function test_platform_dashboard_adapts_to_support_and_billing_roles(): void
    {
        [$institute, $tenantUser] = $this->makeTenant('DASH');
        $this->makeTicket($institute, $tenantUser);

        $support = $this->makeOperator('support');

        $this->actingAs($support)
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee('Support SLA')
            ->assertSee('Open support tickets')
            ->assertDontSee('Annual recurring revenue');

        $billing = $this->makeOperator('billing');

        $this->actingAs($billing)
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee('Annual recurring revenue')
            ->assertDontSee('Support SLA');

        $developer = $this->makeOperator('developer');

        $this->actingAs($developer)
            ->get(route('platform.dashboard'))
            ->assertOk()
            ->assertSee('Recent platform activity')
            ->assertDontSee('Annual recurring revenue')
            ->assertDontSee('Support SLA');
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
    private function makeTicket(Institute $institute, User $user, array $overrides = []): SupportTicket
    {
        $createdAt = $overrides['created_at'] ?? null;
        unset($overrides['created_at']);

        $ticket = SupportTicket::withoutGlobalScope('institute')->create(array_merge([
            'institute_id' => $institute->id,
            'user_id' => $user->id,
            'subject' => 'Unable to export the attendance report',
            'message' => 'The export button returns a 500 error for last month.',
            'category' => SupportTicket::CATEGORY_TECHNICAL,
            'priority' => SupportTicket::PRIORITY_HIGH,
            'status' => SupportTicket::STATUS_OPEN,
        ], $overrides));

        if ($createdAt !== null) {
            $ticket->forceFill(['created_at' => $createdAt])->save();
            $ticket->refresh();
        }

        return $ticket;
    }
}
