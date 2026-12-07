<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tenant workspace domain
    |--------------------------------------------------------------------------
    |
    | When TENANT_BASE_DOMAIN is set (for example "trainingpro.com"), every
    | tenant gets a generated workspace at "{subdomain}.trainingpro.com".
    | Leaving it empty keeps the app on a single host (useful for local
    | development and existing installations).
    |
    */

    'base_domain' => trim((string) env('TENANT_BASE_DOMAIN', '')),

    'scheme' => env('TENANT_SCHEME', 'https'),

    /*
    |--------------------------------------------------------------------------
    | Reserved subdomains
    |--------------------------------------------------------------------------
    |
    | These labels are used by the platform itself (marketing, API, support)
    | and must never be assigned to a tenant workspace.
    |
    */

    'reserved' => [
        'www', 'app', 'api', 'admin', 'platform', 'mail', 'support', 'help',
        'portal', 'dashboard', 'staging', 'dev', 'test', 'billing', 'status',
        'docs', 'blog', 'cdn', 'assets', 'static',
    ],

];
