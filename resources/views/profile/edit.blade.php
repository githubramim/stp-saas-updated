<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">
                    <i class="bi bi-person-vcard me-1 text-indigo-500"></i>
                    {{ __('My Profile') }}
                </h2>
                <p class="text-xs text-slate-400">{{ __('Personal, employment, organisation and account information in one place.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm rounded-xl border">
                    <i class="bi bi-grid me-1"></i> {{ __('Dashboard') }}
                </a>
                <a href="#edit-profile" class="btn btn-primary btn-sm rounded-xl font-bold">
                    <i class="bi bi-pencil-square me-1"></i> {{ __('Edit profile') }}
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $initials = collect(explode(' ', trim((string) $user->name)))
            ->filter()
            ->map(fn ($part) => mb_substr($part, 0, 1))
            ->take(2)
            ->implode('');
        $employmentStatus = $profile?->status;
        $presentDays = (int) $attendance->get('present', 0) + (int) $attendance->get('late', 0);
        $workingDays = (int) $attendance->sum();
        $attendanceRate = $workingDays > 0 ? (int) round($presentDays / $workingDays * 100) : null;
    @endphp

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl space-y-5 px-3 sm:px-6 lg:px-8">

            @if (session('status') === 'profile-updated')
                <div class="flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                    <i class="bi bi-check-circle-fill"></i>
                    {{ __('Your profile has been updated successfully.') }}
                </div>
            @endif

            @if (session('status') === 'password-updated')
                <div class="flex items-center gap-2 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-700">
                    <i class="bi bi-shield-check"></i>
                    {{ __('Your password has been updated.') }}
                </div>
            @endif

            @if (session('status') === 'verification-link-sent')
                <div class="flex items-center gap-2 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-semibold text-sky-700">
                    <i class="bi bi-envelope-check"></i>
                    {{ __('A new verification link has been sent to your email address.') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <div class="font-bold">{{ __('Please fix the following errors:') }}</div>
                    <ul class="mt-1 list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Profile hero --}}
            <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                <div class="relative overflow-hidden bg-gradient-to-br from-indigo-600 via-violet-600 to-fuchsia-600 px-5 py-7 sm:px-8">
                    <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-fuchsia-300/20 blur-2xl"></div>

                    <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
                            <div class="relative shrink-0">
                                @if ($user->photo_path)
                                    <img src="{{ asset('storage/'.$user->photo_path) }}"
                                         alt="{{ $user->name }}"
                                         class="h-24 w-24 rounded-3xl object-cover shadow-xl ring-4 ring-white/30">
                                @else
                                    <div class="flex h-24 w-24 items-center justify-center rounded-3xl bg-white/15 text-3xl font-black tracking-wide text-white shadow-xl ring-4 ring-white/30">
                                        {{ $initials ?: '?' }}
                                    </div>
                                @endif
                                <span class="absolute -bottom-2 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-white px-3 py-1 text-[10px] font-black uppercase tracking-wide text-indigo-700 shadow">
                                    {{ $roleLabel }}
                                </span>
                            </div>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="text-2xl font-black tracking-tight text-white sm:text-3xl">{{ $user->name }}</h1>
                                    @if ($user->email_verified_at)
                                        <span class="rounded-full bg-emerald-400/20 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-50 ring-1 ring-emerald-200/40">
                                            <i class="bi bi-patch-check-fill me-1"></i>{{ __('Verified') }}
                                        </span>
                                    @else
                                        <span class="rounded-full bg-amber-400/20 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-50 ring-1 ring-amber-200/40">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ __('Unverified') }}
                                        </span>
                                    @endif
                                    @if ($user->isSuperAdmin())
                                        <span class="rounded-full bg-white/15 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-white ring-1 ring-white/30">
                                            <i class="bi bi-stars me-1"></i>{{ __('Super admin') }}
                                        </span>
                                    @endif
                                </div>

                                <p class="mt-1 text-sm font-semibold text-indigo-100">
                                    {{ $user->designation ?: $roleLabel }}
                                    @if ($institute)
                                        <span class="text-indigo-200/80">· {{ $institute->name }}</span>
                                    @endif
                                </p>

                                <div class="mt-3 flex flex-wrap gap-2 text-[11px] font-semibold text-indigo-50">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 ring-1 ring-white/15">
                                        <i class="bi bi-envelope"></i>{{ $user->email }}
                                    </span>
                                    @if ($user->phone)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 ring-1 ring-white/15">
                                            <i class="bi bi-telephone"></i>{{ $user->phone }}
                                        </span>
                                    @endif
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1.5 ring-1 ring-white/15">
                                        <i class="bi bi-diagram-2"></i>{{ $assignedBranch?->name ?? $activeBranch?->name ?? __('No branch') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-left lg:min-w-[19rem]">
                            <div class="rounded-2xl bg-white/10 p-3 ring-1 ring-white/15">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-indigo-200">{{ __('Member since') }}</div>
                                <div class="mt-1 text-sm font-black text-white">{{ $user->created_at?->format('d M Y') ?? '—' }}</div>
                            </div>
                            <div class="rounded-2xl bg-white/10 p-3 ring-1 ring-white/15">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-indigo-200">{{ __('Last login') }}</div>
                                <div class="mt-1 text-sm font-black text-white">
                                    {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : '—' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 divide-x divide-slate-100 border-t border-slate-100 lg:grid-cols-4">
                    <div class="p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Access level') }}</div>
                        <div class="mt-1 text-sm font-black text-slate-800">{{ $roleLabel }}</div>
                    </div>
                    <div class="p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Employment') }}</div>
                        <div class="mt-1 text-sm font-black text-slate-800">
                            {{ $employmentStatus ? ucwords(str_replace('_', ' ', $employmentStatus)) : __('Not on HR record') }}
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Batches assigned') }}</div>
                        <div class="mt-1 text-sm font-black text-slate-800">{{ $batches->count() }}</div>
                    </div>
                    <div class="p-4">
                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Leave balance') }}</div>
                        <div class="mt-1 text-sm font-black text-slate-800">
                            {{ $leaveBalance !== null ? number_format($leaveBalance, 1) . ' ' . __('days') : '—' }}
                        </div>
                    </div>
                </div>
            </section>

            <div class="grid gap-5 lg:grid-cols-3">
                <div class="space-y-5 lg:col-span-2">

                    {{-- Personal information --}}
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                                <i class="bi bi-person-lines-fill text-lg"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-800">{{ __('Personal information') }}</h3>
                                <p class="text-xs text-slate-400">{{ __('The contact details used across the workspace.') }}</p>
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Full name') }}</div>
                                <div class="mt-1 text-sm font-semibold text-slate-800">{{ $user->name }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Designation') }}</div>
                                <div class="mt-1 text-sm font-semibold text-slate-800">{{ $user->designation ?: '—' }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Email address') }}</div>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-sm font-semibold text-slate-800">
                                    {{ $user->email }}
                                    @if ($user->email_verified_at)
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">{{ __('Verified') }}</span>
                                    @else
                                        <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">{{ __('Unverified') }}</span>
                                    @endif
                                </div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Phone') }}</div>
                                <div class="mt-1 text-sm font-semibold text-slate-800">{{ $user->phone ?: '—' }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Employee code') }}</div>
                                <div class="mt-1 font-mono text-sm font-semibold text-slate-800">
                                    {{ $profile?->employee_code ?: 'EMP-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT) }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Department') }}</div>
                                <div class="mt-1 text-sm font-semibold text-slate-800">{{ $profile?->department ?: '—' }}</div>
                            </div>
                        </div>
                    </section>

                    {{-- Employment & payroll --}}
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                    <i class="bi bi-briefcase-fill text-lg"></i>
                                </span>
                                <div>
                                    <h3 class="text-sm font-black text-slate-800">{{ __('Employment & payroll') }}</h3>
                                    <p class="text-xs text-slate-400">{{ __('Joining details, salary structure and leave balance.') }}</p>
                                </div>
                            </div>
                            @if ($profile)
                                <span class="rounded-full px-3 py-1 text-[10px] font-bold uppercase tracking-wide {{ $profile->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ ucfirst($profile->status) }}
                                </span>
                            @endif
                        </div>

                        @if ($profile)
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Joining date') }}</div>
                                    <div class="mt-1 text-sm font-semibold text-slate-800">{{ $profile->joining_date?->format('d M Y') ?? '—' }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Employment type') }}</div>
                                    <div class="mt-1 text-sm font-semibold text-slate-800">{{ $profile->employment_type ? ucwords(str_replace('_', ' ', $profile->employment_type)) : '—' }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('NID') }}</div>
                                    <div class="mt-1 text-sm font-semibold text-slate-800">{{ $profile->nid ?: '—' }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Emergency contact') }}</div>
                                    <div class="mt-1 text-sm font-semibold text-slate-800">{{ $profile->emergency_contact ?: '—' }}</div>
                                </div>
                            </div>

                            <div class="mt-5 grid gap-3 rounded-2xl border border-slate-100 bg-slate-50 p-4 sm:grid-cols-5">
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Basic') }}</div>
                                    <div class="mt-1 text-sm font-black text-slate-800">{{ number_format((float) $profile->basic_salary, 2) }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('House') }}</div>
                                    <div class="mt-1 text-sm font-black text-slate-800">{{ number_format((float) $profile->house_allowance, 2) }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Transport') }}</div>
                                    <div class="mt-1 text-sm font-black text-slate-800">{{ number_format((float) $profile->transport_allowance, 2) }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Other') }}</div>
                                    <div class="mt-1 text-sm font-black text-slate-800">{{ number_format((float) $profile->other_allowance, 2) }}</div>
                                </div>
                                <div class="rounded-xl bg-white p-2 ring-1 ring-slate-200">
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-emerald-600">{{ __('Gross / month') }}</div>
                                    <div class="mt-1 text-sm font-black text-emerald-700">{{ number_format($grossSalary, 2) }}</div>
                                </div>
                            </div>

                            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                                <div class="rounded-2xl border border-slate-100 p-4">
                                    <div class="flex items-center justify-between">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Annual leave') }}</div>
                                        <div class="text-xs font-bold text-slate-700">{{ $year }}</div>
                                    </div>
                                    <div class="mt-2 flex items-end justify-between">
                                        <div class="text-sm font-semibold text-slate-600">
                                            {{ number_format($leaveTaken, 1) }} / {{ number_format((float) $profile->annual_leave_entitlement, 1) }} {{ __('days used') }}
                                        </div>
                                        <div class="text-sm font-black text-indigo-600">{{ number_format((float) $leaveBalance, 1) }} {{ __('left') }}</div>
                                    </div>
                                    @php
                                        $entitlement = max(1, (float) $profile->annual_leave_entitlement);
                                        $usedPercent = min(100, max(0, (int) round($leaveTaken / $entitlement * 100)));
                                    @endphp
                                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-fuchsia-500" style="width: {{ $usedPercent }}%"></div>
                                    </div>
                                </div>
                                <div class="rounded-2xl border border-slate-100 p-4">
                                    <div class="flex items-center justify-between">
                                        <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Attendance this month') }}</div>
                                        <div class="text-xs font-bold text-slate-700">{{ now()->format('M Y') }}</div>
                                    </div>
                                    <div class="mt-2 flex items-end justify-between">
                                        <div class="text-sm font-semibold text-slate-600">{{ $presentDays }} {{ __('present') }} · {{ (int) $attendance->get('absent', 0) }} {{ __('absent') }}</div>
                                        <div class="text-sm font-black text-emerald-600">{{ $attendanceRate !== null ? $attendanceRate.'%' : '—' }}</div>
                                    </div>
                                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-gradient-to-r from-emerald-500 to-teal-400" style="width: {{ $attendanceRate ?? 0 }}%"></div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                                <div class="rounded-2xl border border-slate-100 p-4">
                                    <div class="mb-2 text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Performance') }}</div>
                                    @if ($profile->performance_rating)
                                        <div class="flex items-center gap-1 text-amber-500">
                                            @for ($star = 1; $star <= 5; $star++)
                                                <i class="bi {{ $star <= (int) $profile->performance_rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                                            @endfor
                                            <span class="ms-2 text-sm font-black text-slate-800">{{ $profile->performance_rating }}/5</span>
                                        </div>
                                    @else
                                        <div class="text-sm font-semibold text-slate-500">{{ __('No rating yet') }}</div>
                                    @endif
                                    @if ($profile->performance_notes)
                                        <p class="mt-2 text-xs text-slate-500">{{ $profile->performance_notes }}</p>
                                    @endif
                                </div>
                                <div class="rounded-2xl border border-slate-100 p-4">
                                    <div class="mb-2 text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Payroll note') }}</div>
                                    <p class="text-xs text-slate-500">{{ __('Salary, allowances and leave balances are maintained by HR. Contact an administrator if any of these details need to change.') }}</p>
                                    @if ($user->monthly_salary && ! $profile->basic_salary)
                                        <div class="mt-2 text-sm font-black text-slate-800">{{ number_format((float) $user->monthly_salary, 2) }} {{ __('monthly') }}</div>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center">
                                <i class="bi bi-person-badge text-2xl text-slate-300"></i>
                                <p class="mt-2 text-sm font-semibold text-slate-600">{{ __('No HR employee record is linked to this account.') }}</p>
                                <p class="mt-1 text-xs text-slate-400">{{ __('Payroll, leave and attendance details will appear here once an administrator adds this account to HR.') }}</p>
                                @if ($user->monthly_salary)
                                    <div class="mt-3 text-sm font-black text-slate-800">{{ number_format((float) $user->monthly_salary, 2) }} {{ __('monthly') }}</div>
                                @endif
                            </div>
                        @endif
                    </section>

                    {{-- Assignments --}}
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                                <i class="bi bi-kanban-fill text-lg"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-800">{{ __('Batches & weekly routine') }}</h3>
                                <p class="text-xs text-slate-400">{{ __('Training responsibilities assigned to this account.') }}</p>
                            </div>
                        </div>

                        <div class="grid gap-5 xl:grid-cols-2">
                            <div>
                                <div class="mb-2 text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Assigned batches') }}</div>
                                @if ($batches->isEmpty())
                                    <div class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">
                                        {{ __('No batches are assigned to this account.') }}
                                    </div>
                                @else
                                    <div class="space-y-2">
                                        @foreach ($batches as $batch)
                                            <div class="rounded-xl border border-slate-100 p-3">
                                                <div class="flex items-start justify-between gap-2">
                                                    <div class="min-w-0">
                                                        <div class="truncate text-sm font-bold text-slate-800">{{ $batch->name }}</div>
                                                        <div class="truncate text-[11px] text-slate-400">{{ $batch->course?->name ?? __('No course') }}</div>
                                                    </div>
                                                    <span class="shrink-0 rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700">{{ $batch->students_count }} {{ __('students') }}</span>
                                                </div>
                                                <div class="mt-1 flex flex-wrap items-center gap-2 text-[10px] font-semibold text-slate-400">
                                                    <span>{{ $batch->project?->name ?? __('General') }}</span>
                                                    @if ($batch->shift)
                                                        <span>· {{ ucfirst($batch->shift) }}</span>
                                                    @endif
                                                    @if ($batch->start_date)
                                                        <span>· {{ $batch->start_date->format('M Y') }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div>
                                <div class="mb-2 text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Weekly classes') }}</div>
                                @if ($schedules->isEmpty())
                                    <div class="rounded-xl border border-dashed border-slate-200 p-4 text-center text-xs text-slate-400">
                                        {{ __('No weekly classes are assigned to this account.') }}
                                    </div>
                                @else
                                    <div class="space-y-2">
                                        @foreach ($schedules as $schedule)
                                            <div class="flex items-center gap-3 rounded-xl border border-slate-100 p-3">
                                                <div class="flex h-10 w-12 shrink-0 flex-col items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-indigo-500 text-white">
                                                    <span class="text-[9px] font-bold uppercase leading-none">{{ mb_substr($schedule->dayName(), 0, 3) }}</span>
                                                    <i class="bi bi-clock mt-0.5 text-[10px]"></i>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <div class="truncate text-sm font-bold text-slate-800">{{ $schedule->subject ?: ($schedule->batch?->name ?? __('Class')) }}</div>
                                                    <div class="text-[11px] text-slate-400">{{ $schedule->start_time }} – {{ $schedule->end_time }} @if ($schedule->room) · {{ $schedule->room }} @endif</div>
                                                </div>
                                                <span class="shrink-0 text-[10px] font-bold uppercase text-slate-400">{{ $schedule->batch?->name }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </section>

                    {{-- Payroll history --}}
                    @if ($salarySheets->isNotEmpty() || $leaveRequests->isNotEmpty())
                        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                            <div class="mb-4 flex items-center gap-3">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                                    <i class="bi bi-receipt-cutoff text-lg"></i>
                                </span>
                                <div>
                                    <h3 class="text-sm font-black text-slate-800">{{ __('Payroll & leave history') }}</h3>
                                    <p class="text-xs text-slate-400">{{ __('Recent salary sheets and leave applications.') }}</p>
                                </div>
                            </div>

                            @if ($salarySheets->isNotEmpty())
                                <div class="mb-4 overflow-x-auto rounded-xl border border-slate-100">
                                    <table class="table table-sm mb-0 align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>{{ __('Month') }}</th>
                                                <th class="text-end">{{ __('Net salary') }}</th>
                                                <th class="text-center">{{ __('Status') }}</th>
                                                <th class="text-end">{{ __('Paid on') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($salarySheets as $sheet)
                                                <tr>
                                                    <td class="font-semibold text-slate-700">{{ $sheet->monthLabel() }}</td>
                                                    <td class="text-end font-bold text-slate-800">{{ number_format((float) $sheet->net_salary, 2) }}</td>
                                                    <td class="text-center">
                                                        <span class="badge rounded-pill {{ $sheet->isPaid() ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                                            {{ ucfirst($sheet->status) }}
                                                        </span>
                                                    </td>
                                                    <td class="text-end text-xs text-slate-500">{{ $sheet->paid_on?->format('d M Y') ?? '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif

                            @if ($leaveRequests->isNotEmpty())
                                <div class="space-y-2">
                                    @foreach ($leaveRequests as $leave)
                                        @php
                                            $leaveBadge = match ($leave->status) {
                                                'approved' => 'bg-emerald-50 text-emerald-700',
                                                'rejected' => 'bg-rose-50 text-rose-700',
                                                default => 'bg-amber-50 text-amber-700',
                                            };
                                        @endphp
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-100 p-3">
                                            <div>
                                                <div class="text-sm font-bold text-slate-800">{{ \App\Models\EmployeeLeave::TYPES[$leave->leave_type] ?? ucfirst($leave->leave_type) }}</div>
                                                <div class="text-[11px] text-slate-400">
                                                    {{ $leave->start_date?->format('d M Y') }} – {{ $leave->end_date?->format('d M Y') }}
                                                    · {{ number_format((float) $leave->days, 1) }} {{ __('days') }}
                                                </div>
                                            </div>
                                            <span class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase {{ $leaveBadge }}">{{ ucfirst($leave->status) }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    @endif

                    {{-- Recent activity --}}
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-50 text-violet-600">
                                <i class="bi bi-clock-history text-lg"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-800">{{ __('Recent activity') }}</h3>
                                <p class="text-xs text-slate-400">{{ __('The latest changes recorded against this account.') }}</p>
                            </div>
                        </div>

                        @if ($activities->isEmpty())
                            <div class="rounded-xl border border-dashed border-slate-200 p-5 text-center text-xs text-slate-400">
                                {{ __('No activity has been recorded for this account yet.') }}
                            </div>
                        @else
                            <ol class="relative ms-2 space-y-4 border-s border-slate-100 ps-5">
                                @foreach ($activities as $activity)
                                    <li class="relative">
                                        <span class="absolute -start-[1.55rem] top-1 flex h-3 w-3 rounded-full border-2 border-white bg-indigo-500"></span>
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="text-sm font-bold text-slate-800">{{ \Illuminate\Support\Str::headline((string) $activity->action) }}</div>
                                            <div class="text-[10px] font-semibold text-slate-400">{{ $activity->created_at?->format('d M Y, H:i') }}</div>
                                        </div>
                                        @if ($activity->description)
                                            <p class="mt-0.5 text-xs text-slate-500">{{ $activity->description }}</p>
                                        @endif
                                        @if ($activity->student)
                                            <div class="mt-1 text-[10px] font-semibold text-indigo-500">{{ $activity->student->name_en }}</div>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </section>
                </div>

                <div class="space-y-5">
                    {{-- Organisation --}}
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-fuchsia-50 text-fuchsia-600">
                                <i class="bi bi-building text-lg"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-800">{{ __('Organisation') }}</h3>
                                <p class="text-xs text-slate-400">{{ __('Tenant and branch assignment.') }}</p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Institute') }}</div>
                                <div class="mt-0.5 text-sm font-bold text-slate-800">{{ $institute?->name ?? __('Platform workspace') }}</div>
                                @if ($institute)
                                    <div class="font-mono text-[11px] text-slate-400">{{ $institute->code ?: '—' }}</div>
                                @endif
                            </div>
                            @if ($institute && ($institute->mobile || $institute->email))
                                <div class="rounded-xl bg-slate-50 p-3 text-xs text-slate-600">
                                    @if ($institute->mobile)
                                        <div class="flex items-center gap-2"><i class="bi bi-telephone text-slate-400"></i>{{ $institute->mobile }}</div>
                                    @endif
                                    @if ($institute->email)
                                        <div class="mt-1 flex items-center gap-2"><i class="bi bi-envelope text-slate-400"></i>{{ $institute->email }}</div>
                                    @endif
                                    @if ($institute->address)
                                        <div class="mt-1 flex items-start gap-2"><i class="bi bi-geo-alt mt-0.5 text-slate-400"></i><span>{{ $institute->address }}</span></div>
                                    @endif
                                </div>
                            @endif
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Assigned branch') }}</div>
                                    <div class="mt-0.5 text-sm font-semibold text-slate-800">{{ $assignedBranch?->name ?? '—' }}</div>
                                    <div class="font-mono text-[10px] text-slate-400">{{ $assignedBranch?->code }}</div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Active branch') }}</div>
                                    <div class="mt-0.5 text-sm font-semibold text-slate-800">{{ $activeBranch?->name ?? '—' }}</div>
                                    <div class="font-mono text-[10px] text-slate-400">{{ $activeBranch?->code }}</div>
                                </div>
                            </div>
                            <div class="border-t border-slate-100 pt-3">
                                <div class="text-[10px] font-bold uppercase tracking-wide text-slate-400">{{ __('Role abilities') }}</div>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @forelse ($abilities as $ability)
                                        <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-[10px] font-bold text-indigo-700">{{ $ability }}</span>
                                    @empty
                                        <span class="text-xs text-slate-400">{{ __('No additional permissions') }}</span>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </section>

                    {{-- Account & security --}}
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                                <i class="bi bi-shield-lock-fill text-lg"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-800">{{ __('Account & security') }}</h3>
                                <p class="text-xs text-slate-400">{{ __('Verification, login and access status.') }}</p>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3">
                                <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                    <i class="bi bi-envelope-check text-slate-400"></i>{{ __('Email verification') }}
                                </div>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase {{ $user->email_verified_at ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $user->email_verified_at ? __('Verified') : __('Pending') }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3">
                                <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                    <i class="bi bi-key text-slate-400"></i>{{ __('Two-factor policy') }}
                                </div>
                                <span class="rounded-full px-2.5 py-1 text-[10px] font-bold uppercase {{ $twoFactorRequired ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $twoFactorRequired ? __('Required') : __('Optional') }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3">
                                <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                    <i class="bi bi-person-check text-slate-400"></i>{{ __('Account type') }}
                                </div>
                                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase text-slate-600">
                                    {{ $user->isSuperAdmin() ? __('Platform admin') : __('Tenant user') }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 p-3">
                                <div class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                    <i class="bi bi-hash text-slate-400"></i>{{ __('User ID') }}
                                </div>
                                <span class="font-mono text-[11px] font-bold text-slate-600">#{{ $user->id }}</span>
                            </div>
                        </div>
                    </section>

                    {{-- Timeline --}}
                    <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-4 flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600">
                                <i class="bi bi-calendar3 text-lg"></i>
                            </span>
                            <div>
                                <h3 class="text-sm font-black text-slate-800">{{ __('Account timeline') }}</h3>
                                <p class="text-xs text-slate-400">{{ __('Key dates for this account.') }}</p>
                            </div>
                        </div>

                        <div class="space-y-3 text-xs">
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-semibold text-slate-500">{{ __('Joined') }}</span>
                                <span class="text-right font-bold text-slate-800">{{ $user->created_at?->format('d M Y, H:i') ?? '—' }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-semibold text-slate-500">{{ __('Invited') }}</span>
                                <span class="text-right font-bold text-slate-800">{{ $user->invited_at?->format('d M Y') ?? '—' }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-semibold text-slate-500">{{ __('Terms accepted') }}</span>
                                <span class="text-right font-bold text-slate-800">{{ $user->terms_accepted_at?->format('d M Y') ?? '—' }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-semibold text-slate-500">{{ __('Last login') }}</span>
                                <span class="text-right font-bold text-slate-800">{{ $user->last_login_at?->format('d M Y, H:i') ?? '—' }}</span>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <span class="font-semibold text-slate-500">{{ __('Last updated') }}</span>
                                <span class="text-right font-bold text-slate-800">{{ $user->updated_at?->format('d M Y, H:i') ?? '—' }}</span>
                            </div>
                        </div>
                    </section>
                </div>
            </div>

            {{-- Edit profile --}}
            <section id="edit-profile" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @include('profile.partials.update-profile-information-form')
            </section>

            {{-- Password --}}
            <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @include('profile.partials.update-password-form')
            </section>

            {{-- Danger zone --}}
            <section class="rounded-3xl border border-rose-200 bg-white p-5 shadow-sm sm:p-6">
                @include('profile.partials.delete-user-form')
            </section>
        </div>
    </div>
</x-app-layout>
