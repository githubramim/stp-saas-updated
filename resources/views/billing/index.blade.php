<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Billing & subscription') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Your plan, usage and payment history.') }}</p>
            </div>
            <a href="{{ route('billing.plans') }}" class="btn btn-primary rounded-3">
                <i class="bi bi-stars me-1"></i> {{ __('Upgrade / change plan') }}
            </a>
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
            @if(session('status'))
                <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-800">
                    <i class="bi bi-info-circle-fill me-1"></i> {{ session('status') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                </div>
            @endif

            @if(auth()->user()->institute_id === null)
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                    {{ __('This billing page belongs to a tenant. Switch to a tenant account to manage its subscription.') }}
                </div>
            @else
                <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
                    <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Current plan') }}</div>
                                <div class="mt-1 text-2xl font-black text-slate-800">{{ $subscription?->plan?->name ?? __('No plan attached') }}</div>
                                <div class="mt-1 text-sm text-slate-500">{{ $subscription?->plan?->description ?? __('Choose a plan to activate subscription billing.') }}</div>
                            </div>
                            @include('billing.partials.status', ['subscription' => $subscription])
                        </div>

                        <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Billing period') }}</div>
                                <div class="mt-1 text-sm font-semibold text-slate-700">
                                    @if($subscription?->current_period_start)
                                        {{ $subscription->current_period_start->format('d M Y') }} → {{ $subscription?->current_period_end?->format('d M Y') ?? '—' }}
                                    @else
                                        —
                                    @endif
                                </div>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                    @if($subscription?->onTrial()) {{ __('Trial ends') }} @else {{ __('Renews / ends') }} @endif
                                </div>
                                <div class="mt-1 text-sm font-semibold text-slate-700">
                                    {{ $subscription?->onTrial() ? $subscription->trial_ends_at?->format('d M Y') : ($subscription?->current_period_end?->format('d M Y') ?? '—') }}
                                    @if($subscription?->onTrial())
                                        <span class="ms-1 text-[11px] font-bold text-sky-600">{{ $subscription->trialDaysLeft() }} {{ __('days left') }}</span>
                                    @endif
                                </div>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Payment method') }}</div>
                                <div class="mt-1 text-sm font-semibold text-slate-700">
                                    {{ $gatewayOptions[$subscription?->payment_method] ?? ($gatewayOptions[config('billing.default_gateway')] ?? __('Not set')) }}
                                </div>
                            </div>
                        </div>

                        @if($subscription?->inGracePeriod())
                            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                <i class="bi bi-hourglass-split me-1"></i>
                                {{ __('Your account is in a grace period until :date. Pay now to avoid suspension.', ['date' => $subscription->grace_ends_at?->format('d M Y')]) }}
                            </div>
                        @endif

                        @if($subscription?->isSuspended() || $subscription?->status === \App\Models\Subscription::STATUS_EXPIRED)
                            <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                                <i class="bi bi-shield-exclamation me-1"></i>
                                {{ __('Access is paused because the subscription is not active. Choose a plan and complete payment to restore it.') }}
                            </div>
                        @endif
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Quick actions') }}</div>
                        <div class="mt-3 space-y-2">
                            <a href="{{ route('billing.plans') }}" class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">
                                <span><i class="bi bi-arrow-up-circle me-2 text-indigo-500"></i>{{ __('Change or upgrade plan') }}</span>
                                <i class="bi bi-chevron-right text-xs"></i>
                            </a>
                            <a href="{{ route('billing.invoices') }}" class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700">
                                <span><i class="bi bi-receipt me-2 text-indigo-500"></i>{{ __('View invoices') }}</span>
                                <i class="bi bi-chevron-right text-xs"></i>
                            </a>

                            @if($subscription && $subscription->status === \App\Models\Subscription::STATUS_CANCELLED)
                                <form method="POST" action="{{ route('billing.resume') }}">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2.5 text-sm font-semibold text-emerald-700 transition hover:bg-emerald-100">
                                        <span><i class="bi bi-arrow-counterclockwise me-2"></i>{{ __('Resume subscription') }}</span>
                                        <i class="bi bi-chevron-right text-xs"></i>
                                    </button>
                                </form>
                            @elseif($subscription && in_array($subscription->status, [\App\Models\Subscription::STATUS_ACTIVE, \App\Models\Subscription::STATUS_TRIALING], true))
                                <form method="POST" action="{{ route('billing.cancel') }}" onsubmit="return confirm('{{ __('Cancel at the end of the current period?') }}')">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center justify-between rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-100">
                                        <span><i class="bi bi-x-circle me-2"></i>{{ __('Cancel subscription') }}</span>
                                        <i class="bi bi-chevron-right text-xs"></i>
                                    </button>
                                </form>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('billing.payment-method.update') }}" class="mt-4 border-t border-slate-100 pt-4">
                            @csrf
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Preferred payment method') }}</label>
                            <div class="flex gap-2">
                                <select name="payment_method" class="form-select rounded-xl border-slate-200 text-sm">
                                    @foreach($gatewayOptions as $value => $label)
                                        <option value="{{ $value }}" @selected(($subscription?->payment_method ?? config('billing.default_gateway')) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-outline-primary rounded-xl text-xs">{{ __('Save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="mt-6">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-800">{{ __('Plan usage') }}</h3>
                        <span class="text-[11px] font-semibold text-slate-400">{{ now()->format('d M Y, H:i') }}</span>
                    </div>
                    @include('billing.partials.usage', ['usage' => $usage])
                </div>

                <div class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-bold text-slate-800">{{ __('Recent invoices') }}</h3>
                        <a href="{{ route('billing.invoices') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('View all') }} →</a>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="table datatable mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Invoice') }}</th>
                                    <th>{{ __('Plan') }}</th>
                                    <th>{{ __('Amount') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Issued') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($invoices as $invoice)
                                    <tr>
                                        <td class="font-semibold text-slate-700">{{ $invoice->number }}</td>
                                        <td>{{ $invoice->plan?->name ?? '—' }}</td>
                                        <td class="font-semibold">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                                        <td>
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-bold uppercase
                                                {{ $invoice->isPaid() ? 'bg-emerald-50 text-emerald-700' : ($invoice->status === 'void' ? 'bg-slate-100 text-slate-500' : 'bg-amber-50 text-amber-700') }}">
                                                {{ $invoice->statusLabel() }}
                                            </span>
                                        </td>
                                        <td class="text-slate-500">{{ $invoice->issued_at?->format('d M Y') ?? '—' }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('billing.invoice', $invoice) }}" class="btn btn-sm btn-outline-primary rounded-3">
                                                {{ $invoice->isOpen() ? __('Pay / view') : __('View') }}
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-6 text-center text-sm text-slate-400">{{ __('No invoices yet. Choose a plan to get started.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
