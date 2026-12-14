<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-800">Invoice {{ $invoice->invoice_no }}</h2>
            <div class="flex flex-wrap items-center gap-2">
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">Print</button>
                <a href="{{ route('accounts.invoices') }}" class="btn btn-outline-secondary btn-sm">Back</a>
                @if($invoice->status !== 'void')
                    <form method="POST" action="{{ route('accounts.invoices.void', $invoice) }}" class="m-0" onsubmit="confirmDelete(event)">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">Void Invoice</button>
                    </form>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto px-4 space-y-4">
            @include('accounts.partials.nav')

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif

            <div class="bg-white border rounded-xl p-4">
                <div class="row">
                    <div class="col-md-6">
                        <h4>{{ $invoice->customer_name }}</h4>
                        <div>{{ $invoice->customer_email }}</div>
                        <div>{{ $invoice->customer_phone }}</div>
                        <div>{{ $invoice->customer_address }}</div>
                    </div>
                    <div class="col-md-6 text-md-end">
                        <div>Date: {{ optional($invoice->invoice_date)->format('Y-m-d') }}</div>
                        <div>Due: {{ optional($invoice->due_date)->format('Y-m-d') }}</div>
                        <div>
                            Status:
                            <span class="badge {{ $invoice->status === 'void' ? 'bg-secondary' : ($invoice->status === 'paid' ? 'bg-success' : 'bg-warning text-dark') }}">
                                {{ ucfirst($invoice->status) }}
                            </span>
                        </div>
                    </div>
                </div>

                <table class="table table-sm mt-3">
                    <thead><tr><th>Description</th><th>Qty</th><th>Unit</th><th>Tax</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach($invoice->items as $it)
                            <tr>
                                <td>{{ $it->description }}</td>
                                <td>{{ $it->quantity }}</td>
                                <td>{{ number_format($it->unit_price, 2) }}</td>
                                <td>{{ number_format($it->tax_amount, 2) }}</td>
                                <td>{{ number_format($it->line_total, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="text-end">
                    <div>Subtotal: {{ number_format($invoice->subtotal, 2) }}</div>
                    <div>Discount: {{ number_format($invoice->discount_amount, 2) }}</div>
                    <div>Tax: {{ number_format($invoice->tax_amount, 2) }}</div>
                    <div class="fw-bold">Total: {{ number_format($invoice->total_amount, 2) }}</div>
                    <div>Paid: {{ number_format($invoice->paid_amount, 2) }}</div>
                    <div>Due: {{ number_format($invoice->due_amount, 2) }}</div>
                </div>
            </div>

            @if($invoice->status === 'void')
                <div class="alert alert-secondary mb-0">
                    This invoice has been voided. Paid and due balances were cleared and all related journal entries reversed.
                </div>
            @else
                <div class="bg-white border rounded-xl p-4">
                    <h3 class="font-semibold mb-3">Record Payment</h3>
                    <form method="POST" action="{{ route('accounts.invoices.payments.store', $invoice) }}" class="row g-2">
                        @csrf
                        <div class="col-md-3">
                            <select name="finance_account_id" class="form-select">
                                <option value="">Default account</option>
                                @foreach($accounts as $a)
                                    <option value="{{ $a->id }}">{{ $a->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2"><input type="date" name="payment_date" value="{{ date('Y-m-d') }}" class="form-control" required></div>
                        <div class="col-md-2"><input type="number" step="0.01" min="0.01" name="amount" value="{{ $invoice->due_amount }}" class="form-control" required></div>
                        <div class="col-md-2">
                            <select name="payment_method" class="form-select">
                                <option>Cash</option>
                                <option>Bank</option>
                                <option>Mobile Banking</option>
                            </select>
                        </div>
                        <div class="col-md-2"><input name="reference" class="form-control" placeholder="Reference"></div>
                        <div class="col-md-1"><button class="btn btn-primary w-100">Pay</button></div>
                    </form>
                </div>
            @endif

            <div class="bg-white border rounded-xl p-4 table-responsive">
                <h3 class="font-semibold mb-3">Payments</h3>
                <table class="table table-sm">
                    <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Receipt</th></tr></thead>
                    <tbody>
                        @forelse($invoice->payments as $p)
                            <tr>
                                <td>{{ optional($p->payment_date)->format('Y-m-d') }}</td>
                                <td>{{ number_format($p->amount, 2) }}</td>
                                <td>{{ $p->payment_method }}</td>
                                <td>{{ $p->receipt_no }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">No payments recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
