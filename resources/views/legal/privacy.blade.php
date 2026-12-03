@extends('layouts.marketing')

@section('title', 'Privacy Policy — '.config('app.name', 'STP SaaS'))
@section('description', 'How STP SaaS collects, uses, protects and deletes institute and student data.')

@section('content')
<article class="mx-auto max-w-3xl px-4 py-14 text-slate-300 sm:px-6">
    <p class="text-xs font-bold uppercase tracking-widest text-indigo-300">Legal</p>
    <h1 class="mt-2 text-4xl font-black tracking-tight text-white">Privacy Policy</h1>
    <p class="mt-2 text-sm text-slate-400">Last updated: {{ date('F Y') }}</p>

    <div class="mt-8 space-y-7 text-sm leading-relaxed">
        <section>
            <h2 class="text-lg font-bold text-white">1. Who we are</h2>
            <p class="mt-2">{{ config('app.name', 'STP SaaS') }} provides software to training institutes. The institute is the data controller for its students and staff; we act as a processor on its instructions.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">2. What we collect</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Account details: name, email, phone, institute name and role.</li>
                <li>Institute records you enter: students, guardians, attendance, exams, fees, payroll and documents.</li>
                <li>Technical data: IP address, browser, device and error diagnostics needed to run the service.</li>
                <li>Billing data: plan, invoices and payment references. Card data is handled by our payment gateway, not stored by us.</li>
            </ul>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">3. Why we use it</h2>
            <p class="mt-2">To provide and secure the platform, process payments, send service messages and SMS you request, provide support, meet legal obligations and improve reliability. We do not sell personal data.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">4. Sharing</h2>
            <p class="mt-2">We share data only with processors that help us operate the service — hosting, object storage, email/SMS delivery, payment gateways and error monitoring — under written agreements. We may disclose data where required by law.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">5. Retention</h2>
            <p class="mt-2">Institute data is kept while the account is active. After cancellation it is retained for a short recovery window and then deleted or anonymised. Audit logs are kept for {{ config('compliance.audit_retention_days') }} days. Backups roll off according to the configured retention window.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">6. Your rights</h2>
            <p class="mt-2">You can access, correct, export or request deletion of personal data. Institute administrators can download a full JSON export from the platform console. To exercise a right, contact <a href="mailto:{{ config('marketing.support_email') }}" class="text-indigo-300 underline">{{ config('marketing.support_email') }}</a>; we respond within 30 days.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">7. Security</h2>
            <p class="mt-2">Data is isolated per institute, access is role-based, administrator accounts require two-factor authentication, and traffic is encrypted in transit. Backups are encrypted at rest where the storage provider supports it and are tested with regular restore drills.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">8. Cookies</h2>
            <p class="mt-2">We use essential cookies for login sessions and CSRF protection. We do not use advertising cookies.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">9. Contact</h2>
            <p class="mt-2">Privacy questions: <a href="mailto:{{ config('marketing.support_email') }}" class="text-indigo-300 underline">{{ config('marketing.support_email') }}</a> · {{ config('marketing.support_phone') }}.</p>
        </section>
    </div>
</article>
@endsection
