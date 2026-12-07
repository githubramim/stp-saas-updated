<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\User;
use App\Services\Tenancy\TenantDomainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class TenantDomainTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['tenancy.base_domain' => 'trainingpro.com']);
    }

    public function test_generated_subdomains_resolve_to_their_tenant(): void
    {
        $institute = $this->makeInstitute('Acme Skills', 'acme-skills');

        $domains = app(TenantDomainService::class);

        $this->assertSame('acme-skills.trainingpro.com', $domains->hostFor($institute));
        $this->assertSame('https://acme-skills.trainingpro.com', $domains->urlFor($institute));
        $this->assertSame($institute->id, $domains->resolve('acme-skills.trainingpro.com')?->id);

        // The central platform host, nested labels and lookalike hosts never
        // resolve to a tenant.
        $this->assertNull($domains->resolve('trainingpro.com'));
        $this->assertNull($domains->resolve('deeper.acme-skills.trainingpro.com'));
        $this->assertNull($domains->resolve('acme-skills.trainingpro.com.evil.test'));
        $this->assertNull($domains->resolve('unknown.trainingpro.com'));
    }

    public function test_custom_domain_wins_over_the_generated_subdomain(): void
    {
        $institute = $this->makeInstitute('Custom Center', 'custom-center', 'portal.custom.test');

        $domains = app(TenantDomainService::class);

        $this->assertSame('portal.custom.test', $domains->hostFor($institute));
        $this->assertSame($institute->id, $domains->resolve('portal.custom.test')?->id);
    }

    public function test_platform_can_update_tenant_domains(): void
    {
        $institute = $this->makeInstitute('Domain Center', 'old-slug', null);
        $other = $this->makeInstitute('Other Center', 'other-slug', 'other.custom.test');
        $super = $this->makeSuperAdmin();

        $this->actingAs($super)->post(route('platform.tenants.domains', $institute), [
            'subdomain' => 'new-slug',
            'custom_domain' => 'https://Portal.NewCenter.test/path',
        ])->assertRedirect();

        $institute->refresh();

        $this->assertSame('new-slug', $institute->subdomain);
        $this->assertSame('portal.newcenter.test', $institute->custom_domain);
        $this->assertNotNull($institute->domain_verified_at);

        // Reserved, duplicate and invalid values are rejected.
        $this->actingAs($super)->post(route('platform.tenants.domains', $institute), [
            'subdomain' => 'admin',
        ])->assertSessionHasErrors('subdomain');

        $this->actingAs($super)->post(route('platform.tenants.domains', $institute), [
            'subdomain' => $other->subdomain,
        ])->assertSessionHasErrors('subdomain');

        $this->actingAs($super)->post(route('platform.tenants.domains', $institute), [
            'custom_domain' => $other->custom_domain,
        ])->assertSessionHasErrors('custom_domain');

        $this->actingAs($super)->post(route('platform.tenants.domains', $institute), [
            'custom_domain' => 'not a domain',
        ])->assertSessionHasErrors('custom_domain');
    }

    public function test_workspace_host_only_serves_its_own_tenant(): void
    {
        [$institute, $owner] = $this->makeTenant('one-center');
        [, $intruder] = $this->makeTenant('two-center');

        $this->actingAs($owner)
            ->get('http://one-center.trainingpro.com/dashboard')
            ->assertOk();

        $this->actingAs($intruder)
            ->get('http://one-center.trainingpro.com/dashboard')
            ->assertForbidden();
    }

    /**
     * @return array{0: Institute, 1: User}
     */
    private function makeTenant(string $subdomain): array
    {
        $institute = $this->makeInstitute('Tenant '.$subdomain, $subdomain);

        $branch = Branch::create([
            'institute_id' => $institute->id,
            'name' => 'Main Branch',
            'status' => 'active',
        ]);

        $user = User::forceCreate([
            'name' => 'Owner '.$subdomain,
            'email' => $subdomain.'.'.Str::lower(Str::random(6)).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'admin',
        ]);

        return [$institute, $user];
    }

    private function makeInstitute(string $name, string $subdomain, ?string $customDomain = null): Institute
    {
        return Institute::create([
            'name' => $name,
            'code' => 'DOM-'.Str::upper(Str::random(6)),
            'subdomain' => $subdomain,
            'custom_domain' => $customDomain,
            'mobile' => '01700000000',
            'email' => Str::lower(Str::random(8)).'@example.test',
            'status' => 'active',
        ]);
    }

    private function makeSuperAdmin(): User
    {
        $institute = $this->makeInstitute('Platform HQ', 'platform-hq');

        return User::forceCreate([
            'name' => 'Platform Operator',
            'email' => 'operator.'.Str::lower(Str::random(6)).'@example.test',
            'password' => bcrypt('password'),
            'institute_id' => $institute->id,
            'role' => 'admin',
            'is_super_admin' => true,
        ]);
    }
}
