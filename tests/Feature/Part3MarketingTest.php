<?php

namespace Tests\Feature;

use App\Mail\DemoRequestMail;
use App\Models\DemoRequest;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class Part3MarketingTest extends TestCase
{
    use RefreshDatabase;

    public function test_pricing_page_lists_the_plans(): void
    {
        $this->seed(PlanSeeder::class);

        $this->get('/pricing')
            ->assertOk()
            ->assertSee('Starter')
            ->assertSee('Growth')
            ->assertSee('Enterprise')
            ->assertSee('14-day free trial');
    }

    public function test_help_legal_and_demo_pages_render(): void
    {
        $this->get('/help')->assertOk()->assertSee('Help centre');
        $this->get('/legal/terms')->assertOk()->assertSee('Terms of Service');
        $this->get('/legal/privacy')->assertOk()->assertSee('Privacy Policy');
        $this->get('/demo')->assertOk()->assertSee('Request your demo');
    }

    public function test_a_demo_request_is_stored_and_emailed(): void
    {
        Mail::fake();

        $this->post('/demo', [
            'name' => 'Ayesha Khan',
            'institute_name' => 'Dhaka Technical Institute',
            'email' => 'ayesha@example.test',
            'phone' => '01712345678',
            'role' => 'Principal',
            'message' => 'We have 400 students and need fees plus payroll.',
        ])->assertRedirect(route('demo.create'));

        $demo = DemoRequest::firstOrFail();
        $this->assertSame(DemoRequest::STATUS_NEW, $demo->status);
        $this->assertSame('website', $demo->source);

        Mail::assertSent(DemoRequestMail::class, fn (DemoRequestMail $mail) => $mail->demoRequest->is($demo));
    }

    public function test_demo_request_requires_contact_details(): void
    {
        $this->post('/demo', [])
            ->assertSessionHasErrors(['name', 'institute_name', 'email']);
    }

    public function test_platform_can_mark_a_demo_request_as_contacted(): void
    {
        $super = \App\Models\User::forceCreate([
            'name' => 'Operator',
            'email' => 'operator@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_super_admin' => true,
        ]);

        $demo = DemoRequest::create([
            'name' => 'Lead',
            'institute_name' => 'Lead Institute',
            'email' => 'lead@example.test',
            'status' => DemoRequest::STATUS_NEW,
        ]);

        $this->actingAs($super)
            ->get('/platform/demo-requests')
            ->assertOk()
            ->assertSee('Lead Institute');

        $this->actingAs($super)
            ->post(route('platform.demo-requests.contacted', $demo))
            ->assertRedirect();

        $this->assertSame(DemoRequest::STATUS_CONTACTED, $demo->refresh()->status);
        $this->assertNotNull($demo->contacted_at);
    }
}
