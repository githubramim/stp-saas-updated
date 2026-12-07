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

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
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

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Annual recurring revenue') }}</span>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-50 text-teal-600"><i class="bi bi-calendar-check"></i></span>
                    </div>
                    <div class="mt-2 text-2xl font-black text-teal-600">৳{{ number_format($stats['arr'], 0) }}</div>
                    <div class="mt-1 text-xs text-slate-400">{{ __('Monthly run rate × 12') }}</div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Churn rate (30 days)') }}</span>
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-fuchsia-50 text-fuchsia-600"><i class="bi bi-person-dash"></i></span>
                    </div>
                    <div class="mt-2 text-2xl font-black {{ $stats['churn_rate'] > 3 ? 'text-rose-600' : 'text-emerald-600' }}">{{ number_format($stats['churn_rate'], 1) }}%</div>
                    <div class="mt-1 text-xs text-slate-400">{{ $stats['churned'] }} {{ __('lost of') }} {{ $stats['churn_base'] }} {{ __('subscriptions') }}</div>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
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
                <div class="rounded-xl border border-slate-200 bg-white px-4 py-3">
                    <div class="flex items-center justify-between">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Open tickets') }}</div>
                        <a href="{{ route('platform.support.index') }}" class="text-[10px] font-bold text-indigo-600 hover:text-indigo-800">{{ __('View') }}</a>
                    </div>
                    <div class="text-xl font-black {{ $stats['open_tickets'] > 0 ? 'text-amber-600' : 'text-slate-800' }}">{{ number_format($stats['open_tickets']) }}</div>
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

            <div class="mt-6 grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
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
                                            {{ $row['ends_at']->format('d M Y') }}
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
                                    <span class="shrink-0 text-[11px] font-bold text-emerald-600">৳{{ number_format((float) ($center->collected_total ?? 0), 0) }}</span>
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

            <div class="mt-5 grid grid-cols-1 gap-5 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm lg:col-span-2">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800">{{ __('Open support tickets') }}</h3>
                            <p class="text-[11px] text-slate-400">{{ __('Tenant requests waiting for a platform reply.') }}</p>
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
                                    <th>{{ __('Updated') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentTickets as $ticket)
                                    <tr>
                                        <td>
                                            <a href="{{ route('platform.support.show', $ticket) }}" class="font-semibold text-slate-700 hover:text-indigo-600">{{ $ticket->subject }}</a>
                                            <div class="text-[11px] text-slate-400">{{ $ticket->categoryLabel() }}</div>
                                        </td>
                                        <td class="text-xs text-slate-500">{{ $ticket->institute?->name ?? '—' }}</td>
                                        <td>
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase
                                                {{ $ticket->priorityTone() === 'rose' ? 'bg-rose-50 text-rose-700' : ($ticket->priorityTone() === 'amber' ? 'bg-amber-50 text-amber-700' : ($ticket->priorityTone() === 'sky' ? 'bg-sky-50 text-sky-700' : 'bg-slate-100 text-slate-500')) }}">
                                                {{ $ticket->priorityLabel() }}
                                            </span>
                                        </td>
                                        <td class="text-[11px] text-slate-500">{{ ($ticket->last_reply_at ?? $ticket->created_at)?->diffForHumans() }}</td>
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

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-slate-800">{{ __('Server health & backups') }}</h3>
                        @php($healthTone = $serverHealth['status'] === 'ok' ? 'bg-emerald-50 text-emerald-700' : ($serverHealth['status'] === 'degraded' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700'))
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $healthTone }}">
                            <i class="bi bi-circle-fill text-[6px]"></i> {{ $serverHealth['status'] }}
                        </span>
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
                                    {{ \Illuminate\Support\Carbon::parse($latestBackup['modified_at'])->diffForHumans() }}
                                    · {{ number_format($latestBackup['bytes'] / 1024, 0) }} KB
                                </div>
                            </div>
                        @else
                            <p class="mt-2 text-[11px] font-medium text-amber-600">{{ __('No backups found yet. Check the ops:backup schedule.') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
