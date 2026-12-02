<?php

namespace Tests\Feature;

use App\Mail\TwoFactorCode;
use App\Models\Institute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TwoFactorAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_requires_an_email_code(): void
    {
        Mail::fake();

        $admin = $this->makeUser('admin');

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();

        $code = null;
        Mail::assertSent(TwoFactorCode::class, function (TwoFactorCode $mail) use ($admin, &$code) {
            $code = $mail->code;

            return $mail->hasTo($admin->email);
        });

        $this->assertNotNull($code);

        $this->post(route('two-factor.verify'), ['code' => $code])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_wrong_code_does_not_log_the_admin_in(): void
    {
        Mail::fake();

        $admin = $this->makeUser('admin');

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->from(route('two-factor.challenge'))
            ->post(route('two-factor.verify'), ['code' => '000000'])
            ->assertRedirect(route('two-factor.challenge'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_non_admin_login_skips_two_factor(): void
    {
        Mail::fake();

        $staff = $this->makeUser('staff');

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($staff);
        Mail::assertNothingSent();
    }

    private function makeUser(string $role): User
    {
        $suffix = strtolower($role).substr(md5($role.microtime()), 0, 6);

        $institute = Institute::create([
            'name' => 'Two Factor '.ucfirst($role),
            'code' => 'TF'.strtoupper(substr(md5($suffix), 0, 6)),
            'mobile' => '01700000000',
            'email' => $suffix.'@example.test',
            'status' => 'active',
        ]);

        return User::forceCreate([
            'name' => ucfirst($role),
            'email' => $suffix.'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => $role,
        ]);
    }
}
