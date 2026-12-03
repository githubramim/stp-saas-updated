@extends('layouts.marketing')

@section('title', 'Book a demo — '.config('app.name', 'STP SaaS'))
@section('description', 'See how STP SaaS runs admissions, attendance, exams, fees and payroll for your training institute.')

@section('content')
<section class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[0.9fr_1.1fr] lg:py-20">
    <div>
        <span class="inline-flex items-center gap-2 rounded-full border border-indigo-400/30 bg-indigo-400/10 px-3.5 py-1.5 text-xs font-bold text-indigo-300">
            <i class="bi bi-calendar2-check"></i> 30-minute walkthrough
        </span>
        <h1 class="mt-5 text-4xl font-black tracking-tight text-white">See your institute running on autopilot</h1>
        <p class="mt-4 text-base leading-relaxed text-slate-300">
            We'll show you admissions, attendance, exams, certificates, fee collection and payroll using
            a sample institute like yours — and answer every question.
        </p>

        <ul class="mt-7 space-y-3 text-sm text-slate-300">
            <li class="flex items-start gap-2"><i class="bi bi-check-circle-fill mt-0.5 text-emerald-400"></i> A live tenant you can keep for 14 days</li>
            <li class="flex items-start gap-2"><i class="bi bi-check-circle-fill mt-0.5 text-emerald-400"></i> Help importing your existing student list</li>
            <li class="flex items-start gap-2"><i class="bi bi-check-circle-fill mt-0.5 text-emerald-400"></i> Clear pricing and a plan recommendation</li>
            <li class="flex items-start gap-2"><i class="bi bi-check-circle-fill mt-0.5 text-emerald-400"></i> No pressure, no credit card</li>
        </ul>

        <div class="mt-8 rounded-2xl border border-white/10 bg-white/5 p-5 text-sm text-slate-300">
            <p class="font-semibold text-white">Prefer email?</p>
            <p class="mt-1">Write to <a href="mailto:{{ config('marketing.sales_email') }}" class="font-semibold text-indigo-300">{{ config('marketing.sales_email') }}</a> or call {{ config('marketing.support_phone') }}.</p>
        </div>
    </div>

    <div class="rounded-3xl border border-white/10 bg-white p-7 text-slate-800 shadow-2xl">
        <h2 class="text-xl font-black text-slate-900">Request your demo</h2>
        <p class="mt-1 text-sm text-slate-500">We reply within one business day.</p>

        @if(session('success'))
            <div class="mt-5 rounded-xl border-l-4 border-emerald-500 bg-emerald-50 p-4 text-sm text-emerald-700">
                <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('demo.store') }}" class="mt-5 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="text-xs font-bold uppercase tracking-wider text-slate-500">Your name *</label>
                    <input id="name" name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="role" class="text-xs font-bold uppercase tracking-wider text-slate-500">Role</label>
                    <input id="role" name="role" value="{{ old('role') }}" placeholder="Principal, Director…" class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('role')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="institute_name" class="text-xs font-bold uppercase tracking-wider text-slate-500">Institute name *</label>
                <input id="institute_name" name="institute_name" value="{{ old('institute_name') }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('institute_name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="email" class="text-xs font-bold uppercase tracking-wider text-slate-500">Email *</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('email')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="phone" class="text-xs font-bold uppercase tracking-wider text-slate-500">Phone</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('phone')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div>
                <label for="message" class="text-xs font-bold uppercase tracking-wider text-slate-500">What would you like to see?</label>
                <textarea id="message" name="message" rows="4" class="mt-1 w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('message') }}</textarea>
                @error('message')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>

            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-fuchsia-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-500/30 hover:brightness-110">
                <i class="bi bi-send"></i> Request demo
            </button>
            <p class="text-center text-xs text-slate-400">By submitting you agree to our <a href="{{ route('legal.privacy') }}" class="underline">Privacy Policy</a>.</p>
        </form>
    </div>
</section>
@endsection
