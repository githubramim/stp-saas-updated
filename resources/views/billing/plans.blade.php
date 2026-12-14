<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Plans & upgrade') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Pick the plan that matches your institute. Switch or cancel at any time.') }}</p>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            @include('billing.partials.nav')

            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                </div>
            @endif

            <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="text-sm text-slate-600">
                        {{ __('You are currently on') }}
                        <span class="font-bold text-slate-800">{{ $subscription?->plan?->name ?? __('no plan') }}</span>
                        @if($subscription)
                            · {{ $subscription->statusLabel() }}
                            @if($subscription->onTrial())
                                · {{ $subscription->trialDaysLeft() }} {{ __('trial days left') }}
                            @endif
                        @endif
                    </div>
                    <div class="text-xs font-semibold text-slate-400">
                        {{ __('Annual billing saves two months. Prices in :currency.', ['currency' => config('billing.currency', 'BDT')]) }}
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
                @foreach($plans as $plan)
                    @php
                        $isCurrent = $subscription?->plan_id === $plan->id;
                        $limits = [
                            ['label' => __('Students'), 'value' => $plan->max_students],
                            ['label' => __('Branches'), 'value' => $plan->max_branches],
                            ['label' => __('Staff users'), 'value' => $plan->max_users],
                            ['label' => __('Storage (MB)'), 'value' => $plan->max_storage_mb],
                            ['label' => __('SMS / month'), 'value' => $plan->sms_credits],
                        ];
                    @endphp

                    <div class="relative flex flex-col rounded-2xl border bg-white p-5 shadow-sm {{ $plan->is_featured ? 'border-indigo-300 ring-1 ring-indigo-200' : 'border-slate-200' }} {{ $isCurrent ? 'border-emerald-300 ring-1 ring-emerald-200' : '' }}">
                        @if($plan->is_featured)
                            <span class="absolute -top-3 left-5 rounded-full bg-indigo-600 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm">{{ __('Most popular') }}</span>
                        @endif
                        @if($isCurrent)
                            <span class="absolute -top-3 right-5 rounded-full bg-emerald-600 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm">{{ __('Current plan') }}</span>
                        @endif

                        <div>
                            <h3 class="text-lg font-black text-slate-800">{{ $plan->name }}</h3>
                            <p class="mt-1 min-h-[2.5rem] text-xs text-slate-500">{{ $plan->description }}</p>
                        </div>

                        <div class="mt-4">
                            <span class="text-3xl font-black text-slate-900">{{ $plan->currency }} {{ number_format($plan->priceForInterval('month'), 0) }}</span>
                            <span class="text-xs font-semibold text-slate-400">/ {{ __('month') }}</span>
                            <div class="mt-1 text-[11px] font-semibold text-indigo-600">
                                {{ $plan->currency }} {{ number_format($plan->priceForInterval('year'), 0) }} / {{ __('year') }}
                            </div>
                        </div>

                        <ul class="mt-4 space-y-1.5 text-xs text-slate-600">
                            @foreach($limits as $limit)
                                <li class="flex items-center gap-2">
                                    <i class="bi bi-check2-circle text-emerald-500"></i>
                                    <span>{{ $limit['label'] }}:
                                        <strong>{{ $limit['value'] === null ? __('Unlimited') : number_format($limit['value']) }}</strong>
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        <div class="mt-4 border-t border-slate-100 pt-3">
                            <div class="mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Included modules') }}</div>
                            <div class="flex flex-wrap gap-1.5">
                                @forelse($plan->featureLabels() as $label)
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ $label }}</span>
                                @empty
                                    <span class="text-[11px] text-slate-400">{{ __('All modules') }}</span>
                                @endforelse
                            </div>
                        </div>

                        <form method="POST" action="{{ route('billing.subscribe', $plan) }}" class="mt-auto pt-5">
                            @csrf
                            <div class="mb-2 grid grid-cols-2 gap-2">
                                <label class="cursor-pointer">
                                    <input type="radio" name="interval" value="month" class="peer sr-only" @checked($plan->billing_interval !== 'year')>
                                    <span class="flex items-center justify-center rounded-xl border border-slate-200 px-2 py-2 text-xs font-semibold text-slate-600 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700">
                                        {{ __('Monthly') }}
                                    </span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="interval" value="year" class="peer sr-only" @checked($plan->billing_interval === 'year')>
                                    <span class="flex items-center justify-center rounded-xl border border-slate-200 px-2 py-2 text-xs font-semibold text-slate-600 peer-checked:border-indigo-500 peer-checked:bg-indigo-50 peer-checked:text-indigo-700">
                                        {{ __('Annual') }}@if($plan->billing_interval !== 'year') · 2 {{ __('months free') }}@endif
                                    </span>
                                </label>
                            </div>

                            <select name="gateway" class="form-select mb-2 rounded-xl border-slate-200 text-xs">
                                @foreach($gatewayOptions as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>

                            <button type="submit" class="btn w-100 rounded-3 {{ $isCurrent ? 'btn-outline-primary' : 'btn-primary' }}">
                                <i class="bi {{ $isCurrent ? 'bi-arrow-repeat' : 'bi-lightning-charge' }} me-1"></i>
                                {{ $isCurrent ? __('Renew this plan') : __('Choose :plan', ['plan' => $plan->name]) }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            <p class="mt-5 text-center text-[11px] text-slate-400">
                {{ __('Payments are processed by SSLCommerz. You can also request a bank-transfer invoice from the platform team.') }}
            </p>
        </div>
    </div>
</x-app-layout>
