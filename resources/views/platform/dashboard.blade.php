<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Platform revenue dashboard') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Tenants, revenue, support and platform health in one place.') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('platform.tenants.index') }}" class="btn btn-outline-dark rounded-3">
                    <i class="bi bi-buildings me-1"></i> {{ __('Tenants') }}
                </a>
                @if($canSupport)
                    <a href="{{ route('platform.support.index') }}" class="btn btn-dark rounded-3">
                        <i class="bi bi-life-preserver me-1"></i> {{ __('Support inbox') }}
                    </a>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            @include('platform.partials.nav')

            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 xl:grid-cols-6">
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Tenants') }}</div>
                    <div class="mt-1 text-2xl font-black text-slate-800">{{ number_format($stats['tenants']) }}</div>
                    <div class="text-[11px] text-slate-400">+{{ number_format($stats['tenants_new']) }} {{ __('this month') }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Active') }}</div>
                    <div class="mt-1 text-2xl font-black text-emerald-600">{{ number_format($stats['active']) }}</div>
                    <div class="text-[11px] text-slate-400">{{ __('Paying subscriptions') }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('On trial') }}</div>
                    <div class="mt-1 text-2xl font-black text-sky-600">{{ number_format($stats['trialing']) }}</div>
                    <div class="text-[11px] text-slate-400">{{ __('Evaluating the platform') }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Needs attention') }}</div>
                    <div class="mt-1 text-2xl font-black {{ $stats['attention'] > 0 ? 'text-rose-600' : 'text-slate-800' }}">{{ number_format($stats['attention']) }}</div>
                    <div class="text-[11px] text-slate-400">{{ __('Past due / suspended / expired') }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Suspended tenants') }}</div>
                    <div class="mt-1 text-2xl font-black {{ $stats['suspended_tenants'] > 0 ? 'text-amber-600' : 'text-slate-800' }}">{{ number_format($stats['suspended_tenants']) }}</div>
                    <div class="text-[11px] text-slate-400">{{ __('Platform-level holds') }}</div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Unassigned') }}</div>
                    <div class="mt-1 text-2xl font-black {{ $stats['unassigned_tenants'] > 0 ? 'text-amber-600' : 'text-slate-800' }}">{{ number_format($stats['unassigned_tenants']) }}</div>
                    <div class="text-[11px] text-slate-400">{{ __('Tenants without a plan') }}</div>
                </div>
            </div>

            @if($canBilling && $billing)
                <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Monthly recurring revenue') }}</span>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><i class="bi bi-cash-stack"></i></span>
                        </div>
                        <div class="mt-2 text-2xl font-black text-emerald-600">৳{{ number_format($billing['mrr'], 0) }}</div>
                        <div class="mt-1 text-xs text-slate-400">{{ __('Normalised across monthly and annual plans') }}</div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Annual recurring revenue') }}</span>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600"><i class="bi bi-calendar-check"></i></span>
                        </div>
                        <div class="mt-2 text-2xl font-black text-teal-600">৳{{ number_format($billing['arr'], 0) }}</div>
                        <div class="mt-1 text-xs text-slate-400">{{ __('Monthly run rate × 12') }}</div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Collected this month') }}</span>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"><i class="bi bi-graph-up-arrow"></i></span>
                        </div>
                        <div class="mt-2 text-2xl font-black text-indigo-600">৳{{ number_format($billing['collected_this_month'], 0) }}</div>
                        <div class="mt-1 flex items-center gap-2 text-xs">
                            @if($billing['collected_delta'] !== null)
                                <span class="font-semibold {{ $billing['collected_delta'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $billing['collected_delta'] >= 0 ? '+' : '' }}{{ number_format($billing['collected_delta'], 1) }}%
                                </span>
                                <span class="text-slate-400">{{ __('vs last month') }}</span>
                            @else
                                <span class="text-slate-400">{{ now()->format('F Y') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Outstanding') }}</span>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><i class="bi bi-hourglass-split"></i></span>
                        </div>
                        <div class="mt-2 text-2xl font-black text-amber-600">৳{{ number_format($billing['outstanding'], 0) }}</div>
                        <div class="mt-1 text-xs text-slate-400">
                            {{ number_format($billing['outstanding_count']) }} {{ __('open invoices') }}
                            @if($billing['overdue_count'] > 0)
                                · <span class="font-semibold text-rose-600">{{ number_format($billing['overdue_count']) }} {{ __('overdue') }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Churn rate (30 days)') }}</span>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-fuchsia-50 text-fuchsia-600"><i class="bi bi-person-dash"></i></span>
                        </div>
                        <div class="mt-2 text-2xl font-black {{ $billing['churn_rate'] > 3 ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($billing['churn_rate'], 1) }}%</div>
                        <div class="mt-1 text-xs text-slate-400">{{ $billing['churned'] }} {{ __('lost of') }} {{ $billing['churn_base'] }} {{ __('subscriptions') }}</div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Renewals in 14 days') }}</span>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600"><i class="bi bi-arrow-repeat"></i></span>
                        </div>
                        <div class="mt-2 text-2xl font-black text-sky-700">{{ number_format($billing['renewals_14d']) }}</div>
                        <div class="mt-1 text-xs text-slate-400">{{ __('Active plans nearing period end') }}</div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Overdue invoices') }}</span>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600"><i class="bi bi-exclamation-octagon"></i></span>
                        </div>
                        <div class="mt-2 text-2xl font-black {{ $billing['overdue_count'] > 0 ? 'text-rose-600' : 'text-slate-800' }}">৳{{ number_format($billing['overdue_amount'], 0) }}</div>
                        <div class="mt-1 text-xs text-slate-400">{{ number_format($billing['overdue_count']) }} {{ __('invoice(s) past due date') }}</div>
                    </div>
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Last month collected') }}</span>
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600"><i class="bi bi-calendar2-week"></i></span>
                        </div>
                        <div class="mt-2 text-2xl font-black text-slate-800">৳{{ number_format($billing['collected_last_month'], 0) }}</div>
                        <div class="mt-1 text-xs text-slate-400">{{ $today->copy()->subMonthNoOverflow()->format('F Y') }}</div>
                    </div>
                </div>
            @endif
            <div class="mt-6 grid grid-cols-1 gap-5 xl:grid-cols-3">
                <div class="xl:col-span-2 rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">{{ __('Newest tenants') }}</h3>
                            <p class="text-[11px] text-slate-400">{{ __('Recent onboarding and workspace ownership.') }}</p>
                        </div>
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
                                            <div class="text-[11px] text-slate-400">{{ $tenant->code }} · {{ $tenant->owner?->email ?? '—' }}</div>
                                        </td>
                                        <td class="text-sm">{{ $tenant->subscription?->plan?->name ?? __('No plan') }}</td>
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
                    @if($canBilling)
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Revenue by plan') }}</h3>
                        <div class="space-y-3">
                            @forelse($billing['mrr_by_plan'] as $planName => $amount)
                                <div>
                                    <div class="mb-1 flex items-center justify-between text-xs">
                                        <span class="font-semibold text-slate-600">{{ $planName }}</span>
                                        <span class="font-bold text-slate-800">৳{{ number_format($amount, 0) }}</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, round($amount / max(1, (float) $billing['mrr_by_plan']->max()) * 100)) }}%"></div>
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-400">{{ __('No active subscriptions yet.') }}</p>
                            @endforelse
                        </div>

                        <div class="mt-5 border-t border-slate-100 pt-4">
                            <h3 class="mb-2 text-sm font-bold text-slate-800">{{ __('Active tenants by plan') }}</h3>
                            <div class="space-y-2">
                                @foreach($byPlan as $planName => $count)
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="text-slate-500">{{ $planName }}</span>
                                        <span class="font-semibold text-slate-700">{{ $count }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <h3 class="mb-2 text-sm font-bold text-slate-800">{{ __('Revenue metrics') }}</h3>
                        <p class="text-xs leading-relaxed text-slate-500">{{ __('Billing metrics are hidden for your platform role. You can still manage tenants, support and communication from this console.') }}</p>
                    @endif
                </div>
            </div>

            @if($canBilling)
                <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">{{ __('Collections trend') }}</h3>
                            <p class="text-[11px] text-slate-400">{{ __('Paid platform invoices by month (last 6 months, Asia/Dhaka).') }}</p>
                        </div>
                        <span class="text-xs font-semibold text-slate-500">{{ __('BDT') }}</span>
                    </div>
                    @php($maxTrend = max(1, collect($revenueTrend)->max('value')))
                    <div class="grid grid-cols-6 gap-3">
                        @foreach($revenueTrend as $point)
                            <div class="flex flex-col items-center gap-2">
                                <div class="flex h-40 w-full items-end rounded-xl bg-slate-50 px-2 py-2">
                                    <div class="w-full rounded-lg bg-indigo-500" style="height: {{ max(6, round(($point['value'] / $maxTrend) * 100)) }}%" title="৳{{ number_format($point['value'], 0) }}"></div>
                                </div>
                                <div class="text-[11px] font-semibold text-slate-500">{{ $point['label'] }}</div>
                                <div class="text-[10px] text-slate-400">৳{{ number_format($point['value'], 0) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
                <div class="xl:col-span-2 rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">{{ __('Subscription expiry alerts') }}</h3>
                            <p class="text-[11px] text-slate-400">{{ __('Trials and paid periods ending in the next 14 days.') }}</p>
                        </div>
                        <a href="{{ route('platform.tenants.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('All tenants') }} →</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Tenant') }}</th>
                                    <th>{{ __('Plan') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Ends') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($expiringSoon as $row)
                                    @php($subscription = $row['subscription'])
                                    <tr>
                                        <td>
                                            <div class="font-semibold text-slate-700">{{ $subscription->institute?->name ?? '—' }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $subscription->institute?->code }}</div>
                                        </td>
                                        <td class="text-sm">{{ $subscription->plan?->name ?? '—' }}</td>
                                        <td>
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase
                                                {{ $subscription->statusTone() === 'emerald' ? 'bg-emerald-50 text-emerald-700' : ($subscription->statusTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($subscription->statusTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">
                                                {{ $subscription->statusLabel() }}
                                            </span>
                                        </td>
                                        <td class="text-xs text-slate-600">
                                            {{ $row['ends_at']->timezone(config('app.display_timezone', 'Asia/Dhaka'))->format('d M Y') }}
                                            <div class="text-[10px] font-semibold {{ $row['ends_at']->lessThanOrEqualTo(now()->addDays(3)) ? 'text-rose-600' : 'text-amber-600' }}">
                                                {{ $row['ends_at']->diffForHumans() }}
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            @if($subscription->institute)
                                                <a href="{{ route('platform.tenants.show', $subscription->institute) }}" class="btn btn-sm btn-outline-dark rounded-3">{{ __('Manage') }}</a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 text-center text-sm text-slate-400">{{ __('No subscriptions expire in the next two weeks.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-800">{{ __('Top performing centers') }}</h3>
                        <i class="bi bi-trophy text-amber-500"></i>
                    </div>
                    <div class="space-y-3">
                        @forelse($topCenters as $index => $center)
                            <div class="rounded-xl border border-slate-100 px-3 py-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[11px] font-black text-slate-600">{{ $index + 1 }}</span>
                                        <a href="{{ route('platform.tenants.show', $center) }}" class="truncate text-sm font-semibold text-slate-700 hover:text-indigo-600">{{ $center->name }}</a>
                                    </div>
                                    @if($canBilling)
                                        <span class="shrink-0 text-[11px] font-bold text-emerald-600">৳{{ number_format((float) ($center->collected_total ?? 0), 0) }}</span>
                                    @endif
                                </div>
                                <div class="mt-1 flex items-center justify-between text-[10px] text-slate-400">
                                    <span>{{ number_format($center->students_count) }} {{ __('students') }} · {{ number_format($center->branches_count) }} {{ __('branches') }}</span>
                                    <span>{{ $center->subscription?->plan?->name ?? __('No plan') }}</span>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">{{ __('No tenant activity yet.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
                <div class="{{ $canSupport ? 'xl:col-span-2' : 'xl:col-span-3' }} rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">{{ __('Recent invoices') }}</h3>
                            <p class="text-[11px] text-slate-400">{{ __('Latest platform billing activity.') }}</p>
                        </div>
                        @if($canBilling)
                            <a href="{{ route('platform.invoices.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('All invoices') }} →</a>
                        @endif
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>{{ __('Invoice') }}</th>
                                    <th>{{ __('Tenant') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Due') }}</th>
                                    <th class="text-end">{{ __('Amount') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentInvoices as $invoice)
                                    <tr>
                                        <td>
                                            <div class="font-semibold text-slate-700">{{ $invoice->number }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $invoice->plan?->name ?? '—' }}</div>
                                        </td>
                                        <td class="text-sm text-slate-600">{{ $invoice->institute?->name ?? '—' }}</td>
                                        <td>
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $invoice->isPaid() ? 'bg-emerald-50 text-emerald-700' : ($invoice->isOverdue() ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                                {{ $invoice->statusLabel() }}
                                            </span>
                                        </td>
                                        <td class="text-xs text-slate-500">{{ $invoice->due_at?->timezone(config('app.display_timezone', 'Asia/Dhaka'))->format('d M Y') ?? '—' }}</td>
                                        <td class="text-end font-semibold {{ $invoice->isPaid() ? 'text-emerald-600' : 'text-slate-700' }}">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 0) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 text-center text-sm text-slate-400">{{ $canBilling ? __('No invoices yet.') : __('Billing details are not available for your role.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if($canSupport && $supportMetrics)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-3 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">{{ __('Support SLA') }}</h3>
                                <p class="text-[11px] text-slate-400">{{ __('First response target: :hours hrs', ['hours' => $supportMetrics['first_response_hours']]) }}</p>
                            </div>
                            <a href="{{ route('platform.support.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Inbox') }} →</a>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm">
                                <span class="text-slate-500">{{ __('Open tickets') }}</span>
                                <span class="font-bold text-slate-800">{{ number_format($supportMetrics['open']) }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm">
                                <span class="text-slate-500">{{ __('Unassigned') }}</span>
                                <span class="font-bold {{ $supportMetrics['unassigned'] > 0 ? 'text-amber-600' : 'text-slate-800' }}">{{ number_format($supportMetrics['unassigned']) }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm">
                                <span class="text-slate-500">{{ __('Awaiting first response') }}</span>
                                <span class="font-bold {{ $supportMetrics['awaiting_first_response'] > 0 ? 'text-amber-600' : 'text-slate-800' }}">{{ number_format($supportMetrics['awaiting_first_response']) }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm">
                                <span class="text-slate-500">{{ __('First response overdue') }}</span>
                                <span class="font-bold {{ $supportMetrics['overdue_first_response'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($supportMetrics['overdue_first_response']) }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm">
                                <span class="text-slate-500">{{ __('Resolution overdue') }}</span>
                                <span class="font-bold {{ $supportMetrics['resolution_overdue'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($supportMetrics['resolution_overdue']) }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm">
                                <span class="text-slate-500">{{ __('Avg. first response (30d)') }}</span>
                                <span class="font-bold text-slate-800">{{ $supportMetrics['avg_first_response_hours'] !== null ? number_format($supportMetrics['avg_first_response_hours'], 1).'h' : '—' }}</span>
                            </div>
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm">
                                <span class="text-slate-500">{{ __('Resolved (30d)') }}</span>
                                <span class="font-bold text-emerald-600">{{ number_format($supportMetrics['resolved_30d']) }}</span>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
            @if($canSupport)
                <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
                    <div class="xl:col-span-2 rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">{{ __('Open support tickets') }}</h3>
                                <p class="text-[11px] text-slate-400">{{ __('Tenant requests waiting for a platform response.') }}</p>
                            </div>
                            <a href="{{ route('platform.support.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Open inbox') }} →</a>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="table mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Subject') }}</th>
                                        <th>{{ __('Tenant') }}</th>
                                        <th>{{ __('Priority') }}</th>
                                        <th>{{ __('SLA') }}</th>
                                        <th class="text-end">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentTickets as $ticket)
                                        <tr>
                                            <td>
                                                <a href="{{ route('platform.support.show', $ticket) }}" class="font-semibold text-slate-700 hover:text-indigo-600">{{ $ticket->subject }}</a>
                                                <div class="text-[11px] text-slate-400">{{ $ticket->categoryLabel() }} · {{ ($ticket->last_reply_at ?? $ticket->created_at)?->diffForHumans() }}</div>
                                            </td>
                                            <td class="text-xs text-slate-500">{{ $ticket->institute?->name ?? '—' }}</td>
                                            <td>
                                                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $ticket->priorityTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($ticket->priorityTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->priorityTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">{{ $ticket->priorityLabel() }}</span>
                                            </td>
                                            <td>
                                                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $ticket->slaTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($ticket->slaTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->slaTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-emerald-50 text-emerald-700')) }}">{{ __($ticket->slaLabel()) }}</span>
                                            </td>
                                            <td class="text-end">
                                                <a href="{{ route('platform.support.show', $ticket) }}" class="btn btn-sm btn-outline-dark rounded-3">{{ __('Reply') }}</a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="py-8 text-center text-sm text-slate-400">{{ __('No open support tickets. Nice work!') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="space-y-5">
                        @if($canDemoRequests && $demoRequests)
                            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="mb-3 flex items-center justify-between">
                                    <div>
                                        <h3 class="text-sm font-bold text-slate-800">{{ __('Demo requests') }}</h3>
                                        <p class="text-[11px] text-slate-400">{{ number_format($demoRequests['new']) }} {{ __('new') }}</p>
                                    </div>
                                    <a href="{{ route('platform.demo-requests.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('View') }} →</a>
                                </div>
                                <div class="space-y-2">
                                    @forelse($demoRequests['recent'] as $demo)
                                        <div class="rounded-lg border border-slate-100 px-3 py-2">
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="min-w-0 truncate text-sm font-semibold text-slate-700">{{ $demo->institute_name }}</div>
                                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $demo->status === 'new' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500' }}">{{ $demo->status }}</span>
                                            </div>
                                            <div class="text-[11px] text-slate-400">{{ $demo->name }} · {{ $demo->created_at?->diffForHumans() }}</div>
                                        </div>
                                    @empty
                                        <p class="text-xs text-slate-400">{{ __('No demo requests yet.') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        @endif

                        @if($canAudit)
                            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                                <div class="mb-3 flex items-center justify-between">
                                    <h3 class="text-sm font-bold text-slate-800">{{ __('Recent platform activity') }}</h3>
                                    <a href="{{ route('platform.audit.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Audit log') }} →</a>
                                </div>
                                <div class="space-y-2">
                                    @forelse($activity as $log)
                                        <div class="rounded-lg border border-slate-100 px-3 py-2">
                                            <div class="text-xs font-semibold text-slate-700">{{ $log->actionLabel() }}</div>
                                            <div class="mt-0.5 text-[11px] text-slate-400">
                                                {{ $log->actor_name ?? $log->actor_email ?? __('System') }}
                                                @if($log->institute) · {{ $log->institute->name }} @endif
                                                · {{ $log->created_at?->diffForHumans() }}
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-xs text-slate-400">{{ __('No platform activity yet.') }}</p>
                                    @endforelse
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            <div class="mt-5 grid grid-cols-1 gap-5 xl:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-1">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-800">{{ __('Server health & backups') }}</h3>
                        <div class="flex items-center gap-2">
                            @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.health.view'))
                                <a href="{{ route('platform.health.index') }}" class="text-[11px] font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Open') }}</a>
                            @endif
                            @php($healthTone = $serverHealth['status'] === 'ok' ? 'bg-emerald-50 text-emerald-700' : ($serverHealth['status'] === 'degraded' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700'))
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $healthTone }}">
                                <i class="bi bi-circle-fill text-[6px]"></i> {{ $serverHealth['status'] }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        @foreach($serverHealth['checks'] as $name => $check)
                            <div class="flex items-start justify-between gap-2 rounded-lg border border-slate-100 px-2.5 py-1.5 text-xs">
                                <span class="font-semibold capitalize text-slate-600">{{ str_replace('_', ' ', $name) }}</span>
                                <span class="text-end text-[10px] {{ $check['status'] === 'ok' ? 'text-emerald-600' : ($check['status'] === 'warning' ? 'text-amber-600' : 'text-rose-600') }}">
                                    {{ $check['detail'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4 border-t border-slate-100 pt-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Database backups') }}</span>
                            <span class="text-[11px] font-semibold text-slate-500">{{ $backupFiles->count() }} {{ __('archives') }}</span>
                        </div>
                        @php($latestBackup = $backupFiles->first())
                        @if($latestBackup)
                            <div class="mt-2 rounded-lg bg-slate-50 px-2.5 py-2 text-xs">
                                <div class="truncate font-mono text-[10px] text-slate-500">{{ basename($latestBackup['path']) }}</div>
                                <div class="mt-0.5 text-[10px] text-slate-400">
                                    {{ \Illuminate\Support\Carbon::parse($latestBackup['modified_at'])->timezone(config('app.display_timezone', 'Asia/Dhaka'))->diffForHumans() }}
                                    · {{ number_format($latestBackup['bytes'] / 1024, 0) }} KB
                                </div>
                            </div>
                        @else
                            <p class="mt-2 text-[11px] font-medium text-amber-600">{{ __('No backups found yet. Check the ops:backup schedule.') }}</p>
                        @endif
                    </div>
                </div>

                @if($canDemoRequests && $demoRequests && ! $canSupport)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-3 flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">{{ __('Demo requests') }}</h3>
                                <p class="text-[11px] text-slate-400">{{ number_format($demoRequests['new']) }} {{ __('new') }}</p>
                            </div>
                            <a href="{{ route('platform.demo-requests.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('View') }} →</a>
                        </div>
                        <div class="space-y-2">
                            @forelse($demoRequests['recent'] as $demo)
                                <div class="rounded-lg border border-slate-100 px-3 py-2">
                                    <div class="text-sm font-semibold text-slate-700">{{ $demo->institute_name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $demo->name }} · {{ $demo->created_at?->diffForHumans() }}</div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-400">{{ __('No demo requests yet.') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif

                @if($canAudit && ! $canSupport)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-800">{{ __('Recent platform activity') }}</h3>
                            <a href="{{ route('platform.audit.index') }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Audit log') }} →</a>
                        </div>
                        <div class="space-y-2">
                            @forelse($activity as $log)
                                <div class="rounded-lg border border-slate-100 px-3 py-2">
                                    <div class="text-xs font-semibold text-slate-700">{{ $log->actionLabel() }}</div>
                                    <div class="mt-0.5 text-[11px] text-slate-400">{{ $log->actor_name ?? $log->actor_email ?? __('System') }} · {{ $log->created_at?->diffForHumans() }}</div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-400">{{ __('No platform activity yet.') }}</p>
                            @endforelse
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
