<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Invoices') }}</h2>
            <p class="text-xs text-slate-400">{{ __('Subscription invoices issued to your institute.') }}</p>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-7xl px-3 sm:px-6 lg:px-8">
            @include('billing.partials.nav')

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800">{{ __('Payment history') }}</h3>
                        <p class="text-[11px] text-slate-400">{{ $subscription?->plan?->name ?? __('No plan') }} · {{ $subscription?->statusLabel() ?? __('Not subscribed') }}</p>
                    </div>
                    <a href="{{ route('billing.plans') }}" class="btn btn-sm btn-primary rounded-3">
                        <i class="bi bi-stars me-1"></i> {{ __('Plans') }}
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="table datatable mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('Invoice') }}</th>
                                <th>{{ __('Plan') }}</th>
                                <th>{{ __('Period') }}</th>
                                <th>{{ __('Total') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Due') }}</th>
                                <th class="text-end">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($invoices as $invoice)
                                <tr>
                                    <td class="font-semibold text-slate-700">{{ $invoice->number }}</td>
                                    <td>{{ $invoice->plan?->name ?? '—' }}</td>
                                    <td class="text-xs text-slate-500">
                                        @if($invoice->period_start)
                                            {{ $invoice->period_start->format('d M Y') }} → {{ $invoice->period_end?->format('d M Y') }}
                                        @else
                                            {{ $invoice->billing_interval ? ucfirst($invoice->billing_interval) : '—' }}
                                        @endif
                                    </td>
                                    <td class="font-semibold">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                                    <td>
                                        <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-bold uppercase
                                            {{ $invoice->isPaid() ? 'bg-emerald-50 text-emerald-700' : ($invoice->status === 'void' ? 'bg-slate-100 text-slate-500' : 'bg-amber-50 text-amber-700') }}">
                                            {{ $invoice->statusLabel() }}
                                        </span>
                                    </td>
                                    <td class="text-xs {{ $invoice->isOverdue() ? 'font-bold text-rose-600' : 'text-slate-500' }}">
                                        {{ $invoice->due_at?->format('d M Y') ?? '—' }}
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('billing.invoice', $invoice) }}" class="btn btn-sm btn-outline-primary rounded-3">
                                            {{ $invoice->isOpen() ? __('Pay') : __('View') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-sm text-slate-400">{{ __('No invoices yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
