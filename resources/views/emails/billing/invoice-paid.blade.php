<x-mail::message>
# Payment received

Thank you — we have received your payment for invoice **{{ $invoice->number }}**.

- Amount: **{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}**
- Plan: {{ $invoice->plan?->name ?? 'Subscription' }}
- Paid at: {{ $invoice->paid_at?->format('d M Y, H:i') }}

Your subscription is now active. You can view the invoice any time from your billing page.

<x-mail::button :url="route('billing.invoice', $invoice)">
View invoice
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
