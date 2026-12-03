<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold leading-tight text-slate-800">{{ __('Invoice :number', ['number' => $invoice->number]) }}</h2>
                <p class="text-xs text-slate-400">{{ __('Issued :date', ['date' => $invoice->issued_at?->format('d M Y, H:i') ?? '—']) }}</p>
            </div>
            <a href="{{ route('billing.invoices') }}" class="btn btn-outline-primary rounded-3">
                <i class="bi bi-arrow-left me-1"></i> {{ __('All invoices') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-5xl px-3 sm:px-6 lg:px-8">
            @include('billing.partials.nav')

            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                </div>
            @endif
            @if(session('status'))
                <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm font-medium text-sky-800">
                    <i class="bi bi-info-circle-fill me-1"></i> {{ session('status') }}
                </div>
            @endif
            @if(session('error'))
                <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ session('error') }}
                </div>
            @endif

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ __('Billed to') }}</div>
                        <div class="mt-1 text-base font-bold text-slate-800">{{ $institute->name }}</div>
                        <div class="text-xs text-slate-500">{{ $institute->code }} · {{ $institute->email }}</div>
                        <div class="text-xs text-slate-500">{{ $institute->mobile }}</div>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-bold uppercase
                            {{ $invoice->isPaid() ? 'bg-emerald-50 text-emerald-700' : ($invoice->status === 'void' ? 'bg-slate-100 text-slate-500' : 'bg-amber-50 text-amber-700') }}">
                            {{ $invoice->statusLabel() }}
                        </span>
                        <div class="mt-2 text-2xl font-black text-slate-900">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</div>
                        <div class="text-[11px] font-semibold text-slate-400">{{ __('Due :date', ['date' => $invoice->due_at?->format('d M Y') ?? '—']) }}</div>
                    </div>
                </div>

                <div class="px-6 py-5">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('Description') }}</th>
                                <th>{{ __('Period') }}</th>
                                <th class="text-end">{{ __('Amount') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invoice->line_items ?? [] as $line)
                                <tr>
                                    <td class="text-sm font-medium text-slate-700">{{ $line['description'] ?? 'Subscription' }}</td>
                                    <td class="text-xs text-slate-500">
                                        @if(!empty($line['period_start']))
                                            {{ \Illuminate\Support\Carbon::parse($line['period_start'])->format('d M Y') }}
                                            → {{ \Illuminate\Support\Carbon::parse($line['period_end'])->format('d M Y') }}
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="text-end text-sm font-semibold">{{ $invoice->currency }} {{ number_format((float) ($line['amount'] ?? 0), 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-end">{{ __('Subtotal') }}</th>
                                <th class="text-end">{{ $invoice->currency }} {{ number_format((float) $invoice->subtotal, 2) }}</th>
                            </tr>
                            @if((float) $invoice->tax > 0)
                                <tr>
                                    <th colspan="2" class="text-end">{{ __('Tax') }}</th>
                                    <th class="text-end">{{ $invoice->currency }} {{ number_format((float) $invoice->tax, 2) }}</th>
                                </tr>
                            @endif
                            <tr>
                                <th colspan="2" class="text-end text-base">{{ __('Total') }}</th>
                                <th class="text-end text-base">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</th>
                            </tr>
                        </tfoot>
                    </table>

                    @if($invoice->isPaid())
                        <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                            <i class="bi bi-check-circle-fill me-1"></i>
                            {{ __('Paid :date', ['date' => $invoice->paid_at?->format('d M Y, H:i')]) }}
                            @if($invoice->gateway_reference)
                                · {{ __('Reference') }}: <span class="font-mono text-xs">{{ $invoice->gateway_reference }}</span>
                            @endif
                        </div>
                    @elseif($invoice->isOpen())
                        <form method="POST" action="{{ route('billing.checkout', $invoice) }}" class="mt-5 rounded-xl border border-indigo-100 bg-indigo-50/60 p-4">
                            @csrf
                            <div class="flex flex-wrap items-end gap-3">
                                <div class="min-w-[16rem] flex-1">
                                    <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Payment method') }}</label>
                                    <select name="gateway" class="form-select rounded-xl border-slate-200 text-sm">
                                        @foreach($gatewayOptions as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button type="submit" class="btn btn-primary rounded-3">
                                    <i class="bi bi-credit-card me-1"></i> {{ __('Pay :amount', ['amount' => $invoice->currency.' '.number_format((float) $invoice->total, 2)]) }}
                                </button>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-500">{{ __('You will be redirected to the secure gateway. Access is restored as soon as the payment is validated.') }}</p>
                        </form>
                    @else
                        <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-500">
                            {{ __('This invoice is no longer payable.') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
