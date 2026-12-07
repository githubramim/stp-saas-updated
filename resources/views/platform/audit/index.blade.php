@php
    $categoryLabels = [];
    foreach ($categories as $key => $meta) {
        $categoryLabels[$key] = __($meta['label'] ?? $key);
    }

    $retention = static function (int $days): string {
        return $days === 0 ? __('Forever') : trans_choice(':count day|:count days', $days, ['count' => $days]);
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Audit & security') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Every privileged platform action is recorded here. Use the filters to investigate an incident or review changes.') }}</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-bold text-emerald-700">
                <i class="bi bi-lock-fill"></i> {{ __('Append-only') }}
            </span>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            @include('platform.partials.nav')

            @if($errors->any())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Audit events today') }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-800">{{ number_format($summary['events_today']) }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Failed sign-ins (7 days)') }}</div>
                    <div class="mt-1 text-2xl font-bold {{ $summary['failed_auth_7d'] > 0 ? 'text-rose-600' : 'text-slate-800' }}">{{ number_format($summary['failed_auth_7d']) }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Platform operators') }}</div>
                    <div class="mt-1 text-2xl font-bold text-slate-800">{{ number_format($summary['active_operators']) }}<span class="text-sm font-semibold text-slate-400"> / {{ number_format($summary['total_operators']) }}</span></div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Suspended operators') }}</div>
                    <div class="mt-1 text-2xl font-bold {{ $summary['suspended_operators'] > 0 ? 'text-amber-600' : 'text-slate-800' }}">{{ number_format($summary['suspended_operators']) }}</div>
                </div>
            </div>

            <div class="mb-5 grid grid-cols-1 gap-3 lg:grid-cols-3">
                <div class="rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs text-indigo-800">
                    <div class="flex items-center gap-2 font-bold">
                        <i class="bi bi-shield-lock"></i> {{ __('Two-factor enforcement') }}
                    </div>
                    <div class="mt-1">{{ $summary['two_factor_enabled'] ? __('Enforced for all platform operators and administrators.') : __('Disabled in configuration.') }}</div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-slate-800">
                        <i class="bi bi-clock-history"></i> {{ __('Retention windows') }}
                    </div>
                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1">
                        <span>{{ __('Tenant audit') }}: <strong>{{ $retention($summary['tenant_retention_days']) }}</strong></span>
                        <span>{{ __('Platform audit') }}: <strong>{{ $retention($summary['platform_retention_days']) }}</strong></span>
                    </div>
                    <div class="mt-1 text-[11px] text-slate-400">
                        {{ __('Last prune') }}: {{ $summary['last_pruned_at'] ? \App\Support\DisplayTime::format($summary['last_pruned_at']) : __('Never') }}
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs text-slate-600 shadow-sm">
                    <div class="flex items-center gap-2 font-bold text-slate-800">
                        <i class="bi bi-database-lock"></i> {{ __('Integrity') }}
                    </div>
                    <div class="mt-1">{{ __('Audit rows are append-only and cannot be edited or deleted from the console.') }}</div>
                    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.settings.manage'))
                        <a href="{{ route('platform.settings.index') }}" class="mt-2 inline-flex items-center gap-1 font-semibold text-indigo-600 hover:text-indigo-800">
                            <i class="bi bi-sliders"></i> {{ __('Retention settings') }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <form method="GET" action="{{ route('platform.audit.index') }}" class="grid grid-cols-1 gap-3 md:grid-cols-6">
                        <div class="md:col-span-2">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Search') }}</label>
                            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ __('Action, actor, tenant, IP or target') }}"
                                   class="form-control rounded-xl border-slate-200 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Category') }}</label>
                            <select name="category" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any category') }}</option>
                                @foreach($categoryLabels as $key => $label)
                                    <option value="{{ $key }}" @selected($filters['category'] === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Actor') }}</label>
                            <select name="actor" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any operator') }}</option>
                                @foreach($actors as $actor)
                                    <option value="{{ $actor->id }}" @selected((string) $filters['actor'] === (string) $actor->id)>{{ $actor->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Tenant') }}</label>
                            <select name="tenant" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any tenant') }}</option>
                                @foreach($tenants as $tenant)
                                    <option value="{{ $tenant->id }}" @selected((string) $filters['tenant'] === (string) $tenant->id)>{{ $tenant->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('From') }}</label>
                                <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control rounded-xl border-slate-200 text-sm">
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('To') }}</label>
                                <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control rounded-xl border-slate-200 text-sm">
                            </div>
                        </div>
                        <div class="flex items-end gap-2 md:col-span-6">
                            <button type="submit" class="btn btn-dark rounded-3">
                                <i class="bi bi-search me-1"></i> {{ __('Filter') }}
                            </button>
                            @if($filters['q'] !== '' || $filters['category'] !== '' || $filters['actor'] !== '' || $filters['tenant'] !== '' || $filters['from'] !== '' || $filters['to'] !== '')
                                <a href="{{ route('platform.audit.index') }}" class="btn btn-outline-secondary rounded-3">{{ __('Reset') }}</a>
                            @endif
                            <span class="ms-auto text-xs font-semibold text-slate-400">{{ $logs->total() }} {{ __('events') }}</span>
                        </div>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('Time') }}</th>
                                <th>{{ __('Event') }}</th>
                                <th>{{ __('Category') }}</th>
                                <th>{{ __('Actor') }}</th>
                                <th>{{ __('Tenant') }}</th>
                                <th>{{ __('IP address') }}</th>
                                <th class="text-end">{{ __('Details') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($logs as $log)
                                @php($category = $log->category())
                                <tr>
                                    <td class="whitespace-nowrap text-xs text-slate-500">{{ \App\Support\DisplayTime::format($log->created_at) }}</td>
                                    <td>
                                        <div class="font-semibold text-slate-700">{{ __($log->actionLabel()) }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $log->action }}</div>
                                    </td>
                                    <td>
                                        <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2 py-0.5 text-[10px] font-bold text-slate-600">
                                            <i class="bi {{ $categories[$category]['icon'] ?? 'bi-activity' }}"></i>
                                            {{ $categoryLabels[$category] ?? __('Other') }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="text-xs font-semibold text-slate-700">{{ $log->actor_name ?: __('System') }}</div>
                                        <div class="text-[10px] text-slate-400">{{ $log->actor_email ?: '—' }}</div>
                                    </td>
                                    <td class="text-xs text-slate-600">
                                        {{ $log->institute?->name ?? ($log->institute_id ? '#'.$log->institute_id : '—') }}
                                    </td>
                                    <td class="text-xs text-slate-500">{{ $log->ip_address ?: '—' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('platform.audit.show', $log) }}" class="btn btn-sm btn-outline-dark rounded-3">
                                            <i class="bi bi-eye me-1"></i> {{ __('View') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-sm text-slate-400">
                                        <i class="bi bi-inbox me-1"></i> {{ __('No audit events match these filters.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($logs->hasPages())
                    <div class="border-t border-slate-100 px-5 py-3">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
