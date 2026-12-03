@extends('layouts.marketing')

@section('title', 'Help centre — '.config('app.name', 'STP SaaS'))
@section('description', 'Setup guides, frequently asked questions and support contacts for STP SaaS.')

@section('content')
<section class="border-b border-white/10">
    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6">
        <h1 class="text-4xl font-black tracking-tight text-white">Help centre</h1>
        <p class="mt-3 max-w-2xl text-base text-slate-300">
            Everything you need to set up your institute, import students and get paid.
            Can't find an answer? We reply to every message.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="mailto:{{ config('marketing.support_email') }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-indigo-500 to-fuchsia-600 px-5 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-500/30">
                <i class="bi bi-envelope"></i> Email support
            </a>
            <a href="{{ route('demo.create') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/5 px-5 py-2.5 text-sm font-bold text-white hover:bg-white/10">
                <i class="bi bi-calendar2-check"></i> Book a walkthrough
            </a>
        </div>
    </div>
</section>

<section class="mx-auto grid max-w-7xl gap-6 px-4 py-14 sm:px-6 lg:grid-cols-3">
    @php
        $guides = [
            ['icon' => 'bi-rocket-takeoff', 'title' => 'First 10 minutes', 'text' => 'Create your institute, add a logo, then add your first course and batch from the setup checklist.'],
            ['icon' => 'bi-person-plus', 'title' => 'Invite your team', 'text' => 'Add trainers and staff from Setup → Invite staff. They receive a secure link to set their own password.'],
            ['icon' => 'bi-cash-coin', 'title' => 'Collect fees', 'text' => 'Create a fee plan on the student profile, take payments, and send SMS reminders automatically.'],
            ['icon' => 'bi-journal-check', 'title' => 'Run exams', 'text' => 'Build a question bank, schedule an exam and publish results with marks and certificates.'],
            ['icon' => 'bi-buildings', 'title' => 'Add a branch', 'text' => 'Growth and Enterprise plans can add branches and switch between them from the top bar.'],
            ['icon' => 'bi-cloud-arrow-down', 'title' => 'Export your data', 'text' => 'Every institute can request a full JSON export. Platform administrators can also download it.'],
        ];
    @endphp

    @foreach($guides as $guide)
        <div class="rounded-2xl border border-white/10 bg-white/5 p-6">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-500/15 text-indigo-300"><i class="bi {{ $guide['icon'] }} text-lg"></i></span>
            <h2 class="mt-4 font-bold text-white">{{ $guide['title'] }}</h2>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-400">{{ $guide['text'] }}</p>
        </div>
    @endforeach
</section>

<section class="mx-auto max-w-4xl px-4 pb-16 sm:px-6">
    <h2 class="text-2xl font-black text-white">Frequently asked questions</h2>
    <div class="mt-6 space-y-3">
        @php
            $faqs = [
                ['q' => 'Do I need a credit card to start?', 'a' => 'No. Every new institute gets a 14-day free trial of the Starter plan without a card. You can upgrade from Billing & Usage at any time.'],
                ['q' => 'Can I change my plan later?', 'a' => 'Yes. Upgrades take effect immediately and downgrades at the end of the current period. Limits apply to enrolled students only.'],
                ['q' => 'Which payment methods do you accept?', 'a' => 'Cards, bKash, Nagad and Rocket through SSLCommerz, plus bank transfer for annual and enterprise contracts.'],
                ['q' => 'Where is my data stored?', 'a' => 'Each institute is isolated at the database query layer. Only your users and authorised platform staff can access your records.'],
                ['q' => 'What happens when my trial ends?', 'a' => 'You keep access during a short grace period while we remind you. After that the account is suspended until a plan is activated.'],
                ['q' => 'Can I export or delete my data?', 'a' => 'Yes. Download a full JSON export from the platform console, and request permanent deletion which removes all tenant records.'],
            ];
        @endphp
        @foreach($faqs as $faq)
            <details class="group rounded-2xl border border-white/10 bg-white/5 p-5">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-white">
                    {{ $faq['q'] }}
                    <i class="bi bi-chevron-down text-slate-400 transition group-open:rotate-180"></i>
                </summary>
                <p class="mt-3 text-sm leading-relaxed text-slate-400">{{ $faq['a'] }}</p>
            </details>
        @endforeach
    </div>

    <div class="mt-10 rounded-2xl border border-indigo-400/30 bg-indigo-500/10 p-6 text-center">
        <h3 class="font-bold text-white">Still stuck?</h3>
        <p class="mt-1 text-sm text-slate-300">Email <a href="mailto:{{ config('marketing.support_email') }}" class="font-semibold text-indigo-300">{{ config('marketing.support_email') }}</a> or call {{ config('marketing.support_phone') }}.</p>
    </div>
</section>
@endsection
