<div class="mb-5 flex flex-wrap items-center gap-2">
    <a href="{{ route('billing.index') }}"
       class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('billing.index') ? 'bg-indigo-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700' }}">
        <i class="bi bi-speedometer2"></i> {{ __('Overview') }}
    </a>
    <a href="{{ route('billing.plans') }}"
       class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('billing.plans') ? 'bg-indigo-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700' }}">
        <i class="bi bi-stars"></i> {{ __('Plans & upgrade') }}
    </a>
    <a href="{{ route('billing.invoices') }}"
       class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('billing.invoices') || request()->routeIs('billing.invoice') ? 'bg-indigo-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-700' }}">
        <i class="bi bi-receipt"></i> {{ __('Invoices') }}
    </a>
</div>
