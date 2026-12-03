<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\UsageRecord;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\PlanLimitService;
use App\Services\Billing\SubscriptionService;
use App\Services\Compliance\TenantDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class TenantController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly PlanLimitService $limits,
        private readonly InvoiceService $invoices,
        private readonly TenantDataService $tenantData,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('subscription');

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
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $plans = Plan::orderBy('sort_order')->get();

        return view('platform.tenants.index', compact('tenants', 'plans', 'search', 'status'));
    }

    public function show(Institute $institute): View
    {
        $institute->load(['subscription.plan', 'owner']);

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

        return view('platform.tenants.show', [
            'institute' => $institute,
            'subscription' => $subscription,
            'usage' => $this->limits->summary($institute),
            'invoices' => $invoices,
            'usageHistory' => $usageHistory,
            'plans' => Plan::active()->get(),
        ]);
    }

    public function changePlan(Request $request, Institute $institute): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'interval' => 'required|in:month,year',
        ]);

        $plan = Plan::findOrFail($data['plan_id']);
        $subscription = $this->subscriptions->current($institute);

        // A platform-initiated plan change is recorded as a settled manual
        // invoice so the tenant has an audit trail and the period is renewed.
        $invoice = $this->invoices->createForPlan($institute, $plan, $data['interval'], $subscription);
        $this->invoices->markPaid($invoice, [
            'gateway' => 'manual',
            'reference' => 'platform:'.auth()->id(),
        ]);

        return redirect()->route('platform.tenants.show', $institute)
            ->with('success', $plan->name.' plan applied and invoice '.$invoice->number.' recorded as paid.');
    }

    public function suspend(Institute $institute): RedirectResponse
    {
        $subscription = $this->subscriptions->current($institute);

        if (! $subscription) {
            return back()->with('error', 'This tenant has no subscription to suspend.');
        }

        $this->subscriptions->suspend($subscription);

        return back()->with('success', $institute->name.' has been suspended.');
    }

    public function reactivate(Institute $institute): RedirectResponse
    {
        $subscription = $this->subscriptions->current($institute);

        if (! $subscription) {
            return back()->with('error', 'This tenant has no subscription to reactivate.');
        }

        $this->subscriptions->reactivate($subscription);

        return back()->with('success', $institute->name.' has been reactivated.');
    }

    public function extendTrial(Request $request, Institute $institute): RedirectResponse
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:365']);

        $subscription = $this->subscriptions->current($institute);

        if (! $subscription) {
            return back()->with('error', 'This tenant has no subscription to extend.');
        }

        $this->subscriptions->extendTrial($subscription, (int) $data['days']);

        return back()->with('success', 'Trial extended by '.$data['days'].' days.');
    }

    /**
     * Download a complete JSON export of one tenant (GDPR-style portability).
     */
    public function export(Institute $institute): Response
    {
        $payload = $this->tenantData->export($institute->id);
        $filename = 'tenant-'.str()->slug($institute->code ?: $institute->id).'-'.now()->format('Ymd-His').'.json';

        return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /**
     * Permanently erase a tenant. This is irreversible and requires the
     * operator to type the institute code, exactly like a production console.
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

        $summary = $this->tenantData->delete($institute, Auth::id());

        return redirect()->route('platform.tenants.index')
            ->with('success', $summary['institute_name'].' and all of its data have been permanently deleted.');
    }
}
