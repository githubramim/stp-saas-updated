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

            @if($institute->trashed())
                <div class="mb-4 rounded-xl border border-slate-300 bg-slate-100 px-4 py-3 text-sm font-medium text-slate-700">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span>
                            <i class="bi bi-archive me-1"></i>
                            {{ __('This tenant is in the deletion retention window.') }}
                            @if($institute->purge_after)
                                {{ __('Permanent purge is available after :date.', ['date' => \App\Support\DisplayTime::format($institute->purge_after)]) }}
                            @endif
                        </span>
                        @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.restore'))
                            <form method="POST" action="{{ route('platform.tenants.restore', $institute) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-dark rounded-3">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> {{ __('Restore tenant') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @elseif($institute->isSuspended())
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    <i class="bi bi-pause-circle-fill me-1"></i>
                    {{ __('This tenant is suspended.') }}
                    @if($institute->suspended_reason)
                        <span class="font-normal">{{ __('Reason') }}: {{ $institute->suspended_reason }}</span>
                    @endif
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

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-bold text-slate-800">{{ __('Workspace domain') }}</h3>
                                <p class="mt-1 text-xs text-slate-500">{{ __('Every tenant gets a generated subdomain; assign a custom domain when the customer owns one.') }}</p>
                            </div>
                            @if($workspaceUrl)
                                <a href="{{ $workspaceUrl }}" target="_blank" rel="noopener"
                                   class="btn btn-sm btn-outline-dark rounded-3">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> {{ __('Open workspace') }}
                                </a>
                            @endif
                        </div>

                        @if($workspaceHost)
                            <div class="mt-3 rounded-xl bg-slate-50 px-3 py-2 text-xs">
                                <span class="font-bold uppercase tracking-wider text-slate-400">{{ __('Live host') }}</span>
                                <span class="ms-2 font-mono font-semibold text-slate-700">{{ $workspaceHost }}</span>
                                @if($institute->domain_verified_at)
                                    <span class="ms-2 inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">{{ __('Custom domain assigned') }}</span>
                                @endif
                            </div>
                        @endif

                        @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.domains'))
                        <form method="POST" action="{{ route('platform.tenants.domains', $institute) }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @csrf
                            <div>
                                <label for="subdomain" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Subdomain') }}</label>
                                <div class="flex items-stretch">
                                    <input id="subdomain" name="subdomain" value="{{ old('subdomain', $institute->subdomain) }}"
                                           class="form-control rounded-e-none rounded-xl border-slate-200 text-sm" placeholder="center-name">
                                    <span class="inline-flex items-center rounded-e-xl border border-s border-slate-200 bg-slate-50 px-3 text-xs text-slate-500">
                                        .{{ $baseDomain ?: __('central host') }}
                                    </span>
                                </div>
                                @error('subdomain') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="custom_domain" class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Custom domain') }}</label>
                                <input id="custom_domain" name="custom_domain" value="{{ old('custom_domain', $institute->custom_domain) }}"
                                       class="form-control rounded-xl border-slate-200 text-sm" placeholder="portal.myinstitute.com">
                                @error('custom_domain') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <button type="submit" class="btn btn-dark rounded-3">
                                    <i class="bi bi-globe2 me-1"></i> {{ __('Save domains') }}
                                </button>
                                <span class="ms-2 text-[11px] text-slate-400">{{ __('Leave the subdomain empty to auto-generate one.') }}</span>
                            </div>
                        </form>
                        @endif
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
                    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.billing.manage'))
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
                    @endif

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Access controls') }}</h3>
                        <div class="space-y-2">
                            @if($institute->trashed())
                                <p class="text-xs text-slate-500">{{ __('Lifecycle actions are disabled while the tenant is deleted. Restore it first.') }}</p>
                            @else
                                @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.manage'))
                                @if($institute->isSuspended())
                                    <div class="rounded-xl border border-rose-100 bg-rose-50 px-3 py-2 text-xs text-rose-700">
                                        {{ __('Suspended :date', ['date' => \App\Support\DisplayTime::format($institute->suspended_at)]) }}
                                    </div>
                                    <form method="POST" action="{{ route('platform.tenants.reactivate', $institute) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-success w-full rounded-3"><i class="bi bi-play-circle me-1"></i> {{ __('Reactivate tenant') }}</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('platform.tenants.suspend', $institute) }}" class="space-y-2"
                                          onsubmit="return confirm('{{ __('Suspend this tenant immediately?') }}')">
                                        @csrf
                                        <input type="text" name="reason" maxlength="255" class="form-control rounded-xl border-slate-200 text-sm" placeholder="{{ __('Reason (shown to the tenant)') }}">
                                        <button type="submit" class="btn btn-outline-danger w-full rounded-3"><i class="bi bi-pause-circle me-1"></i> {{ __('Suspend tenant') }}</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('platform.tenants.extend-trial', $institute) }}" class="flex gap-2">
                                    @csrf
                                    <input type="number" name="days" min="1" max="365" value="14" class="form-control rounded-xl border-slate-200 text-sm">
                                    <button type="submit" class="btn btn-outline-primary rounded-xl text-xs whitespace-nowrap">{{ __('Extend trial') }}</button>
                                </form>
                                @endif

                                @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.impersonate'))
                                <form method="POST" action="{{ route('platform.tenants.impersonate', $institute) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-dark w-full rounded-3"><i class="bi bi-incognito me-1"></i> {{ __('Impersonate owner') }}</button>
                                </form>
                                @endif
                            @endif
                        </div>
                    </div>

                    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.billing.manage'))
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
                    @endif

                    <div class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-2 text-sm font-bold text-slate-800">{{ __('Data & compliance') }}</h3>

                        @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.export'))
                        <a href="{{ route('platform.tenants.export', $institute) }}" class="btn btn-outline-primary w-full rounded-3">
                            <i class="bi bi-download me-1"></i> {{ __('Export tenant data (JSON)') }}
                        </a>
                        @endif

                        @if($institute->trashed())
                            <p class="mt-3 text-xs text-slate-500">
                                {{ __('Deleted :date. Restore the tenant or, after the retention window, permanently erase it.', ['date' => \App\Support\DisplayTime::format($institute->deleted_at)]) }}
                            </p>

                            @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.restore'))
                            <form method="POST" action="{{ route('platform.tenants.restore', $institute) }}" class="mt-3">
                                @csrf
                                <button type="submit" class="btn btn-outline-dark w-full rounded-3">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i> {{ __('Restore tenant') }}
                                </button>
                            </form>
                            @endif

                            @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.purge'))
                                <form method="POST" action="{{ route('platform.tenants.purge', $institute) }}" class="mt-3 space-y-2"
                                      onsubmit="return confirm('{{ __('This permanently deletes the tenant and all of its data. Continue?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <label class="block text-[11px] font-bold uppercase tracking-wider text-rose-500" for="purge_confirm_code">
                                        {{ __('Type :code to confirm', ['code' => $institute->code]) }}
                                    </label>
                                    <input id="purge_confirm_code" name="confirm_code" required autocomplete="off" class="form-control rounded-xl border-rose-200 text-sm" placeholder="{{ $institute->code }}">
                                    <button type="submit" class="btn btn-outline-danger w-full rounded-3" @disabled(! $institute->isPurgeEligible())>
                                        <i class="bi bi-trash3 me-1"></i> {{ __('Delete tenant permanently') }}
                                    </button>
                                    @unless($institute->isPurgeEligible())
                                        <p class="text-[11px] text-slate-400">
                                            {{ __('Purge unlocks after :date.', ['date' => \App\Support\DisplayTime::format($institute->purge_after)]) }}
                                        </p>
                                    @endunless
                                </form>
                            @endif
                        @else
                            <p class="mt-3 text-xs text-slate-500">{{ __('The tenant is moved to a retention window first. An owner can permanently erase it after that window.') }}</p>

                            @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.delete'))
                            <form method="POST" action="{{ route('platform.tenants.destroy', $institute) }}" class="mt-3 space-y-2"
                                  onsubmit="return confirm('{{ __('Move this tenant to the deletion retention window?') }}')">
                                @csrf
                                @method('DELETE')
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-rose-500" for="confirm_code">
                                    {{ __('Type :code to confirm', ['code' => $institute->code]) }}
                                </label>
                                <input id="confirm_code" name="confirm_code" required autocomplete="off" class="form-control rounded-xl border-rose-200 text-sm" placeholder="{{ $institute->code }}">
                                <button type="submit" class="btn btn-outline-danger w-full rounded-3">
                                    <i class="bi bi-archive me-1"></i> {{ __('Delete tenant') }}
                                </button>
                            </form>
                            @endif
                        @endif
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-3 text-sm font-bold text-slate-800">{{ __('Internal notes') }}</h3>
                        <p class="mb-3 text-xs text-slate-500">{{ __('Only platform operators can see these notes.') }}</p>

                        @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.manage'))
                            <form method="POST" action="{{ route('platform.tenants.notes.store', $institute) }}" class="mb-4 space-y-2">
                                @csrf
                                <textarea name="body" rows="3" required minlength="2" maxlength="5000" class="form-control rounded-xl border-slate-200 text-sm" placeholder="{{ __('Add an internal note about this tenant') }}">{{ old('body') }}</textarea>
                                @error('body') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                                <button type="submit" class="btn btn-outline-primary w-full rounded-3">
                                    <i class="bi bi-journal-plus me-1"></i> {{ __('Save note') }}
                                </button>
                            </form>
                        @endif

                        <div class="space-y-3">
                            @forelse($notes as $note)
                                <div class="rounded-xl border border-slate-100 bg-slate-50 px-3 py-2">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="whitespace-pre-line text-xs text-slate-700">{{ $note->body }}</p>
                                        @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.manage'))
                                            <form method="POST" action="{{ route('platform.tenants.notes.destroy', [$institute, $note]) }}" onsubmit="return confirm('{{ __('Delete this note?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-link p-0 text-rose-500" title="{{ __('Delete') }}"><i class="bi bi-x-lg"></i></button>
                                            </form>
                                        @endif
                                    </div>
                                    <div class="mt-1 text-[10px] text-slate-400">
                                        {{ $note->user?->name ?? __('Unknown user') }} · {{ \App\Support\DisplayTime::format($note->created_at) }}
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-400">{{ __('No internal notes yet.') }}</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-800">{{ __('Audit trail') }}</h3>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Newest first') }}</span>
                        </div>
                        <div class="space-y-2">
                            @forelse($auditLogs as $log)
                                <div class="rounded-xl border border-slate-100 px-3 py-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold text-slate-700">{{ $log->action }}</span>
                                        <span class="text-[10px] text-slate-400">{{ \App\Support\DisplayTime::format($log->created_at) }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500">{{ $log->description }}</div>
                                    <div class="mt-0.5 text-[10px] text-slate-400">
                                        {{ $log->actor_name ?? __('System') }} @if($log->actor_role) · {{ ucfirst($log->actor_role) }} @endif
                                    </div>
                                </div>
                            @empty
                                <p class="text-xs text-slate-400">{{ __('No platform activity recorded yet.') }}</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <h3 class="mb-2 text-sm font-bold text-slate-800">{{ __('Tenant profile') }}</h3>
                        <dl class="space-y-1.5 text-xs">
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('Lifecycle') }}</dt><dd class="font-semibold text-slate-700">{{ $institute->trashed() ? __('Deleted') : ($institute->isSuspended() ? __('Suspended') : __('Active')) }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('Status') }}</dt><dd class="font-semibold text-slate-700">{{ ucfirst($institute->status) }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('Created') }}</dt><dd class="font-semibold text-slate-700">{{ \App\Support\DisplayTime::date($institute->created_at) }}</dd></div>
                            @if($institute->creator)
                                <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('Created by') }}</dt><dd class="font-semibold text-slate-700">{{ $institute->creator->name }}</dd></div>
                            @endif
                            @if($institute->trashed())
                                <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('Purge after') }}</dt><dd class="font-semibold text-slate-700">{{ \App\Support\DisplayTime::format($institute->purge_after) }}</dd></div>
                            @endif
                            <div class="flex justify-between gap-2"><dt class="text-slate-400">{{ __('Address') }}</dt><dd class="max-w-[12rem] text-right font-semibold text-slate-700">{{ $institute->address ?: '—' }}</dd></div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
