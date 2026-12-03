<x-mail::message>
# Your access has been suspended

Hi {{ $subscription->institute?->name ?? 'there' }},

Your subscription is no longer active because a payment was not received. Your tenant data is safe and retained; access is paused until the account is settled.

<x-mail::button :url="route('billing.index')">
Reactivate my account
</x-mail::button>

If you believe this is a mistake, reply to this email and our team will help.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
