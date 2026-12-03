<x-mail::message>
# Your trial ends on {{ $subscription->trial_ends_at?->format('d M Y') }}

Hi {{ $subscription->institute?->name ?? 'there' }},

Your free trial of the **{{ $subscription->plan?->name ?? 'Starter' }}** plan is ending soon. Pick a paid plan to keep every module, your data and your team's access without interruption.

<x-mail::button :url="route('billing.plans')">
View plans
</x-mail::button>

No card is required to look around, and you can upgrade at any time.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
