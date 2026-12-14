<?php

namespace App\Mail\Billing;

use App\Models\Subscription;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RenewalUpcomingMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Subscription $subscription) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your STP subscription renews on '
                .($this->subscription->current_period_end?->format('d M Y') ?? 'soon')
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.billing.renewal-upcoming');
    }
}
