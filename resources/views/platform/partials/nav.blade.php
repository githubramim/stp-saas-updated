<div class="mb-5 flex flex-wrap items-center gap-2">
    <a href="{{ route('platform.dashboard') }}"
       class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.dashboard') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
        <i class="bi bi-speedometer2"></i> {{ __('Revenue dashboard') }}
    </a>
    <a href="{{ route('platform.tenants.index') }}"
       class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.tenants.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
        <i class="bi bi-buildings"></i> {{ __('Tenants') }}
    </a>
    <a href="{{ route('platform.plans.index') }}"
       class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.plans.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
        <i class="bi bi-layers"></i> {{ __('Plans') }}
    </a>
    <a href="{{ route('platform.invoices.index') }}"
       class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.invoices.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
        <i class="bi bi-receipt"></i> {{ __('Invoices') }}
    </a>
    <a href="{{ route('platform.demo-requests.index') }}"
       class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.demo-requests.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
        <i class="bi bi-calendar2-check"></i> {{ __('Demo requests') }}
    </a>
    <span class="ms-auto inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-indigo-700">
        <i class="bi bi-shield-lock-fill"></i> {{ __('Platform console') }}
    </span>
</div>
