<?php

namespace App\Mail\Billing;

use App\Models\PlatformInvoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoicePaidMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public PlatformInvoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Payment received — '.$this->invoice->number);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.billing.invoice-paid');
    }
}
