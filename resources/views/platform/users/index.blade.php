@php
    $canManage = \App\Support\PlatformPermissions::allows(auth()->user(), 'platform.users.manage');
    $roleKeys = array_keys($roleOptions);
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Platform users & access') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Invite platform operators, assign roles and control console access.') }}</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-[11px] font-bold text-amber-700">
                <i class="bi bi-shield-check"></i> {{ trans_choice(':count active owner|:count active owners', $activeOwnerCount, ['count' => $activeOwnerCount]) }}
            </span>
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

            @if($canManage)
                <details class="mb-5 rounded-2xl border border-slate-200 bg-white shadow-sm">
                    <summary class="flex cursor-pointer items-center justify-between px-5 py-4 text-sm font-bold text-slate-800">
                        <span><i class="bi bi-person-plus me-1 text-indigo-500"></i> {{ __('Invite a platform operator') }}</span>
                        <i class="bi bi-chevron-down text-xs text-slate-400"></i>
                    </summary>
                    <form method="POST" action="{{ route('platform.users.store') }}" class="border-t border-slate-100 px-5 py-4">
                        @csrf
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                            <div>
                                <label class="form-label text-xs font-semibold text-slate-600">{{ __('Name') }}</label>
                                <input type="text" name="name" value="{{ old('name') }}" required maxlength="255" class="form-control">
                            </div>
                            <div>
                                <label class="form-label text-xs font-semibold text-slate-600">{{ __('Email') }}</label>
                                <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" class="form-control">
                            </div>
                            <div>
                                <label class="form-label text-xs font-semibold text-slate-600">{{ __('Phone') }}</label>
                                <input type="text" name="phone" value="{{ old('phone') }}" maxlength="30" class="form-control">
                            </div>
                            <div>
                                <label class="form-label text-xs font-semibold text-slate-600">{{ __('Platform role') }}</label>
                                <select name="role" class="form-select">
                                    @foreach($roleKeys as $roleKey)
                                        <option value="{{ $roleKey }}" @selected(old('role', 'support') === $roleKey)>{{ __(ucfirst($roleKey)) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <p class="mt-2 text-[11px] text-slate-400">
                            <i class="bi bi-envelope me-1"></i>
                            {{ __('The operator receives a password setup link by email. Console access starts immediately.') }}
                        </p>
                        <button type="submit" class="btn btn-dark rounded-3 mt-3">
                            <i class="bi bi-send me-1"></i> {{ __('Send invitation') }}
                        </button>
                    </form>
                </details>
            @endif

            <div class="mb-4 flex flex-wrap items-center gap-2">
                @foreach([
                    'all' => __('All operators'),
                    'active' => __('Active'),
                    'suspended' => __('Suspended'),
                ] as $key => $label)
                    <a href="{{ route('platform.users.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search, 'role' => $role])) }}"
                       class="rounded-xl px-3 py-2 text-xs font-bold transition {{ ($status === $key || ($key === 'all' && $status === '')) ? 'bg-slate-900 text-white' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-100' }}">
                        {{ $label }}
                        <span class="ms-1 opacity-70">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                @endforeach

                <form method="GET" action="{{ route('platform.users.index') }}" class="ms-auto flex flex-wrap items-end gap-2">
                    <div>
                        <label class="form-label text-[11px] font-semibold text-slate-500">{{ __('Search') }}</label>
                        <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Name, email or phone') }}" class="form-control form-control-sm">
                    </div>
                    <div>
                        <label class="form-label text-[11px] font-semibold text-slate-500">{{ __('Role') }}</label>
                        <select name="role" class="form-select form-select-sm">
                            <option value="">{{ __('Any role') }}</option>
                            @foreach($roleKeys as $roleKey)
                                <option value="{{ $roleKey }}" @selected($role === $roleKey)>{{ __(ucfirst($roleKey)) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-dark rounded-3">{{ __('Filter') }}</button>
                    @if($search !== '' || $role !== '' || $status !== '')
                        <a href="{{ route('platform.users.index') }}" class="btn btn-sm btn-outline-secondary rounded-3">{{ __('Reset') }}</a>
                    @endif
                </form>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-start">{{ __('Operator') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('Role') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('Access') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('Two-factor') }}</th>
                                <th class="px-4 py-3 text-start">{{ __('Last sign-in') }}</th>
                                <th class="px-4 py-3 text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($operators as $operator)
                                @php
                                    $isSelf = (int) $operator->id === (int) $actor->id;
                                    $isSuspended = ($operator->platform_status ?? 'active') === 'suspended';
                                    $twoFactorRequired = \App\Support\TwoFactor::isRequiredFor($operator);
                                @endphp
                                <tr class="align-top hover:bg-slate-50/70">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-800">
                                            {{ $operator->name }}
                                            @if($isSelf)
                                                <span class="ms-1 rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase text-indigo-600">{{ __('You') }}</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500">{{ $operator->email }}</div>
                                        <div class="mt-0.5 text-[11px] text-slate-400">
                                            @if($operator->invited_at)
                                                {{ __('Invited') }} {{ \App\Support\DisplayTime::date($operator->invited_at) }}
                                            @else
                                                {{ __('Founding operator') }}
                                            @endif
                                            @if($operator->platformInviter)
                                                · {{ __('by :name', ['name' => $operator->platformInviter->name]) }}
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($canManage && ! $isSelf)
                                            <form method="POST" action="{{ route('platform.users.role', $operator) }}" class="flex items-center gap-1.5">
                                                @csrf
                                                @method('PUT')
                                                <select name="role" class="form-select form-select-sm w-auto">
                                                    @foreach($roleKeys as $roleKey)
                                                        <option value="{{ $roleKey }}" @selected($operator->platformRole() === $roleKey)>{{ __(ucfirst($roleKey)) }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="btn btn-sm btn-outline-dark rounded-3">{{ __('Save') }}</button>
                                            </form>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold uppercase text-slate-600">{{ __(ucfirst((string) $operator->platformRole())) }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold {{ $isSuspended ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                                            <i class="bi {{ $isSuspended ? 'bi-slash-circle' : 'bi-check-circle' }}"></i>
                                            {{ $isSuspended ? __('Suspended') : __('Active') }}
                                        </span>
                                        @if($isSuspended && $operator->platform_suspended_reason)
                                            <div class="mt-1 max-w-[180px] text-[11px] text-slate-400">{{ $operator->platform_suspended_reason }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs">
                                        <div class="{{ $twoFactorRequired ? 'font-semibold text-emerald-700' : 'text-slate-500' }}">
                                            <i class="bi bi-shield-lock me-1"></i>
                                            {{ $twoFactorRequired ? __('Enforced') : __('Not enforced') }}
                                        </div>
                                        <div class="text-[11px] {{ $operator->email_verified_at ? 'text-slate-400' : 'text-amber-600' }}">
                                            {{ $operator->email_verified_at ? __('Email verified') : __('Email pending') }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-500">
                                        {{ $operator->last_login_at ? \App\Support\DisplayTime::format($operator->last_login_at) : __('Never') }}
                                    </td>
                                    <td class="px-4 py-3 text-end">
                                        @if($canManage)
                                            <div class="flex flex-wrap justify-end gap-1.5">
                                                @if(! $isSelf)
                                                    <form method="POST" action="{{ route('platform.users.status', $operator) }}"
                                                          onsubmit="return confirm('{{ $isSuspended ? __('Restore console access for this operator?') : __('Suspend console access for this operator?') }}')">
                                                        @csrf
                                                        <input type="hidden" name="status" value="{{ $isSuspended ? 'active' : 'suspended' }}">
                                                        @if($isSuspended)
                                                            <input type="hidden" name="reason" value="">
                                                        @endif
                                                        <button type="submit" class="btn btn-sm rounded-3 {{ $isSuspended ? 'btn-outline-success' : 'btn-outline-danger' }}">
                                                            {{ $isSuspended ? __('Restore') : __('Suspend') }}
                                                        </button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('platform.users.invite', $operator) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3" title="{{ __('Re-send the password setup email') }}">
                                                        <i class="bi bi-envelope-arrow-up"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-[11px] text-slate-400">{{ __('Read only') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-400">
                                        <i class="bi bi-people me-1"></i> {{ __('No platform operators match these filters.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-4">{{ $operators->links() }}</div>

            <p class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-[11px] text-slate-500">
                <i class="bi bi-info-circle me-1"></i>
                {{ __('Guardrails: you cannot suspend or demote your own account, and the platform must always keep at least one active owner. Every change is written to the platform audit trail.') }}
            </p>
        </div>
    </div>
</x-app-layout>
