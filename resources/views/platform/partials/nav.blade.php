<div class="mb-5 flex flex-wrap items-center gap-2">
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.dashboard.view'))
        <a href="{{ route('platform.dashboard') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.dashboard') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-speedometer2"></i> {{ __('Revenue dashboard') }}
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.tenants.view'))
        <a href="{{ route('platform.tenants.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.tenants.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-buildings"></i> {{ __('Tenants') }}
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.plans.view'))
        <a href="{{ route('platform.plans.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.plans.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-layers"></i> {{ __('Plans') }}
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.billing.view'))
        <a href="{{ route('platform.invoices.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.invoices.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-receipt"></i> {{ __('Invoices') }}
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.support.view'))
        <a href="{{ route('platform.support.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.support.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-life-preserver"></i> {{ __('Support') }}
            @if(($openTicketCount ?? 0) > 0)
                <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-100 px-1.5 text-[10px] font-bold text-rose-700">{{ $openTicketCount }}</span>
            @endif
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.communication.view'))
        <a href="{{ route('platform.announcements.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.announcements.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-megaphone"></i> {{ __('Announcements') }}
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.demo-requests.view'))
        <a href="{{ route('platform.demo-requests.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.demo-requests.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-calendar2-check"></i> {{ __('Demo requests') }}
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.users.view'))
        <a href="{{ route('platform.users.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.users.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-people"></i> {{ __('Users & access') }}
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.audit.view'))
        <a href="{{ route('platform.audit.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.audit.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-shield-check"></i> {{ __('Audit & security') }}
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.health.view'))
        <a href="{{ route('platform.health.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.health.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-heart-pulse"></i> {{ __('System health') }}
        </a>
    @endif
    @if(\App\Support\PlatformPermissions::allows(auth()->user(), 'platform.settings.manage'))
        <a href="{{ route('platform.settings.index') }}"
           class="inline-flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-semibold transition {{ request()->routeIs('platform.settings.*') ? 'bg-slate-900 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900' }}">
            <i class="bi bi-sliders"></i> {{ __('Settings') }}
        </a>
    @endif
    <span class="ms-auto inline-flex items-center gap-1.5 rounded-full border border-indigo-200 bg-indigo-50 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-indigo-700">
        <i class="bi bi-shield-lock-fill"></i> {{ __('Platform console') }}
    </span>
</div>
