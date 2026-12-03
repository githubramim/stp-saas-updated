<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Plans & feature flags') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Prices, limits and module access for every subscription tier.') }}</p>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            @include('platform.partials.nav')

            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                </div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <details class="mb-5 rounded-2xl border border-slate-200 bg-white shadow-sm">
                <summary class="flex cursor-pointer items-center justify-between px-5 py-4 text-sm font-bold text-slate-800">
                    <span><i class="bi bi-plus-circle me-1 text-indigo-500"></i> {{ __('Create a new plan') }}</span>
                    <i class="bi bi-chevron-down text-xs text-slate-400"></i>
                </summary>
                <form method="POST" action="{{ route('platform.plans.store') }}" class="border-t border-slate-100 px-5 py-4">
                    @csrf
                    @include('platform.plans.partials.form', ['plan' => null])
                    <button type="submit" class="btn btn-dark rounded-3 mt-3"><i class="bi bi-plus-lg me-1"></i> {{ __('Create plan') }}</button>
                </form>
            </details>

            <div class="space-y-4">
                @foreach($plans as $plan)
                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">
                                    {{ $plan->name }}
                                    <span class="ms-1 rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase text-slate-500">{{ $plan->code }}</span>
                                    @if($plan->is_featured)
                                        <span class="ms-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase text-indigo-600">{{ __('Featured') }}</span>
                                    @endif
                                    @unless($plan->is_active)
                                        <span class="ms-1 rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase text-rose-600">{{ __('Inactive') }}</span>
                                    @endunless
                                </h3>
                                <p class="text-[11px] text-slate-400">
                                    {{ $plan->currency }} {{ number_format($plan->price, 0) }}/{{ $plan->billing_interval }} ·
                                    {{ $plan->active_subscriptions_count }} {{ __('active') }} ·
                                    {{ $plan->total_subscriptions_count }} {{ __('total') }}
                                </p>
                            </div>
                            <div class="flex gap-2 text-[11px] font-semibold text-slate-500">
                                <span>{{ __('Students') }}: {{ $plan->max_students ?? '∞' }}</span>
                                <span>·</span>
                                <span>{{ __('Branches') }}: {{ $plan->max_branches ?? '∞' }}</span>
                                <span>·</span>
                                <span>{{ __('Users') }}: {{ $plan->max_users ?? '∞' }}</span>
                                <span>·</span>
                                <span>{{ __('SMS') }}: {{ $plan->sms_credits ?? '∞' }}</span>
                            </div>
                        </div>
                        <form method="POST" action="{{ route('platform.plans.update', $plan) }}" class="px-5 py-4">
                            @csrf
                            @method('PUT')
                            @include('platform.plans.partials.form', ['plan' => $plan])
                            <button type="submit" class="btn btn-outline-primary rounded-3 mt-3"><i class="bi bi-save me-1"></i> {{ __('Save changes') }}</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
