<?php

/**
 * Customer-facing marketing and support destinations. Keeping these in config
 * means the whole site can be re-branded without editing Blade templates.
 */
return [

    'support_email' => env('MARKETING_SUPPORT_EMAIL', 'support@stp-saas.test'),
    'sales_email' => env('MARKETING_SALES_EMAIL', 'sales@stp-saas.test'),
    'demo_email' => env('MARKETING_DEMO_EMAIL', env('MARKETING_SALES_EMAIL', 'sales@stp-saas.test')),

    'support_phone' => env('MARKETING_SUPPORT_PHONE', '+880 1700 000000'),

    // Public links shown in the footer/help centre. Keep them relative unless
    // you host the docs on a separate domain.
    'docs_url' => env('MARKETING_DOCS_URL', '/help'),
    'status_url' => env('MARKETING_STATUS_URL', '/health'),

    'demo' => [
        // Throttle demo requests per minute per IP.
        'throttle_per_minute' => (int) env('MARKETING_DEMO_THROTTLE', 3),
    ],

];
