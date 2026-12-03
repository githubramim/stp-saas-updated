<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Platform revenue dashboard') }}</h2>
                <p class="text-xs text-slate-400">{{ __('All tenants, subscriptions and collections in one place.') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('platform.tenants.index') }}" class="btn btn-outline-dark rounded-3">
                    <i class="bi bi-buildings me-1"></i> {{ __('Tenants') }}
                </a>
                <a href="{{ route('platform.invoices.index') }}" class="btn btn-dark rounded-3">
                    <i class="bi bi-receipt me-1"></i> {{ __('Invoices') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            @include('platform.partials.nav')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Monthly recurring revenue') }}</span>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><i class="bi bi-cash-stack"></i></span>
                    </div>
                    <div class="mt-2 text-2xl font-black text-emerald-600">৳{{ number_format($stats['mrr'], 0) }}</div>
                    <div class="mt-1 text-xs text-slate-400">{{ __('Normalised across monthly and annual plans') }}</div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Collected this month') }}</span>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"><i class="bi bi-graph-up-arrow"></i></span>
                    </div>
                    <div class="mt-2 text-2xl font-black text-indigo-600">৳{{ number_format($stats['collected_this_month'], 0) }}</div>
                    <div class="mt-1 text-xs text-slate-400">{{ now()->format('F Y') }}</div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Outstanding') }}</span>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><i class="bi bi-hourglass-split"></i></span>
                    </div>
                    <div class="mt-2 text-2xl font-black text-amber-600">৳{{ number_format($stats['outstanding'], 0) }}</div>
                    <div class="mt-1 text-xs text-slate-400">{{ __('Open and draft invoices') }}</div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Needs attention') }}</span>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600"><i class="bi bi-exclamation-triangle"></i></span>
                    </div>
                    <div class="mt-2 text-2xl font-black text-rose-600">{{ number_format($stats['attention']) }}</div>
                    <div class="mt-1 text-xs text-slate-400">{{ __('Past due, suspended or expired') }}</div>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Tenants') }}</div>
                    <div class="text-xl font-black text-slate-800">{{ number_format($stats['tenants']) }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Active') }}</div>
                    <div class="text-xl font-black text-emerald-600">{{ number_format($stats['active']) }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('On trial') }}</div>
                    <div class="text-xl font-black text-sky-600">{{ number_format($stats['trialing']) }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Paying plans') }}</div>
                    <div class="text-xl font-black text-indigo-600">{{ number_format($byPlan->count()) }}</div>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <h3 class="text-sm font-bold text-slate-800">{{ __('Newest tenants') }}</h3>
                        <a href="{{ route('platform.tenants.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('View all') }} →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Tenant') }}</th>
                                    <th>{{ __('Plan') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('People') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentTenants as $tenant)
                                    <tr>
                                        <td>
                                            <div class="font-semibold text-slate-700">{{ $tenant->name }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $tenant->code }} · {{ $tenant->owner?->email }}</div>
                                        </td>
                                        <td class="text-sm">{{ $tenant->subscription?->plan?->name ?? '—' }}</td>
                                        <td>
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase
                                                {{ $tenant->subscription?->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($tenant->subscription?->status === 'trialing' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500') }}">
                                                {{ $tenant->subscription?->statusLabel() ?? __('None') }}
                                            </span>
                                        </td>
                                        <td class="text-xs text-slate-500">
                                            {{ number_format($tenant->students_count) }} {{ __('students') }} ·
                                            {{ number_format($tenant->users_count) }} {{ __('users') }} ·
                                            {{ number_format($tenant->branches_count) }} {{ __('branches') }}
                                        </td>
                                        <td class="text-end">
                                            <a href="{{ route('platform.tenants.show', $tenant) }}" class="btn btn-sm btn-outline-dark rounded-3">{{ __('Open') }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Tenants by plan') }}</h3>
                    <div class="space-y-3">
                        @forelse($byPlan as $planName => $count)
                            <div>
                                <div class="mb-1 flex items-center justify-between text-xs">
                                    <span class="font-semibold text-slate-600">{{ $planName }}</span>
                                    <span class="font-bold text-slate-800">{{ $count }}</span>
                                </div>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-indigo-500" style="width: {{ min(100, round($count / max(1, $byPlan->max()) * 100)) }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">{{ __('No subscriptions yet.') }}</p>
                        @endforelse
                    </div>

                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <h3 class="mb-2 text-sm font-bold text-slate-800">{{ __('Recent invoices') }}</h3>
                        <div class="space-y-2">
                            @forelse($recentInvoices as $invoice)
                                <a href="{{ route('platform.tenants.show', $invoice->institute_id) }}" class="flex items-center justify-between rounded-lg border border-slate-100 px-2.5 py-2 text-xs transition hover:bg-slate-50">
                                    <span class="min-w-0">
                                        <span class="block truncate font-semibold text-slate-700">{{ $invoice->number }}</span>
                                        <span class="block truncate text-[10px] text-slate-400">{{ $invoice->institute?->name }}</span>
                                    </span>
                                    <span class="ms-2 shrink-0 font-bold {{ $invoice->isPaid() ? 'text-emerald-600' : 'text-amber-600' }}">
                                        {{ $invoice->currency }} {{ number_format((float) $invoice->total, 0) }}
                                    </span>
                                </a>
                            @empty
                                <p class="text-xs text-slate-400">{{ __('No invoices yet.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
