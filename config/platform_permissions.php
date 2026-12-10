<?php

/**
 * Platform-console ability matrix.
 *
 * This is deliberately separate from config/permissions.php: tenant roles
 * govern what a customer can do inside their own institute, while these roles
 * govern what a platform operator can do across every tenant.
 *
 * Roles are stored on users.platform_role. The legacy is_super_admin flag is
 * still the membership check, and a super admin without an explicit role is
 * treated as the "owner" (see App\Support\PlatformPermissions), so existing
 * operators keep their full access after the upgrade.
 */
return [

    'abilities' => [
        'platform.dashboard.view',
        'platform.tenants.view',
        'platform.tenants.create',
        'platform.tenants.manage',
        'platform.tenants.domains',
        'platform.tenants.export',
        'platform.tenants.impersonate',
        'platform.tenants.delete',
        'platform.tenants.restore',
        'platform.tenants.purge',
        'platform.plans.view',
        'platform.plans.manage',
        'platform.billing.view',
        'platform.billing.manage',
        'platform.support.view',
        'platform.support.manage',
        'platform.communication.view',
        'platform.communication.manage',
        'platform.demo-requests.view',
        'platform.demo-requests.manage',
        'platform.audit.view',
        'platform.settings.manage',
        'platform.users.view',
        'platform.users.manage',
        'platform.health.view',
        'platform.health.manage',
    ],

    'roles' => [

        // Full control of the platform, including irreversible tenant purges.
        'owner' => ['*'],

        // Customer support: inspect and operate tenants, handle conversations,
        // but never see money, plans, settings or delete anything permanently.
        'support' => [
            'platform.dashboard.view',
            'platform.tenants.view',
            'platform.tenants.manage',
            'platform.tenants.domains',
            'platform.tenants.export',
            'platform.tenants.impersonate',
            'platform.support.view',
            'platform.support.manage',
            'platform.communication.view',
            'platform.communication.manage',
            'platform.demo-requests.view',
            'platform.demo-requests.manage',
        ],

        // Billing manager: plans, invoices and revenue, with read-only tenant
        // access so they can answer billing questions.
        'billing' => [
            'platform.dashboard.view',
            'platform.tenants.view',
            'platform.tenants.export',
            'platform.plans.view',
            'platform.plans.manage',
            'platform.billing.view',
            'platform.billing.manage',
            'platform.audit.view',
        ],

        // Developer: health, settings and audit visibility; no customer data
        // changes beyond read-only tenant inspection.
        'developer' => [
            'platform.dashboard.view',
            'platform.tenants.view',
            'platform.plans.view',
            'platform.audit.view',
            'platform.settings.manage',
            'platform.users.view',
            'platform.communication.view',
            'platform.health.view',
            'platform.health.manage',
        ],
    ],

];
