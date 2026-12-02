<x-app-layout><x-slot name="header"><h2 class="text-lg font-semibold text-slate-800">Chart of Accounts</h2></x-slot>
<div class="py-6"><div class="max-w-7xl mx-auto px-4 space-y-4">@include('accounts.partials.nav')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="bg-white border rounded-xl p-4"><form method="POST" action="{{ route('accounts.coa.store') }}" class="row g-2">@csrf
<div class="col-md-2"><input name="code" class="form-control" placeholder="Code" required></div><div class="col-md-3"><input name="name" class="form-control" placeholder="Account name" required></div>
<div class="col-md-2"><select name="type" class="form-select">@foreach(['asset','liability','equity','revenue','expense'] as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach</select></div>
<div class="col-md-2"><input name="sub_type" class="form-control" placeholder="Sub type"></div>
<div class="col-md-2"><select name="normal_balance" class="form-select"><option value="debit">Debit</option><option value="credit">Credit</option></select></div>
<div class="col-md-1"><button class="btn btn-primary w-100">Add</button></div></form></div>
<div class="bg-white border rounded-xl p-4 table-responsive"><table class="table table-sm"><thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Sub Type</th><th>Normal</th><th>System</th></tr></thead><tbody>@foreach($accounts as $a)<tr><td>{{ $a->code }}</td><td>{{ $a->name }}</td><td>{{ ucfirst($a->type) }}</td><td>{{ $a->sub_type }}</td><td>{{ $a->normal_balance }}</td><td>{{ $a->is_system?'Yes':'No' }}</td></tr>@endforeach</tbody></table></div>
</div></div></x-app-layout>