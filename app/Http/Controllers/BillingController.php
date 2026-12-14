<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use App\Models\PlatformInvoice;
use App\Models\Plan;
use App\Services\Billing\GatewayManager;
use App\Services\Billing\InvoiceService;
use App\Services\Billing\PaymentProcessor;
use App\Services\Billing\PlanLimitService;
use App\Services\Billing\SubscriptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Tenant-facing billing: current plan, usage, plan changes, invoices and
 * payment method. Stays reachable when access is suspended so a tenant can
 * always recover.
 */
class BillingController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptions,
        private readonly PlanLimitService $limits,
        private readonly InvoiceService $invoices,
        private readonly GatewayManager $gateways,
        private readonly PaymentProcessor $processor,
    ) {}

    public function index(Request $request): View
    {
        $institute = $this->institute($request);
        $subscription = $this->subscriptions->current($institute);

        return view('billing.index', [
            'institute' => $institute,
            'subscription' => $subscription,
            'plans' => Plan::active()->get(),
            'usage' => $this->limits->summary($institute),
            'invoices' => $this->invoicesFor($institute),
            'gatewayOptions' => $this->gateways->options(),
        ]);
    }

    public function plans(Request $request): View
    {
        $institute = $this->institute($request);

        return view('billing.plans', [
            'institute' => $institute,
            'subscription' => $this->subscriptions->current($institute),
            'plans' => Plan::active()->get(),
            'usage' => $this->limits->summary($institute),
            'gatewayOptions' => $this->gateways->options(),
        ]);
    }

    public function invoices(Request $request): View
    {
        $institute = $this->institute($request);

        return view('billing.invoices', [
            'institute' => $institute,
            'subscription' => $this->subscriptions->current($institute),
            'invoices' => $this->invoicesFor($institute, 50),
        ]);
    }

    public function invoice(Request $request, PlatformInvoice $invoice): View
    {
        $institute = $this->institute($request);
        $this->authorizeInvoice($institute, $invoice);

        return view('billing.invoice', [
            'institute' => $institute,
            'subscription' => $this->subscriptions->current($institute),
            'invoice' => $invoice->load('plan'),
            'gatewayOptions' => $this->gateways->options(),
        ]);
    }

    public function subscribe(Request $request, Plan $plan): RedirectResponse
    {
        $institute = $this->institute($request);

        abort_unless($plan->is_active, 404);

        $data = $request->validate([
            'interval' => 'nullable|in:month,year',
            'gateway' => 'nullable|string|in:'.implode(',', $this->gateways->names()),
        ]);

        $subscription = $this->subscriptions->current($institute);

        // Default to the plan's own configured interval when the caller does
        // not post one, so a yearly-priced plan is never silently billed as a
        // monthly plan.
        $interval = $data['interval'] ?? $plan->billing_interval;
        $interval = $interval === 'year' ? 'year' : 'month';

        // Reuse an open invoice for the same plan/interval so double-clicking
        // the button does not create duplicate payable invoices.
        $invoice = $this->invoices->openInvoiceForPlan($institute, $plan, $interval, $subscription);

        if ($subscription) {
            $subscription->forceFill(['payment_method' => $data['gateway'] ?? config('billing.default_gateway')])->save();
        }

        return $this->checkout($request, $invoice);
    }

    public function checkout(Request $request, PlatformInvoice $invoice): RedirectResponse
    {
        $institute = $this->institute($request);
        $this->authorizeInvoice($institute, $invoice);

        if (! $invoice->isOpen()) {
            return redirect()->route('billing.invoice', $invoice)
                ->with('error', 'This invoice is no longer payable.');
        }

        $data = $request->validate([
            'gateway' => 'nullable|string|in:'.implode(',', $this->gateways->names()),
        ]);

        $gatewayName = $data['gateway'] ?? (string) config('billing.default_gateway', 'sslcommerz');
        $gateway = $this->gateways->gateway($gatewayName);

        $this->subscriptions->current($institute)
            ?->forceFill(['payment_method' => $gatewayName])
            ->save();

        try {
            $checkout = $gateway->createCheckout($invoice);

            if (! empty($checkout['manual'])) {
                return redirect()->route('billing.invoice', $invoice)
                    ->with('status', 'Manual payment selected. Transfer the amount and the platform team will confirm it.');
            }

            return redirect()->away($checkout['redirect_url']);
        } catch (Throwable $e) {
            Log::error('Billing checkout failed', [
                'invoice' => $invoice->number,
                'gateway' => $gatewayName,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('billing.invoice', $invoice)
                ->with('error', $e->getMessage());
        }
    }

    public function updatePaymentMethod(Request $request): RedirectResponse
    {
        $institute = $this->institute($request);

        $data = $request->validate([
            'payment_method' => 'required|string|in:'.implode(',', $this->gateways->names()),
        ]);

        $subscription = $this->subscriptions->current($institute);

        if (! $subscription) {
            return redirect()->route('billing.plans')
                ->with('error', 'Choose a plan before setting a payment method.');
        }

        $subscription->forceFill(['payment_method' => $data['payment_method']])->save();

        return redirect()->route('billing.index')
            ->with('success', 'Payment method updated.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $institute = $this->institute($request);
        $subscription = $this->subscriptions->current($institute);

        if (! $subscription) {
            return redirect()->route('billing.plans')->with('error', 'There is no active subscription to cancel.');
        }

        $this->subscriptions->cancel($subscription);

        return redirect()->route('billing.index')
            ->with('status', 'Your subscription will stay active until the end of the current period.');
    }

    public function resume(Request $request): RedirectResponse
    {
        $institute = $this->institute($request);
        $subscription = $this->subscriptions->current($institute);

        if (! $subscription) {
            return redirect()->route('billing.plans')->with('error', 'There is no subscription to resume.');
        }

        $this->subscriptions->resumeCancelled($subscription);

        return redirect()->route('billing.index')
            ->with('success', 'Subscription resumed.');
    }

    /**
     * Browser return URL from the gateway. The payment is still verified
     * server-to-server; this only improves the post-payment UX.
     */
    public function paymentSuccess(Request $request): RedirectResponse
    {
        return $this->handleCallback($request, success: true);
    }

    public function paymentFail(Request $request): RedirectResponse
    {
        return $this->handleCallback($request, success: false);
    }

    public function paymentCancel(Request $request): RedirectResponse
    {
        return $this->handleCallback($request, success: false);
    }

    private function handleCallback(Request $request, bool $success): RedirectResponse
    {
        try {
            $result = $this->processor->process($this->gateways->gateway('sslcommerz'), $request);
        } catch (Throwable $e) {
            Log::error('Billing callback failed', ['error' => $e->getMessage()]);

            return $this->callbackRedirect($request, false, 'We could not confirm the payment. Please try again or contact support.');
        }

        if ($result['paid']) {
            return $this->callbackRedirect($request, true, 'Payment received — your subscription is active.');
        }

        if ($success && $result['status'] === 'pending') {
            return $this->callbackRedirect($request, true, 'Payment submitted. We are confirming it with the gateway.');
        }

        return $this->callbackRedirect($request, false, $result['message'] ?: 'The payment was not completed.');
    }

    private function callbackRedirect(Request $request, bool $success, string $message): RedirectResponse
    {
        if (! Auth::check()) {
            return redirect()->route('login')->with($success ? 'status' : 'error', $message);
        }

        return redirect()->route('billing.index')->with($success ? 'success' : 'error', $message);
    }

    private function institute(Request $request): Institute
    {
        $institute = $request->user()?->institute;

        abort_if(! $institute, 404);

        return $institute;
    }

    private function authorizeInvoice(Institute $institute, PlatformInvoice $invoice): void
    {
        abort_unless((int) $invoice->institute_id === (int) $institute->id, 404);
    }

    private function invoicesFor(Institute $institute, int $limit = 20)
    {
        return PlatformInvoice::withoutGlobalScope('institute')
            ->with('plan')
            ->where('institute_id', $institute->id)
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
