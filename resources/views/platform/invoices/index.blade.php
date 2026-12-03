<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Platform invoices') }}</h2>
                <p class="text-xs text-slate-400">{{ __('Every subscription charge, manual invoice and settlement.') }}</p>
            </div>
            <a href="{{ route('platform.dashboard') }}" class="btn btn-outline-dark rounded-3">
                <i class="bi bi-speedometer2 me-1"></i> {{ __('Dashboard') }}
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

            <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-bold text-slate-800"><i class="bi bi-plus-circle me-1 text-indigo-500"></i> {{ __('Create a manual invoice') }}</h3>
                <form method="POST" action="{{ route('platform.invoices.store') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Tenant') }}</label>
                        <select name="institute_id" required class="form-select rounded-xl border-slate-200 text-sm">
                            @foreach($institutes as $institute)
                                <option value="{{ $institute->id }}">{{ $institute->name }} ({{ $institute->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Description') }}</label>
                        <input type="text" name="description" required maxlength="255" class="form-control rounded-xl border-slate-200 text-sm" placeholder="{{ __('Setup fee, custom plan…') }}">
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Amount') }}</label>
                        <div class="flex gap-2">
                            <input type="number" name="amount" required min="0.01" step="0.01" class="form-control rounded-xl border-slate-200 text-sm" placeholder="0.00">
                            <button type="submit" class="btn btn-dark rounded-xl whitespace-nowrap">{{ __('Create') }}</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4">
                    <form method="GET" action="{{ route('platform.invoices.index') }}" class="flex flex-wrap items-end gap-3">
                        <div class="min-w-[18rem] flex-1">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Search') }}</label>
                            <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Invoice number or tenant') }}" class="form-control rounded-xl border-slate-200 text-sm">
                        </div>
                        <div class="min-w-[12rem]">
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Status') }}</label>
                            <select name="status" class="form-select rounded-xl border-slate-200 text-sm">
                                <option value="">{{ __('Any status') }}</option>
                                @foreach(['open' => __('Open'), 'paid' => __('Paid'), 'void' => __('Void'), 'draft' => __('Draft')] as $value => $label)
                                    <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-3"><i class="bi bi-search me-1"></i> {{ __('Filter') }}</button>
                        @if($search !== '' || $status !== '')
                            <a href="{{ route('platform.invoices.index') }}" class="btn btn-outline-secondary rounded-3">{{ __('Reset') }}</a>
                        @endif
                        <span class="ms-auto text-xs font-semibold text-slate-400">{{ $invoices->total() }} {{ __('invoices') }}</span>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('Invoice') }}</th>
                                <th>{{ __('Tenant') }}</th>
                                <th>{{ __('Plan') }}</th>
                                <th>{{ __('Total') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Issued / due') }}</th>
                                <th class="text-end">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoices as $invoice)
                                <tr>
                                    <td class="font-mono text-[11px] font-semibold text-slate-600">{{ $invoice->number }}</td>
                                    <td>
                                        <a href="{{ route('platform.tenants.show', $invoice->institute_id) }}" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                            {{ $invoice->institute?->name ?? '—' }}
                                        </a>
                                        <div class="text-[10px] text-slate-400">{{ $invoice->institute?->code }}</div>
                                    </td>
                                    <td class="text-xs">{{ $invoice->plan?->name ?? '—' }}</td>
                                    <td class="text-xs font-bold">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                                    <td>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold uppercase
                                            {{ $invoice->isPaid() ? 'bg-emerald-50 text-emerald-700' : ($invoice->status === 'void' ? 'bg-slate-100 text-slate-500' : 'bg-amber-50 text-amber-700') }}">
                                            {{ $invoice->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="text-[11px] text-slate-500">
                                        {{ $invoice->issued_at?->format('d M Y') ?? '—' }}
                                        <div class="{{ $invoice->isOverdue() ? 'font-bold text-rose-600' : 'text-slate-400' }}">{{ __('Due') }} {{ $invoice->due_at?->format('d M Y') ?? '—' }}</div>
                                    </td>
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
                                    <td colspan="7" class="py-8 text-center text-sm text-slate-400">{{ __('No invoices match this filter.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($invoices->hasPages())
                    <div class="border-t border-slate-100 px-5 py-3">
                        {{ $invoices->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
