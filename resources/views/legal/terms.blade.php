@extends('layouts.marketing')

@section('title', 'Terms of Service — '.config('app.name', 'STP SaaS'))
@section('description', 'The terms that govern use of the STP SaaS training institute platform.')

@section('content')
<article class="mx-auto max-w-3xl px-4 py-14 text-slate-300 sm:px-6">
    <p class="text-xs font-bold uppercase tracking-widest text-indigo-300">Legal</p>
    <h1 class="mt-2 text-4xl font-black tracking-tight text-white">Terms of Service</h1>
    <p class="mt-2 text-sm text-slate-400">Last updated: {{ date('F Y') }}</p>

    <div class="mt-8 space-y-7 text-sm leading-relaxed">
        <section>
            <h2 class="text-lg font-bold text-white">1. The service</h2>
            <p class="mt-2">{{ config('app.name', 'STP SaaS') }} provides a hosted management platform for training institutes, including admissions, attendance, examinations, certificates, fees, accounts and payroll. By creating an account you agree to these terms on behalf of your institute.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">2. Accounts and security</h2>
            <p class="mt-2">You are responsible for keeping administrator credentials secure and for the acts of users you invite. Notify us immediately at <a href="mailto:{{ config('marketing.support_email') }}" class="text-indigo-300 underline">{{ config('marketing.support_email') }}</a> if you suspect unauthorised access.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">3. Trials, plans and payment</h2>
            <p class="mt-2">New institutes receive a 14-day free trial. Paid plans are billed monthly or annually in advance. Plan limits (students, branches, staff, storage and SMS) apply as described on the pricing page. Failure to pay may result in suspension after a grace period, but your data is retained in line with our retention policy.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">4. Acceptable use</h2>
            <p class="mt-2">You agree not to misuse the service, attempt to access another institute's data, upload unlawful content, or use the platform to send unsolicited messages. We may suspend accounts that threaten the security or stability of the service.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">5. Your data</h2>
            <p class="mt-2">You own the student, staff and financial records you enter. We process them only to provide the service, as described in our <a href="{{ route('legal.privacy') }}" class="text-indigo-300 underline">Privacy Policy</a>. You can export your data at any time and request permanent deletion when you leave.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">6. Availability and support</h2>
            <p class="mt-2">We aim for high availability but do not guarantee uninterrupted service. Planned maintenance is announced in advance where possible. Support is provided by email and phone during business hours, with priority support on the Enterprise plan.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">7. Liability</h2>
            <p class="mt-2">To the maximum extent permitted by law, our aggregate liability for any claim is limited to the fees you paid in the three months before the claim. We are not liable for indirect or consequential loss.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">8. Changes and termination</h2>
            <p class="mt-2">We may update these terms and will post the new version on this page. You may cancel at any time; access continues until the end of the paid period. We may terminate accounts that materially breach these terms.</p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-white">9. Contact</h2>
            <p class="mt-2">Questions about these terms: <a href="mailto:{{ config('marketing.support_email') }}" class="text-indigo-300 underline">{{ config('marketing.support_email') }}</a>.</p>
        </section>
    </div>
</article>
@endsection
