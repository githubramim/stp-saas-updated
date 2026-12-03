<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ $institute->name }}</h2>
                <p class="text-xs text-slate-400">{{ $institute->code }} · {{ $institute->email }} · {{ $institute->mobile }}</p>
            </div>
            <a href="{{ route('platform.tenants.index') }}" class="btn btn-outline-dark rounded-3">
                <i class="bi bi-arrow-left me-1"></i> {{ __('All tenants') }}
            </a>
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
            @if(session('error'))
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                </div>
            @endif

            @if(session('impersonator_id'))
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-purple-200 bg-purple-50 px-4 py-3 text-sm font-medium text-purple-800">
                    <span><i class="bi bi-incognito me-1"></i> {{ __('You are impersonating this tenant.') }}</span>
                    <form method="POST" action="{{ route('impersonation.stop') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-dark rounded-3">{{ __('Stop impersonating') }}</button>
                    </form>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
                <div class="xl:col-span-2 space-y-5">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Subscription') }}</div>
                                <div class="mt-1 text-2xl font-black text-slate-800">{{ $subscription?->plan?->name ?? __('No plan attached') }}</div>
                                <div class="mt-1 text-xs text-slate-500">
                                    {{ __('Owner') }}: {{ $institute->owner?->name ?? '—' }} ({{ $institute->owner?->email ?? '—' }})
                                </div>
                            </div>
                            <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-bold uppercase
                                {{ $subscription?->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($subscription?->status === 'trialing' ? 'bg-sky-50 text-sky-700' : ($subscription?->status === 'past_due' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700')) }}">
                                {{ $subscription?->statusLabel() ?? __('None') }}
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-xl bg-slate-50 px-3 py-2">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Started') }}</div>
                                <div class="text-xs font-semibold text-slate-700">{{ $subscription?->current_period_start?->format('d M Y') ?? '—' }}</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 px-3 py-2">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Period end') }}</div>
                                <div class="text-xs font-semibold text-slate-700">{{ $subscription?->current_period_end?->format('d M Y') ?? '—' }}</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 px-3 py-2">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Trial ends') }}</div>
                                <div class="text-xs font-semibold text-slate-700">{{ $subscription?->trial_ends_at?->format('d M Y') ?? '—' }}</div>
                            </div>
                            <div class="rounded-xl bg-slate-50 px-3 py-2">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Grace ends') }}</div>
                                <div class="text-xs font-semibold text-slate-700">{{ $subscription?->grace_ends_at?->format('d M Y') ?? '—' }}</div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Live usage') }}</h3>
                        @include('billing.partials.usage', ['usage' => $usage])
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <h3 class="text-sm font-bold text-slate-800">{{ __('Invoices') }}</h3>
                            <span class="text-[11px] font-semibold text-slate-400">{{ $invoices->count() }} {{ __('recent') }}</span>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Invoice') }}</th>
                                        <th>{{ __('Plan') }}</th>
                                        <th>{{ __('Total') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Due') }}</th>
                                        <th class="text-end">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($invoices as $invoice)
                                        <tr>
                                            <td class="font-mono text-[11px] font-semibold text-slate-600">{{ $invoice->number }}</td>
                                            <td class="text-xs">{{ $invoice->plan?->name ?? '—' }}</td>
                                            <td class="text-xs font-bold">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                                            <td>
                                                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase
                                                    {{ $invoice->isPaid() ? 'bg-emerald-50 text-emerald-700' : ($invoice->status === 'void' ? 'bg-slate-100 text-slate-500' : 'bg-amber-50 text-amber-700') }}">
                                                    {{ $invoice->statusLabel() }}
                                                </span>
                                            </td>
                                            <td class="text-[11px] {{ $invoice->isOverdue() ? 'font-bold text-rose-600' : 'text-slate-500' }}">{{ $invoice->due_at?->format('d M Y') ?? '—' }}</td>
                                            <td class="text-end">
                                                <div class="inline-flex gap-1">
                                                    @if($invoice->isOpen())
                                                        <form method="POST" action="{{ route('platform.invoices.paid', $invoice) }}">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-success rounded-3" title="{{ __('Mark paid') }}"><i class="bi bi-check2"></i></button>
                                                        </form>
                                                        <form method="POST" action="{{ route('platform.invoices.void', $invoice) }}" onsubmit="return confirm('{{ __('Void this invoice?') }}')">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="{{ __('Void') }}"><i class="bi bi-x-lg"></i></button>
                                                        </form>
                                                    @else
                                                        <span class="text-[11px] text-slate-400">—</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="py-6 text-center text-sm text-slate-400">{{ __('No invoices for this tenant yet.') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="space-y-5">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Change plan') }}</h3>
                        <form method="POST" action="{{ route('platform.tenants.plan', $institute) }}" class="space-y-2">
                            @csrf
                            <select name="plan_id" class="form-select rounded-xl border-slate-200 text-sm">
                                @foreach($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected($subscription?->plan_id === $plan->id)>{{ $plan->name }} — {{ $plan->currency }} {{ number_format($plan->price, 0) }}/{{ $plan->billing_interval }}</option>
                                @endforeach
                            </select>
                            <select name="interval" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="month" @selected(($subscription?->metadata['billing_interval'] ?? 'month') === 'month')>{{ __('Monthly') }}</option>
                                <option value="year" @selected(($subscription?->metadata['billing_interval'] ?? 'month') === 'year')>{{ __('Annual (2 months free)') }}</option>
                            </select>
                            <button type="submit" class="btn btn-dark w-full rounded-3">
                                <i class="bi bi-arrow-repeat me-1"></i> {{ __('Apply plan (records paid invoice)') }}
                            </button>
                        </form>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Access controls') }}</h3>
                        <div class="space-y-2">
                            @if($subscription?->isSuspended())
                                <form method="POST" action="{{ route('platform.tenants.reactivate', $institute) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success w-full rounded-3"><i class="bi bi-play-circle me-1"></i> {{ __('Reactivate tenant') }}</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('platform.tenants.suspend', $institute) }}" onsubmit="return confirm('{{ __('Suspend this tenant immediately?') }}')">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger w-full rounded-3"><i class="bi bi-pause-circle me-1"></i> {{ __('Suspend tenant') }}</button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('platform.tenants.extend-trial', $institute) }}" class="flex gap-2">
                                @csrf
                                <input type="number" name="days" min="1" max="365" value="14" class="form-control rounded-xl border-slate-200 text-sm">
                                <button type="submit" class="btn btn-outline-primary rounded-xl text-xs whitespace-nowrap">{{ __('Extend trial') }}</button>
                            </form>

                            <form method="POST" action="{{ route('platform.tenants.impersonate', $institute) }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-dark w-full rounded-3"><i class="bi bi-incognito me-1"></i> {{ __('Impersonate owner') }}</button>
                            </form>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Manual invoice') }}</h3>
                        <form method="POST" action="{{ route('platform.invoices.store') }}" class="space-y-2">
                            @csrf
                            <input type="hidden" name="institute_id" value="{{ $institute->id }}">
                            <input type="text" name="description" required maxlength="255" placeholder="{{ __('Description') }}" class="form-control rounded-xl border-slate-200 text-sm">
                            <input type="number" name="amount" required min="0.01" step="0.01" placeholder="{{ __('Amount') }}" class="form-control rounded-xl border-slate-200 text-sm">
                            <button type="submit" class="btn btn-outline-primary w-full rounded-3"><i class="bi bi-plus-circle me-1"></i> {{ __('Create invoice') }}</button>
                        </form>
                    </div>

                    <div class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-2 text-sm font-bold text-slate-800">{{ __('Data & compliance') }}</h3>
                        <p class="mb-3 text-xs text-slate-500">{{ __('Download every record this tenant owns, or permanently erase the tenant.') }}</p>

                        <a href="{{ route('platform.tenants.export', $institute) }}" class="btn btn-outline-primary w-full rounded-3">
                            <i class="bi bi-download me-1"></i> {{ __('Export tenant data (JSON)') }}
                        </a>

                        <form method="POST" action="{{ route('platform.tenants.destroy', $institute) }}" class="mt-3 space-y-2"
                              onsubmit="return confirm('{{ __('This permanently deletes the tenant and all of its data. Continue?') }}')">
                            @csrf
                            @method('DELETE')
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-rose-500" for="confirm_code">
                                {{ __('Type :code to confirm', ['code' => $institute->code]) }}
                            </label>
                            <input id="confirm_code" name="confirm_code" required autocomplete="off" class="form-control rounded-xl border-rose-200 text-sm" placeholder="{{ $institute->code }}">
                            <button type="submit" class="btn btn-outline-danger w-full rounded-3">
                                <i class="bi bi-trash3 me-1"></i> {{ __('Delete tenant permanently') }}
                            </button>
                        </form>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-2 text-sm font-bold text-slate-800">{{ __('Tenant profile') }}</h3>
                        <dl class="space-y-1.5 text-xs">
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('Status') }}</dt><dd class="font-semibold text-slate-700">{{ ucfirst($institute->status) }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('Created') }}</dt><dd class="font-semibold text-slate-700">{{ $institute->created_at?->format('d M Y') }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('Address') }}</dt><dd class="max-w-[12rem] text-right font-semibold text-slate-700">{{ $institute->address ?: '—' }}</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
