@extends('layouts.marketing')

@section('title', 'Pricing — '.config('app.name', 'STP SaaS'))
@section('description', 'Simple monthly plans for training institutes. Start with a 14-day free trial, no card required.')

@section('content')
<section class="relative overflow-hidden border-b border-white/10">
    <div class="pointer-events-none absolute -top-32 left-1/2 h-96 w-[46rem] -translate-x-1/2 rounded-full bg-indigo-600/20 blur-3xl"></div>
    <div class="relative mx-auto max-w-7xl px-4 py-16 text-center sm:px-6 lg:py-20">
        <span class="inline-flex items-center gap-2 rounded-full border border-indigo-400/30 bg-indigo-400/10 px-3.5 py-1.5 text-xs font-bold text-indigo-300">
            <i class="bi bi-stars"></i> 14-day free trial · No card required
        </span>
        <h1 class="mt-5 text-4xl font-black tracking-tight text-white sm:text-5xl">Pricing that grows with your institute</h1>
        <p class="mx-auto mt-4 max-w-2xl text-base leading-relaxed text-slate-300">
            Every plan includes admissions, attendance, exams, certificates, SMS and reports.
            Upgrade when you need finance, payroll, CRM or multiple branches.
        </p>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-14 sm:px-6">
    @if($plans->isEmpty())
        <div class="rounded-2xl border border-white/10 bg-white/5 p-8 text-center text-slate-300">
            Plans are being updated. <a href="{{ route('demo.create') }}" class="font-semibold text-indigo-300 hover:text-indigo-200">Contact us</a> for a quote.
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            @foreach($plans as $plan)
                @php
                    $isFeatured = $plan->is_featured;
                    $featureList = is_array($plan->features) && $plan->features !== []
                        ? array_values(array_intersect(array_keys($features), $plan->features))
                        : array_keys($features);
                    $annual = (float) $plan->price * max(1, $annualMultiplier);
                @endphp
                <div class="relative flex flex-col rounded-3xl border {{ $isFeatured ? 'border-indigo-400/60 bg-gradient-to-b from-indigo-500/15 to-white/5 shadow-2xl shadow-indigo-500/20' : 'border-white/10 bg-white/5' }} p-7">
                    @if($isFeatured)
                        <span class="absolute -top-3 left-1/2 -translate-x-1/2 rounded-full bg-gradient-to-r from-indigo-500 to-fuchsia-600 px-3.5 py-1 text-[10px] font-black uppercase tracking-widest text-white shadow-lg">
                            Most popular
                        </span>
                    @endif

                    <h2 class="text-lg font-extrabold text-white">{{ $plan->name }}</h2>
                    <p class="mt-1 min-h-[2.5rem] text-sm text-slate-400">{{ $plan->description }}</p>

                    <div class="mt-5 flex items-end gap-1.5">
                        <span class="text-4xl font-black text-white">{{ $plan->currency === 'BDT' ? '৳' : $plan->currency }} {{ number_format((float) $plan->price, 0) }}</span>
                        <span class="pb-1 text-sm text-slate-400">/ month</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-400">
                        or {{ $plan->currency === 'BDT' ? '৳' : $plan->currency }} {{ number_format($annual, 0) }} billed annually
                    </p>

                    <ul class="mt-6 flex-1 space-y-2.5 text-sm text-slate-300">
                        <li class="flex items-start gap-2">
                            <i class="bi bi-check-circle-fill mt-0.5 text-emerald-400"></i>
                            {{ $plan->max_students ? number_format($plan->max_students).' enrolled students' : 'Unlimited students' }}
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="bi bi-check-circle-fill mt-0.5 text-emerald-400"></i>
                            {{ $plan->max_branches ? $plan->max_branches.' branch'.($plan->max_branches > 1 ? 'es' : '') : 'Unlimited branches' }}
                        </li>
                        <li class="flex items-start gap-2">
                            <i class="bi bi-check-circle-fill mt-0.5 text-emerald-400"></i>
                            {{ $plan->max_users ? $plan->max_users.' staff accounts' : 'Unlimited staff accounts' }}
                        </li>
                        @foreach($featureList as $feature)
                            <li class="flex items-start gap-2">
                                <i class="bi bi-check2 mt-0.5 text-indigo-300"></i>
                                {{ $features[$feature] ?? ucfirst(str_replace('_', ' ', $feature)) }}
                            </li>
                        @endforeach
                    </ul>

                    <a href="{{ route('register') }}"
                       class="mt-7 inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-bold transition {{ $isFeatured ? 'bg-gradient-to-r from-indigo-500 to-fuchsia-600 text-white shadow-lg shadow-indigo-500/30 hover:brightness-110' : 'border border-white/20 bg-white/5 text-white hover:border-white/40 hover:bg-white/10' }}">
                        Start free trial <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            @endforeach
        </div>
    @endif

    <div class="mt-14 grid gap-6 rounded-3xl border border-white/10 bg-white/5 p-7 md:grid-cols-3">
        <div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-500/15 text-emerald-300"><i class="bi bi-shield-check"></i></div>
            <h3 class="mt-3 font-bold text-white">No lock-in</h3>
            <p class="mt-1 text-sm text-slate-400">Change or cancel your plan any time. Your data stays yours and can be exported.</p>
        </div>
        <div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-500/15 text-indigo-300"><i class="bi bi-people"></i></div>
            <h3 class="mt-3 font-bold text-white">Built for training institutes</h3>
            <p class="mt-1 text-sm text-slate-400">Admissions, batches, attendance, exams, certificates, fees and payroll in one place.</p>
        </div>
        <div>
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-fuchsia-500/15 text-fuchsia-300"><i class="bi bi-headset"></i></div>
            <h3 class="mt-3 font-bold text-white">Human support</h3>
            <p class="mt-1 text-sm text-slate-400">Onboarding help by email and phone, plus priority support on Enterprise.</p>
        </div>
    </div>

    <div class="mt-10 text-center">
        <p class="text-sm text-slate-400">Need a custom plan, multiple campuses or a purchase order?</p>
        <a href="{{ route('demo.create') }}" class="mt-2 inline-flex items-center gap-2 text-sm font-bold text-indigo-300 hover:text-indigo-200">
            Talk to our team <i class="bi bi-arrow-right"></i>
        </a>
    </div>
</section>
@endsection
