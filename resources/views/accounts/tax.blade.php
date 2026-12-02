<x-app-layout><x-slot name="header"><div class="flex justify-between items-center"><div><h2 class="text-lg font-semibold text-slate-800">VAT / Tax Settings</h2><p class="text-xs text-slate-400">Configure tax rates used by income, expenses, and invoices.</p></div></div></x-slot>
<div class="py-6"><div class="max-w-6xl mx-auto px-4 space-y-4">@include('accounts.partials.nav')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="bg-white border rounded-xl p-4"><h3 class="font-semibold mb-3">Add Tax Rate</h3><form method="POST" action="{{ route('accounts.tax.store') }}" class="row g-2">@csrf
<div class="col-md-3"><input name="name" class="form-control" placeholder="Name e.g. VAT 15%" required></div>
<div class="col-md-2"><input name="rate" type="number" step="0.01" min="0" class="form-control" placeholder="Rate %" required></div>
<div class="col-md-2"><select name="type" class="form-select"><option value="vat">VAT</option><option value="tax">Tax</option></select></div>
<div class="col-md-2"><select name="applies_to" class="form-select"><option value="both">Both</option><option value="income">Income</option><option value="expense">Expense</option></select></div>
<div class="col-md-1 form-check mt-4 ms-2"><input class="form-check-input" type="checkbox" name="is_default" value="1" id="isdef"><label class="form-check-label" for="isdef">Default</label></div>
<div class="col-md-1"><button class="btn btn-primary w-100">Save</button></div></form></div>
<div class="bg-white border rounded-xl p-4 table-responsive"><table class="table table-sm"><thead><tr><th>Name</th><th>Rate</th><th>Type</th><th>Applies</th><th>Default</th><th>Active</th></tr></thead><tbody>@forelse($rates as $r)<tr><td>{{ $r->name }}</td><td>{{ number_format($r->rate,2) }}%</td><td>{{ strtoupper($r->type) }}</td><td>{{ ucfirst($r->applies_to) }}</td><td>{{ $r->is_default?'Yes':'No' }}</td><td>{{ $r->is_active?'Yes':'No' }}</td></tr>@empty<tr><td colspan="6" class="text-center text-muted">No tax rates configured.</td></tr>@endforelse</tbody></table></div>
</div></div></x-app-layout>