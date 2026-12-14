<x-mail::message>
# Your subscription renews on {{ $subscription->current_period_end?->format('d M Y') }}

Hi {{ $subscription->institute?->name ?? 'there' }},

This is a friendly reminder that your **{{ $subscription->plan?->name ?? 'current' }}** plan renews on {{ $subscription->current_period_end?->format('d M Y') }}.

@if($subscription->payment_method)
Your saved payment method is **{{ ucfirst($subscription->payment_method) }}**. No action is needed if you want to keep your plan.
@else
Add a payment method before the renewal date to avoid any interruption to your modules and your team's access.
@endif

<x-mail::button :url="route('billing.index')">
Manage billing
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
