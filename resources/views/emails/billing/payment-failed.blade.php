<x-mail::message>
# Your subscription needs attention

Hi {{ $subscription->institute?->name ?? 'there' }},

{{ $reason ?? 'We could not confirm a renewal payment for your subscription.' }}

Your account is in a grace period until **{{ $subscription->grace_ends_at?->format('d M Y') ?? 'further notice' }}**. During this time you can keep using the platform. After the grace period ends, access will be suspended until a payment is received.

<x-mail::button :url="route('billing.index')">
Choose a plan and pay
</x-mail::button>

If you have already paid, you can ignore this email.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
