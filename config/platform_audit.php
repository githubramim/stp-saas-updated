<?php

/**
 * MS5: audit-log presentation metadata.
 *
 * The audit trail itself is written by App\Services\Platform\PlatformAuditService.
 * This file only maps technical action keys to human-readable labels and groups
 * them into the categories used by the platform audit viewer.
 *
 * Prefixes are matched in order, so the most specific category must come first
 * (for example tenant.support.* before tenant.*).
 */
return [

    'categories' => [
        'auth' => [
            'label' => 'Authentication',
            'icon' => 'bi-shield-lock',
            'prefixes' => ['platform.auth.'],
        ],
        'users' => [
            'label' => 'Users & access',
            'icon' => 'bi-people',
            'prefixes' => ['platform.user.'],
        ],
        'settings' => [
            'label' => 'Settings',
            'icon' => 'bi-sliders',
            'prefixes' => ['platform.setting.'],
        ],
        'security' => [
            'label' => 'Security',
            'icon' => 'bi-shield-check',
            'prefixes' => ['platform.audit.', 'platform.security.'],
        ],
        'support' => [
            'label' => 'Support',
            'icon' => 'bi-life-preserver',
            'prefixes' => ['tenant.support.', 'platform.demo_request.'],
        ],
        'communication' => [
            'label' => 'Communication',
            'icon' => 'bi-megaphone',
            'prefixes' => ['platform.announcement.'],
        ],
        'billing' => [
            'label' => 'Billing',
            'icon' => 'bi-receipt',
            'prefixes' => ['platform.plan.', 'tenant.invoice.', 'platform.invoice.'],
        ],
        'tenants' => [
            'label' => 'Tenants',
            'icon' => 'bi-buildings',
            'prefixes' => ['tenant.'],
        ],
        'health' => [
            'label' => 'System health',
            'icon' => 'bi-heart-pulse',
            'prefixes' => ['platform.health.'],
        ],
        'other' => [
            'label' => 'Other',
            'icon' => 'bi-activity',
            'prefixes' => [],
        ],
    ],

    'actions' => [
        'platform.auth.login' => 'Operator signed in',
        'platform.auth.login_failed' => 'Operator sign-in failed',
        'platform.auth.logout' => 'Operator signed out',
        'platform.auth.two_factor_failed' => 'Two-factor verification failed',
        'platform.auth.two_factor_expired' => 'Two-factor challenge expired',

        'tenant.created' => 'Tenant created',
        'tenant.deleted' => 'Tenant deleted',
        'tenant.restored' => 'Tenant restored',
        'tenant.purged' => 'Tenant permanently deleted',
        'tenant.suspended' => 'Tenant suspended',
        'tenant.reactivated' => 'Tenant reactivated',
        'tenant.trial.extended' => 'Tenant trial extended',
        'tenant.plan.changed' => 'Tenant plan changed',
        'tenant.domains.updated' => 'Tenant domains updated',
        'tenant.exported' => 'Tenant data exported',
        'tenant.viewed' => 'Tenant profile viewed',
        'tenant.impersonation.started' => 'Tenant impersonation started',
        'tenant.impersonation.stopped' => 'Tenant impersonation stopped',
        'tenant.note.created' => 'Tenant note added',
        'tenant.note.deleted' => 'Tenant note deleted',

        'tenant.invoice.created' => 'Tenant invoice created',
        'tenant.invoice.paid' => 'Tenant invoice paid',
        'tenant.invoice.voided' => 'Tenant invoice voided',

        'tenant.support.replied' => 'Tenant support reply sent',
        'tenant.support.status_changed' => 'Tenant support status changed',
        'tenant.support.assigned' => 'Support ticket assigned',
        'tenant.support.priority_changed' => 'Support ticket priority changed',
        'tenant.support.note_added' => 'Internal support note added',
        'platform.demo_request.contacted' => 'Demo request marked contacted',

        'platform.announcement.created' => 'Platform announcement created',
        'platform.announcement.updated' => 'Platform announcement updated',
        'platform.announcement.published' => 'Platform announcement published',
        'platform.announcement.archived' => 'Platform announcement archived',
        'platform.announcement.deleted' => 'Platform announcement deleted',

        'platform.plan.created' => 'Platform plan created',
        'platform.plan.updated' => 'Platform plan updated',

        'platform.user.invited' => 'Platform operator invited',
        'platform.user.invitation_resent' => 'Platform invitation resent',
        'platform.user.role_changed' => 'Platform operator role changed',
        'platform.user.status_changed' => 'Platform operator status changed',

        'platform.setting.updated' => 'Platform setting updated',
        'platform.setting.reset' => 'Platform setting reset',

        'platform.health.backup_created' => 'Manual database backup created',
        'platform.health.backup_failed' => 'Manual database backup failed',
        'platform.health.drill_passed' => 'Restore drill passed',
        'platform.health.drill_failed' => 'Restore drill failed',

        'platform.audit.pruned' => 'Audit log pruned',
        'platform.security.tenant_bypass' => 'Super admin bypassed tenant isolation',
    ],

];
