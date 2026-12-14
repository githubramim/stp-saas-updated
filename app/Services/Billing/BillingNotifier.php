<?php

namespace App\Services\Billing;

use App\Mail\Billing\InvoicePaidMail;
use App\Mail\Billing\PaymentFailedMail;
use App\Mail\Billing\RenewalUpcomingMail;
use App\Mail\Billing\SubscriptionSuspendedMail;
use App\Mail\Billing\TrialEndingMail;
use App\Models\PlatformInvoice;
use App\Models\Subscription;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Dunning / receipt emails for the billing lifecycle. Failures are logged and
 * never block a payment or lifecycle transition.
 */
class BillingNotifier
{
    public function invoicePaid(PlatformInvoice $invoice): void
    {
        $this->send($invoice->institute?->email, new InvoicePaidMail($invoice));
    }

    public function paymentFailed(Subscription $subscription, ?string $reason = null): void
    {
        $this->send($subscription->institute?->email, new PaymentFailedMail($subscription, $reason));
    }

    public function trialEnding(Subscription $subscription): void
    {
        $this->send($subscription->institute?->email, new TrialEndingMail($subscription));
    }

    public function renewalUpcoming(Subscription $subscription): void
    {
        $this->send($subscription->institute?->email, new RenewalUpcomingMail($subscription));
    }

    public function subscriptionSuspended(Subscription $subscription): void
    {
        $this->send($subscription->institute?->email, new SubscriptionSuspendedMail($subscription));
    }

    private function send(?string $email, Mailable $mail): void
    {
        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send($mail);
        } catch (Throwable $e) {
            Log::warning('Billing email failed', [
                'email' => $email,
                'mail' => $mail::class,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
