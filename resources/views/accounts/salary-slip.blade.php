<x-app-layout><x-slot name="header"><div class="flex justify-between items-center"><h2 class="text-lg font-semibold text-slate-800">Salary Slip</h2><button onclick="window.print()" class="btn btn-outline-secondary btn-sm">Print</button></div></x-slot>
<div class="py-6"><div class="max-w-3xl mx-auto px-4">@include('accounts.partials.nav')
<div class="bg-white border rounded-xl p-5"><div class="flex justify-between mb-4"><div><h3 class="font-bold text-xl">Salary Slip</h3><div class="text-sm text-slate-500">{{ $salarySheet->slip_number }}</div></div><div class="text-right text-sm"><div>Month: {{ $salarySheet->monthLabel() }}</div><div>Status: {{ ucfirst($salarySheet->status) }}</div></div></div>
<div class="mb-4"><div><strong>Employee:</strong> {{ $salarySheet->user?->name }}</div><div><strong>Email:</strong> {{ $salarySheet->user?->email }}</div></div>
<table class="table table-sm"><tbody>
<tr><th>Basic Salary</th><td class="text-end">{{ number_format($salarySheet->basic_salary,2) }}</td></tr>
<tr><th>Allowance</th><td class="text-end">{{ number_format($salarySheet->allowance,2) }}</td></tr>
<tr><th>Bonus</th><td class="text-end">{{ number_format($salarySheet->bonus,2) }}</td></tr>
<tr><th>Overtime</th><td class="text-end">{{ number_format($salarySheet->overtime,2) }}</td></tr>
<tr><th>Deduction</th><td class="text-end">-{{ number_format($salarySheet->deduction,2) }}</td></tr>
<tr><th>Advance Salary</th><td class="text-end">-{{ number_format($salarySheet->advance_salary,2) }}</td></tr>
<tr class="fw-bold border-top"><th>Net Salary</th><td class="text-end">{{ number_format($salarySheet->net_salary,2) }}</td></tr>
</tbody></table>
<div class="text-sm text-slate-500">Paid on: {{ optional($salarySheet->paid_on)->format('Y-m-d') ?: '—' }} | Method: {{ $salarySheet->payment_method ?: '—' }}</div>
</div></div></div></x-app-layout>