@php
    $tabs = [
        ['route'=>'accounts.dashboard','label'=>'Dashboard','icon'=>'bi-speedometer2'],
        ['route'=>'accounts.income','label'=>'Income','icon'=>'bi-cash-coin'],
        ['route'=>'accounts.expenses','label'=>'Expenses','icon'=>'bi-receipt'],
        ['route'=>'accounts.categories','label'=>'Categories','icon'=>'bi-tags'],
        ['route'=>'accounts.accounts','label'=>'Cash & Bank','icon'=>'bi-bank'],
        ['route'=>'accounts.invoices','label'=>'Invoices','icon'=>'bi-file-earmark-text'],
        ['route'=>'accounts.salaries','label'=>'Payroll','icon'=>'bi-people'],
        ['route'=>'accounts.reports','label'=>'Reports','icon'=>'bi-bar-chart-line'],
        ['route'=>'accounts.tax','label'=>'VAT/Tax','icon'=>'bi-percent'],
        ['route'=>'accounts.assets-liabilities','label'=>'Assets/Liabilities','icon'=>'bi-building'],
        ['route'=>'accounts.coa','label'=>'COA','icon'=>'bi-diagram-3'],
        ['route'=>'accounts.journals','label'=>'Journals','icon'=>'bi-journal-text'],
        ['route'=>'accounts.audit','label'=>'Audit','icon'=>'bi-shield-check'],
    ];
@endphp
<div class="no-print mb-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
    <div class="flex min-w-max gap-1.5">
        @foreach($tabs as $tab)
            <a href="{{ route($tab['route']) }}" class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold transition {{ request()->routeIs($tab['route']) ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800' }}">
                <i class="bi {{ $tab['icon'] }}"></i><span>{{ __($tab['label']) }}</span>
            </a>
        @endforeach
    </div>
</div>