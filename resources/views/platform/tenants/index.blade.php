<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Tenants') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Search every institute, inspect usage and control subscriptions.') }}</p>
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

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <form method="GET" action="{{ route('platform.tenants.index') }}" class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[18rem] flex-1">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Search') }}</label>
                            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Name, code, email or mobile') }}"
                                   class="form-control rounded-xl border-slate-200 text-sm">
                        </div>
                        <div class="min-w-[12rem]">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Subscription') }}</label>
                            <select name="subscription" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any status') }}</option>
                                @foreach(['trialing' => __('Trial'), 'active' => __('Active'), 'past_due' => __('Past due'), 'suspended' => __('Suspended'), 'expired' => __('Expired'), 'cancelled' => __('Cancelled')] as $value => $label)
                                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-3">
                            <i class="bi bi-search me-1"></i> {{ __('Filter') }}
                        </button>
                        @if($search !== '' || $status !== '')
                            <a href="{{ route('platform.tenants.index') }}" class="btn btn-outline-secondary rounded-3">{{ __('Reset') }}</a>
                        @endif
                        <span class="ms-auto text-xs font-semibold text-slate-400">{{ $tenants->total() }} {{ __('tenants') }}</span>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('Tenant') }}</th>
                                <th>{{ __('Owner') }}</th>
                                <th>{{ __('Plan') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Usage') }}</th>
                                <th>{{ __('Period ends') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($tenants as $tenant)
                                <tr>
                                    <td>
                                        <div class="font-semibold text-slate-700">{{ $tenant->name }}</div>
                                        <div class="text-[11px] text-slate-400">{{ $tenant->code }} · {{ $tenant->email }}</div>
                                    </td>
                                    <td class="text-xs text-slate-500">
                                        {{ $tenant->owner?->name ?? '—' }}
                                        <div class="text-[11px] text-slate-400">{{ $tenant->owner?->email }}</div>
                                    </td>
                                    <td class="text-sm">{{ $tenant->subscription?->plan?->name ?? '—' }}</td>
                                    <td>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase
                                            {{ $tenant->subscription?->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($tenant->subscription?->status === 'trialing' ? 'bg-sky-50 text-sky-700' : ($tenant->subscription?->status === 'past_due' ? 'bg-amber-50 text-amber-700' : 'bg-rose-50 text-rose-700')) }}">
                                            {{ $tenant->subscription?->statusLabel() ?? __('None') }}
                                        </span>
                                    </td>
                                    <td class="text-[11px] leading-relaxed text-slate-500">
                                        <div>{{ number_format($tenant->students_count) }} {{ __('students') }}</div>
                                        <div>{{ number_format($tenant->users_count) }} {{ __('users') }} · {{ number_format($tenant->branches_count) }} {{ __('branches') }}</div>
                                    </td>
                                    <td class="text-xs text-slate-500">{{ $tenant->subscription?->current_period_end?->format('d M Y') ?? '—' }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('platform.tenants.show', $tenant) }}" class="btn btn-sm btn-outline-dark rounded-3">
                                            <i class="bi bi-arrow-right"></i> {{ __('Manage') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-sm text-slate-400">{{ __('No tenants match this filter.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($tenants->hasPages())
                    <div class="border-t border-slate-100 px-5 py-3">
                        {{ $tenants->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
