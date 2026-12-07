<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Tenants') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Search every institute, inspect usage and control subscriptions.') }}</p>
            </div>
            @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.create'))
                <button type="button" class="btn btn-dark rounded-3" data-bs-toggle="modal" data-bs-target="#newTenantModal">
                    <i class="bi bi-plus-lg me-1"></i> {{ __('New tenant') }}
                </button>
            @endif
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

            <div class="mb-4 flex flex-wrap gap-2">
                @php($lifecyclePills = [
                    '' => ['label' => __('All'), 'count' => $counts['all']],
                    'active' => ['label' => __('Active tenants'), 'count' => $counts['active']],
                    'suspended' => ['label' => __('Suspended'), 'count' => $counts['suspended']],
                    'trashed' => ['label' => __('Deleted'), 'count' => $counts['trashed']],
                ])
                @foreach($lifecyclePills as $value => $pill)
                    <a href="{{ route('platform.tenants.index', array_filter(['lifecycle' => $value, 'q' => $search, 'subscription' => $status])) }}"
                       class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold transition {{ $lifecycle === $value ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100' }}">
                        {{ $pill['label'] }}
                        <span class="rounded-full bg-black/10 px-1.5 text-[10px]">{{ $pill['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <form method="GET" action="{{ route('platform.tenants.index') }}" class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[18rem] flex-1">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Search') }}</label>
                            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Name, code, email or mobile') }}"
                                   class="form-control rounded-xl border-slate-200 text-sm">
                        </div>
                        <div class="min-w-[10rem]">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Lifecycle') }}</label>
                            <select name="lifecycle" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any lifecycle') }}</option>
                                <option value="active" @selected($lifecycle === 'active')>{{ __('Active tenants') }}</option>
                                <option value="suspended" @selected($lifecycle === 'suspended')>{{ __('Suspended') }}</option>
                                <option value="trashed" @selected($lifecycle === 'trashed')>{{ __('Deleted') }}</option>
                            </select>
                        </div>
                        <div class="min-w-[10rem]">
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
                        @if($search !== '' || $status !== '' || $lifecycle !== '')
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
                                <tr class="{{ $tenant->trashed() ? 'opacity-60' : '' }}">
                                    <td>
                                        <div class="font-semibold text-slate-700">
                                            {{ $tenant->name }}
                                            @if($tenant->trashed())
                                                <span class="ms-1 inline-flex rounded-full bg-slate-200 px-2 py-0.5 text-[10px] font-bold uppercase text-slate-600">{{ __('Deleted') }}</span>
                                            @elseif($tenant->isSuspended())
                                                <span class="ms-1 inline-flex rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase text-rose-700">{{ __('Suspended') }}</span>
                                            @endif
                                        </div>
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

    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.create'))
        <div class="modal fade" id="newTenantModal" tabindex="-1" aria-labelledby="newTenantModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 rounded-4 shadow-lg">
                    <form method="POST" action="{{ route('platform.tenants.store') }}">
                        @csrf
                        <div class="modal-header border-0">
                            <div>
                                <h5 class="modal-title fw-bold" id="newTenantModalLabel">{{ __('New tenant') }}</h5>
                                <p class="mb-0 text-xs text-slate-500">{{ __('Provision a workspace, owner account, finance defaults and trial in one step.') }}</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                        </div>
                        <div class="modal-body">
                            @if($errors->any())
                                <div class="mb-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-800">
                                    <ul class="mb-0 list-disc ps-4">
                                        @foreach($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="institute_name">{{ __('Institute name') }}</label>
                                    <input id="institute_name" name="institute_name" value="{{ old('institute_name') }}" required class="form-control rounded-xl border-slate-200 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="institute_code">{{ __('Institute code') }}</label>
                                    <input id="institute_code" name="institute_code" value="{{ old('institute_code') }}" required class="form-control rounded-xl border-slate-200 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="mobile">{{ __('Mobile') }}</label>
                                    <input id="mobile" name="mobile" value="{{ old('mobile') }}" required class="form-control rounded-xl border-slate-200 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="email">{{ __('Email') }}</label>
                                    <input id="email" type="email" name="email" value="{{ old('email') }}" required class="form-control rounded-xl border-slate-200 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="admin_name">{{ __('Owner name') }}</label>
                                    <input id="admin_name" name="admin_name" value="{{ old('admin_name') }}" required class="form-control rounded-xl border-slate-200 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400" for="password">{{ __('Owner password') }}</label>
                                    <input id="password" type="password" name="password" class="form-control rounded-xl border-slate-200 text-sm" placeholder="{{ __('Leave blank to generate a random password') }}">
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer border-0">
                            <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                            <button type="submit" class="btn btn-dark rounded-3">
                                <i class="bi bi-plus-circle me-1"></i> {{ __('Create tenant') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @if($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modal = document.getElementById('newTenantModal');
                if (modal && window.bootstrap) {
                    new bootstrap.Modal(modal).show();
                }
            });
        </script>
    @endif
</x-app-layout>
