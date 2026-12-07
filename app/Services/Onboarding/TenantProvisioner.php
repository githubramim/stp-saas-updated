<?php

namespace App\Services\Onboarding;

use App\Models\Branch;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\TaxRate;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\Billing\SubscriptionService;
use App\Services\Tenancy\TenantDomainService;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Creates everything a brand-new tenant needs to be usable immediately:
 * the institute, its first branch, finance defaults (chart of accounts, cash
 * account, tax rates), the owner admin and the trial subscription.
 *
 * The whole operation runs in one transaction so a failure never leaves a
 * half-provisioned tenant or an owner without an institute.
 */
class TenantProvisioner
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly SubscriptionService $subscriptions,
        private readonly TenantDomainService $domains,
    ) {}

    /**
     * @param  array{
     *     institute_name: string,
     *     institute_code: string,
     *     mobile: string,
     *     email: string,
     *     admin_name: string,
     *     password?: string|null,
     *     terms_accepted?: bool
     * }  $data
     * @return array{institute: Institute, branch: Branch, owner: User, subscription: mixed}
     */
    public function provision(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $institute = Institute::create([
                'name' => $data['institute_name'],
                'code' => strtoupper($data['institute_code']),
                'subdomain' => $this->domains->suggestSubdomain(
                    $data['institute_name'],
                    $data['institute_code']
                ),
                'mobile' => $data['mobile'],
                'email' => $data['email'],
                'status' => 'active',
                'created_by' => $data['created_by'] ?? null,
                'settings' => [
                    'timezone' => config('app.timezone'),
                    'locale' => config('app.locale'),
                ],
            ]);

            $branch = Branch::create([
                'institute_id' => $institute->id,
                'name' => 'Main Branch',
                'code' => 'MAIN',
                'status' => 'active',
            ]);

            return TenantContext::runAs($institute->id, function () use ($data, $institute, $branch) {
                $owner = $this->createOwner($data, $institute, $branch);

                // Finance defaults: chart of accounts, cash account, open period
                // and the standard tax rates.
                $this->accounting->ensureDefaults($institute->id, $branch->id);
                $this->seedTaxRates($institute->id);

                // Every new tenant starts on a time-boxed trial of the entry
                // plan. If plans have not been seeded yet, provisioning still
                // succeeds; the billing console can attach a plan later.
                $plan = Plan::where('code', 'starter')->where('is_active', true)->first();
                $subscription = $plan ? $this->subscriptions->startTrial($institute, $plan) : null;

                return [
                    'institute' => $institute,
                    'branch' => $branch,
                    'owner' => $owner,
                    'subscription' => $subscription,
                ];
            });
        });
    }

    private function createOwner(array $data, Institute $institute, Branch $branch): User
    {
        $user = User::create([
            'name' => $data['admin_name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password'] ?? str()->random(32)),
            'phone' => $data['mobile'],
        ]);

        // Tenancy and privilege columns are intentionally not mass assignable;
        // these values are server-derived and trusted.
        $user->forceFill([
            'institute_id' => $institute->id,
            'branch_id' => $branch->id,
            'role' => 'admin',
            'terms_accepted_at' => ! empty($data['terms_accepted']) ? now() : null,
        ])->save();

        return $user;
    }

    private function seedTaxRates(int $instituteId): void
    {
        foreach (config('accounts.default_tax_rates', []) as $rate) {
            TaxRate::firstOrCreate(
                ['institute_id' => $instituteId, 'name' => $rate['name']],
                [
                    'rate' => $rate['rate'] ?? 0,
                    'type' => $rate['type'] ?? 'vat',
                    'applies_to' => $rate['applies_to'] ?? 'both',
                    'is_default' => (bool) ($rate['is_default'] ?? false),
                    'is_active' => true,
                    'effective_from' => now()->toDateString(),
                ]
            );
        }
    }
}
