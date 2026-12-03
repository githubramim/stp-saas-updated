<?php

/**
 * Commercial SaaS layer configuration (Part 2).
 *
 * Plans own their own limits/features in the database; this file holds the
 * platform-wide billing behaviour: which gateway to use, how long the grace
 * period is, what each metered metric is called, and the human labels for the
 * feature flags stored on plans.
 */
return [

    'currency' => env('BILLING_CURRENCY', 'BDT'),

    // sslcommerz or manual. Individual invoices can still choose a gateway.
    'default_gateway' => env('BILLING_GATEWAY', 'sslcommerz'),

    // A failing payment keeps the tenant in read/write access for this long
    // before the subscription is expired and access is suspended.
    'grace_days' => (int) env('BILLING_GRACE_DAYS', 7),

    // Generate renewal notices this many days before period end.
    'renewal_notice_days' => (int) env('BILLING_RENEWAL_NOTICE_DAYS', 3),

    // Platform invoices are due this many days after issue.
    'invoice_due_days' => (int) env('BILLING_INVOICE_DUE_DAYS', 7),

    // Annual billing is 10x the monthly price (two months free).
    'annual_multiplier' => (int) env('BILLING_ANNUAL_MULTIPLIER', 10),

    'invoice_prefix' => env('BILLING_INVOICE_PREFIX', 'PINV'),

    'gateways' => [

        'sslcommerz' => [
            'label' => 'SSLCommerz (cards, bKash, Nagad, Rocket)',
            'store_id' => env('SSLCOMMERZ_STORE_ID'),
            'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
            'sandbox' => (bool) env('SSLCOMMERZ_SANDBOX', true),
            'sandbox_url' => 'https://sandbox.sslcommerz.com',
            'live_url' => 'https://securepay.sslcommerz.com',
            'timeout' => (int) env('SSLCOMMERZ_TIMEOUT', 20),
        ],

        'manual' => [
            'label' => 'Bank transfer / manual settlement',
        ],

    ],

    /*
    | Default metric labels used by the middleware messages and billing UI.
    | Keep the keys aligned with App\Services\Billing\PlanLimitService.
    */
    'metrics' => [
        'students' => 'Students',
        'branches' => 'Branches',
        'users' => 'Staff users',
        'storage_mb' => 'Storage (MB)',
        'sms' => 'SMS credits',
    ],

    /*
    | Feature flags are stored as an array of keys on plans.features. A plan
    | without any configured features is treated as unrestricted so legacy
    | plan rows keep working.
    */
    'features' => [
        'admissions' => 'Admissions',
        'attendance' => 'Attendance',
        'fees' => 'Enrollment & fees',
        'exams' => 'Exams & results',
        'reports' => 'Reports',
        'finance' => 'Accounts, finance & P&L',
        'payroll' => 'Payroll',
        'crm' => 'Leads & CRM',
        'branches' => 'Multi-branch management',
        'question_bank' => 'Question bank & online assessments',
        'sms' => 'SMS notifications',
        'support' => 'Priority support',
    ],

];
