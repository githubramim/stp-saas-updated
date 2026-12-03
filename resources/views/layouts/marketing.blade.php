<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full" data-theme-default="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', config('app.name', 'STP SaaS').' — run your training institute from one place.')">
    <title>@yield('title', config('app.name', 'STP SaaS'))</title>

    @include('partials.theme-init')

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="theme-brand min-h-full bg-slate-950 font-sans text-slate-100 antialiased">
    <header class="sticky top-0 z-50 border-b border-white/10 bg-slate-950/80 backdrop-blur">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
            <a href="/" class="flex items-center gap-2.5">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-fuchsia-600 text-sm font-black text-white shadow-lg shadow-indigo-500/30">ST</span>
                <span class="text-base font-extrabold tracking-tight text-white">
                    {{ config('app.name', 'STP SaaS') }}
                    <span class="block text-[10px] font-semibold uppercase tracking-[0.2em] text-slate-400">Training Portal</span>
                </span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-semibold text-slate-300 lg:flex">
                <a href="{{ route('pricing') }}" class="transition hover:text-white">Pricing</a>
                <a href="{{ route('help') }}" class="transition hover:text-white">Help</a>
                <a href="{{ route('demo.create') }}" class="transition hover:text-white">Book a demo</a>
                <a href="{{ route('apply') }}" class="transition hover:text-white">Apply</a>
            </nav>

            <div class="flex items-center gap-2">
                <x-theme-toggle variant="dark" />

                @auth
                    <a href="{{ url('/dashboard') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-indigo-500 to-fuchsia-600 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-500/30 transition hover:brightness-110">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="hidden rounded-xl px-4 py-2.5 text-sm font-bold text-slate-200 transition hover:bg-white/10 sm:inline-flex">Login</a>
                    <a href="{{ route('register') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-indigo-500 to-fuchsia-600 px-4 py-2.5 text-sm font-bold text-white shadow-lg shadow-indigo-500/30 transition hover:brightness-110">
                        <i class="bi bi-person-plus-fill"></i> Start free
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="border-t border-white/10 bg-slate-950 py-10 text-slate-400">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 md:grid-cols-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-fuchsia-600 text-xs font-black text-white">ST</span>
                    <span class="text-sm font-extrabold text-white">{{ config('app.name', 'STP SaaS') }}</span>
                </div>
                <p class="mt-3 max-w-sm text-sm leading-relaxed">Admissions, attendance, exams, certificates, accounts and payroll — one portal for technical training institutes.</p>
            </div>
            <div class="text-sm">
                <p class="mb-3 text-xs font-bold uppercase tracking-widest text-slate-500">Product</p>
                <ul class="space-y-2">
                    <li><a href="{{ route('pricing') }}" class="hover:text-white">Pricing</a></li>
                    <li><a href="{{ route('demo.create') }}" class="hover:text-white">Book a demo</a></li>
                    <li><a href="{{ route('help') }}" class="hover:text-white">Help centre</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-white">Create an account</a></li>
                </ul>
            </div>
            <div class="text-sm">
                <p class="mb-3 text-xs font-bold uppercase tracking-widest text-slate-500">Company</p>
                <ul class="space-y-2">
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-white">Terms of Service</a></li>
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-white">Privacy Policy</a></li>
                    <li><a href="mailto:{{ config('marketing.support_email') }}" class="hover:text-white">{{ config('marketing.support_email') }}</a></li>
                </ul>
            </div>
        </div>
        <div class="mx-auto mt-8 max-w-7xl border-t border-white/5 px-4 pt-6 text-xs sm:px-6">
            © {{ date('Y') }} {{ config('app.name', 'STP SaaS') }} · All rights reserved
        </div>
    </footer>
</body>
</html>
