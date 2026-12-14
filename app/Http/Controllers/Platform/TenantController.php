<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\TenantNote;
use App\Models\UsageRecord;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\PlanLimitService;
use App\Services\Billing\SubscriptionService;
use App\Services\Compliance\TenantDataService;
use App\Services\Onboarding\TenantProvisioner;
use App\Services\Platform\PlatformAuditService;
use App\Services\Platform\TenantLifecycleService;
use App\Services\Tenancy\TenantDomainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class TenantController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly PlanLimitService $limits,
        private readonly InvoiceService $invoices,
        private readonly TenantDataService $tenantData,
        private readonly TenantDomainService $domains,
        private readonly TenantLifecycleService $lifecycle,
        private readonly PlatformAuditService $audit,
        private readonly TenantProvisioner $provisioner,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('subscription');
        $lifecycle = (string) $request->query('lifecycle');

        $tenants = Institute::query()
            ->with(['subscription.plan', 'owner'])
            ->withCount(['users', 'students', 'branches'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('code', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('mobile', 'like', '%'.$search.'%');
                });
            })
            ->when($status !== '', function ($query) use ($status) {
                $query->whereHas('subscriptions', fn ($subscription) => $subscription->where('status', $status));
            })
            ->when($lifecycle === 'trashed', fn ($query) => $query->onlyTrashed())
            ->when($lifecycle === 'suspended', fn ($query) => $query->whereNotNull('suspended_at'))
            ->when($lifecycle === 'active', fn ($query) => $query->whereNull('suspended_at'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $plans = Plan::orderBy('sort_order')->get();

        $counts = [
            'all' => Institute::withTrashed()->count(),
            'active' => Institute::whereNull('suspended_at')->count(),
            'suspended' => Institute::whereNotNull('suspended_at')->count(),
            'trashed' => Institute::onlyTrashed()->count(),
        ];

        return view('platform.tenants.index', compact('tenants', 'plans', 'search', 'status', 'lifecycle', 'counts'));
    }

    /**
     * Provision a brand-new tenant from the platform console. The same
     * TenantProvisioner used by public registration is reused so finance
     * defaults, the owner account and the trial stay consistent.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'institute_name' => ['required', 'string', 'max:255'],
            'institute_code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('institutes', 'code')],
            'mobile' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255', Rule::unique('institutes', 'email')],
            'admin_name' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'terms_accepted' => ['nullable', 'boolean'],
        ]);

        $data['created_by'] = Auth::id();
        $result = $this->provisioner->provision($data);

        $this->audit->record(
            'tenant.created',
            $result['institute'],
            'Tenant provisioned from the platform console.',
            newValues: [
                'name' => $result['institute']->name,
                'code' => $result['institute']->code,
                'email' => $result['institute']->email,
                'owner_id' => $result['owner']->id,
            ],
        );

        return redirect()->route('platform.tenants.show', $result['institute'])
            ->with('success', $result['institute']->name.' has been provisioned.');
    }

    public function show(Institute $institute): View
    {
        // Opening a tenant profile is an audited cross-tenant read. This is the
        // main inspector screen, so support access to customer data is always
        // attributable even when the operator is not impersonating.
        $this->audit->record(
            'tenant.viewed',
            $institute,
            'Tenant profile viewed from the platform console.',
        );

        $institute->load(['subscription.plan', 'owner', 'creator']);

        $subscription = $institute->subscription;

        $invoices = PlatformInvoice::withoutGlobalScope('institute')
            ->with('plan')
            ->where('institute_id', $institute->id)
            ->latest('id')
            ->limit(25)
            ->get();

        $usageHistory = UsageRecord::withoutGlobalScope('institute')
            ->where('institute_id', $institute->id)
            ->latest('recorded_at')
            ->limit(40)
            ->get();

        $notes = TenantNote::withoutGlobalScope('institute')
            ->with('user')
            ->where('institute_id', $institute->id)
            ->latest('id')
            ->get();

        $auditLogs = $institute->auditLogs()->with('actor')->limit(50)->get();

        return view('platform.tenants.show', [
            'institute' => $institute,
            'subscription' => $subscription,
            'usage' => $this->limits->summary($institute),
            'invoices' => $invoices,
            'usageHistory' => $usageHistory,
            'plans' => Plan::active()->get(),
            'workspaceHost' => $this->domains->hostFor($institute),
            'workspaceUrl' => $this->domains->urlFor($institute),
            'baseDomain' => $this->domains->baseDomain(),
            'notes' => $notes,
            'auditLogs' => $auditLogs,
        ]);
    }

    /**
     * Update the tenant's generated subdomain and/or custom domain.
     */
    public function updateDomains(Request $request, Institute $institute): RedirectResponse
    {
        $data = $request->validate([
            'subdomain' => ['nullable', 'string', 'max:63', 'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/'],
            'custom_domain' => ['nullable', 'string', 'max:253'],
        ]);

        $subdomain = strtolower(trim((string) ($data['subdomain'] ?? '')));

        if ($subdomain === '') {
            $subdomain = $this->domains->suggestSubdomain(
                (string) $institute->name,
                (string) $institute->code,
                $institute->id
            );
        } elseif (! $this->domains->isSubdomainAvailable($subdomain, $institute->id)) {
            return back()->withErrors([
                'subdomain' => 'That subdomain is reserved or already used by another tenant.',
            ])->withInput();
        }

        $customDomain = $this->domains->normalizeDomain($data['custom_domain'] ?? null);

        if ($customDomain !== null && ! $this->domains->isValidDomain($customDomain)) {
            return back()->withErrors([
                'custom_domain' => 'Enter a valid domain such as portal.myinstitute.com.',
            ])->withInput();
        }

        if ($customDomain !== null && Institute::withTrashed()
            ->where('custom_domain', $customDomain)
            ->whereKeyNot($institute->id)
            ->exists()) {
            return back()->withErrors([
                'custom_domain' => 'That custom domain is already assigned to another tenant.',
            ])->withInput();
        }

        $customDomainChanged = $customDomain !== $institute->custom_domain;

        $old = [
            'subdomain' => $institute->subdomain,
            'custom_domain' => $institute->custom_domain,
        ];

        $institute->forceFill([
            'subdomain' => $subdomain,
            'custom_domain' => $customDomain,
            'domain_verified_at' => $customDomain === null
                ? null
                : ($customDomainChanged ? now() : $institute->domain_verified_at),
        ])->save();

        $this->audit->record(
            'tenant.domains.updated',
            $institute,
            'Workspace domains updated.',
            $old,
            ['subdomain' => $subdomain, 'custom_domain' => $customDomain],
        );

        return back()->with('success', 'Workspace domains updated.');
    }

    public function changePlan(Request $request, Institute $institute): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'interval' => 'nullable|in:month,year',
        ]);

        $plan = Plan::findOrFail($data['plan_id']);
        $subscription = $this->subscriptions->current($institute);
        $oldPlanId = $subscription?->plan_id;
        $interval = $data['interval'] ?? $plan->billing_interval;
        $interval = $interval === 'year' ? 'year' : 'month';

        // A platform-initiated plan change is recorded as a settled manual
        // invoice so the tenant has an audit trail and the period is renewed.
        $invoice = $this->invoices->createForPlan($institute, $plan, $interval, $subscription);
        $this->invoices->markPaid($invoice, [
            'gateway' => 'manual',
            'reference' => 'platform:'.auth()->id(),
        ]);

        $this->audit->record(
            'tenant.plan.changed',
            $institute,
            'Plan changed by platform operator.',
            ['plan_id' => $oldPlanId],
            ['plan_id' => $plan->id, 'interval' => $data['interval'], 'invoice' => $invoice->number],
            'platform_invoice',
            $invoice->id,
        );

        return redirect()->route('platform.tenants.show', $institute)
            ->with('success', $plan->name.' plan applied and invoice '.$invoice->number.' recorded as paid.');
    }

    public function suspend(Request $request, Institute $institute): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->lifecycle->suspend($institute, $data['reason'] ?? null);

        return back()->with('success', $institute->name.' has been suspended.');
    }

    public function reactivate(Institute $institute): RedirectResponse
    {
        $this->lifecycle->reactivate($institute);

        return back()->with('success', $institute->name.' has been reactivated.');
    }

    public function extendTrial(Request $request, Institute $institute): RedirectResponse
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:365']);

        $subscription = $this->subscriptions->current($institute);

        if (! $subscription) {
            return back()->with('error', 'This tenant has no subscription to extend.');
        }

        $oldTrialEnd = $subscription->trial_ends_at?->toIso8601String();
        $this->subscriptions->extendTrial($subscription, (int) $data['days']);

        $this->audit->record(
            'tenant.trial.extended',
            $institute,
            'Trial extended by '.$data['days'].' days.',
            ['trial_ends_at' => $oldTrialEnd],
            ['trial_ends_at' => $subscription->fresh()->trial_ends_at?->toIso8601String()],
            'subscription',
            $subscription->id,
        );

        return back()->with('success', 'Trial extended by '.$data['days'].' days.');
    }

    /**
     * Download a complete JSON export of one tenant (GDPR-style portability).
     */
    public function export(Institute $institute): Response
    {
        $payload = $this->tenantData->export($institute->id);
        $filename = 'tenant-'.str()->slug($institute->code ?: $institute->id).'-'.now()->format('Ymd-His').'.json';

        $this->audit->record(
            'tenant.exported',
            $institute,
            'Tenant data exported as JSON.',
        );

        return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Soft-delete a tenant. Data is retained for the configured window; an
     * owner may purge it permanently afterwards.
     */
    public function destroy(Request $request, Institute $institute): RedirectResponse
    {
        if (config('compliance.deletion.require_code_confirmation', true)) {
            $request->validate([
                'confirm_code' => ['required', 'string'],
            ]);

            if (strtoupper((string) $request->input('confirm_code')) !== strtoupper((string) $institute->code)) {
                return back()->with('error', 'The confirmation code does not match this institute code.');
            }
        }

        $this->lifecycle->softDelete($institute, $request->user());

        return redirect()->route('platform.tenants.index')
            ->with('success', $institute->name.' has been deleted. It can be restored during the retention window.');
    }

    public function restore(Request $request, Institute $institute): RedirectResponse
    {
        $this->lifecycle->restore($institute, $request->user());

        return redirect()->route('platform.tenants.show', $institute)
            ->with('success', $institute->name.' has been restored.');
    }

    public function purge(Request $request, Institute $institute): RedirectResponse
    {
        $data = $request->validate([
            'confirm_code' => ['required', 'string'],
        ]);

        if (strtoupper((string) $data['confirm_code']) !== strtoupper((string) $institute->code)) {
            return back()->with('error', 'The confirmation code does not match this institute code.');
        }

        try {
            $this->lifecycle->purge($institute, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('platform.tenants.index')
            ->with('success', 'The tenant and all of its data have been permanently deleted.');
    }

    public function storeNote(Request $request, Institute $institute): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
        ]);

        $note = TenantNote::create([
            'institute_id' => $institute->id,
            'user_id' => Auth::id(),
            'body' => $data['body'],
        ]);

        $this->audit->record(
            'tenant.note.created',
            $institute,
            'Internal tenant note added.',
            newValues: ['note_id' => $note->id],
            targetType: 'tenant_note',
            targetId: $note->id,
        );

        return back()->with('success', 'Internal note saved.');
    }

    public function destroyNote(Institute $institute, TenantNote $note): RedirectResponse
    {
        abort_unless((int) $note->institute_id === (int) $institute->id, 404);

        $note->delete();

        $this->audit->record(
            'tenant.note.deleted',
            $institute,
            'Internal tenant note deleted.',
            ['note_id' => $note->id, 'body' => $note->body],
            targetType: 'tenant_note',
            targetId: $note->id,
        );

        return back()->with('success', 'Internal note deleted.');
    }
}
