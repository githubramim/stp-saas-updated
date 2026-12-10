<?php

/**
 * MS4: platform settings catalog.
 *
 * Every entry is a safe, typed override on top of an existing application
 * config value. Nothing is written to the database until an operator saves a
 * value, so a fresh install behaves exactly like the code defaults.
 *
 * type:
 *   string | integer | decimal | boolean | secret | json
 *
 * config:
 *   The config() path that receives the stored override at boot. Modules use
 *   the dedicated platform_modules.* tree, read by moduleEnabled().
 *
 * secret:
 *   Values are encrypted with the application key at rest and are never
 *   rendered back to the browser.
 */
$billingFeatures = require __DIR__.'/billing.php';

$moduleSettings = [];

foreach (array_keys((array) ($billingFeatures['features'] ?? [])) as $module) {
    $moduleSettings['modules.'.$module] = [
        'group' => 'modules',
        'config' => 'platform_modules.'.$module,
        'type' => 'boolean',
        'default' => true,
        'label' => $billingFeatures['features'][$module],
        'help' => 'Turn this module on or off for every tenant. A disabled module is blocked even when the plan includes it.',
    ];
}

return [

    'groups' => [
        'billing' => [
            'label' => 'Billing & invoices',
            'description' => 'Currency, grace periods and invoice behaviour for the whole platform.',
        ],
        'security' => [
            'label' => 'Security',
            'description' => 'Two-factor authentication policy for privileged accounts.',
        ],
        'compliance' => [
            'label' => 'Data & retention',
            'description' => 'Audit retention and tenant deletion safeguards.',
        ],
        'support' => [
            'label' => 'Support desk',
            'description' => 'Response targets used by the support inbox and dashboard SLA alerts.',
        ],
        'limits' => [
            'label' => 'Platform limit ceilings',
            'description' => 'Optional hard caps applied on top of every plan. Leave blank for no platform cap.',
        ],
        'modules' => [
            'label' => 'Module toggles',
            'description' => 'Emergency on/off switches for product modules across every tenant.',
        ],
    ],

    'settings' => array_merge([

        'billing.currency' => [
            'group' => 'billing',
            'config' => 'billing.currency',
            'type' => 'string',
            'label' => 'Currency',
            'help' => 'Three-letter ISO currency code used on platform invoices.',
        ],
        'billing.grace_days' => [
            'group' => 'billing',
            'config' => 'billing.grace_days',
            'type' => 'integer',
            'label' => 'Grace period (days)',
            'help' => 'How long a failed payment keeps tenant access before suspension.',
        ],
        'billing.renewal_notice_days' => [
            'group' => 'billing',
            'config' => 'billing.renewal_notice_days',
            'type' => 'integer',
            'label' => 'Renewal notice (days)',
            'help' => 'Generate renewal reminders this many days before period end.',
        ],
        'billing.invoice_due_days' => [
            'group' => 'billing',
            'config' => 'billing.invoice_due_days',
            'type' => 'integer',
            'label' => 'Invoice due (days)',
            'help' => 'Platform invoices are due this many days after issue.',
        ],
        'billing.annual_multiplier' => [
            'group' => 'billing',
            'config' => 'billing.annual_multiplier',
            'type' => 'integer',
            'label' => 'Annual price multiplier',
            'help' => 'Annual billing is this multiple of the monthly price.',
        ],
        'billing.invoice_prefix' => [
            'group' => 'billing',
            'config' => 'billing.invoice_prefix',
            'type' => 'string',
            'label' => 'Invoice number prefix',
            'help' => 'Prefix used when generating platform invoice numbers.',
        ],

        // Deliberately not configurable: two-factor authentication is mandatory
        // for platform operators. Only its technical parameters are editable.
        'security.two_factor.code_length' => [
            'group' => 'security',
            'config' => 'security.two_factor.code_length',
            'type' => 'integer',
            'label' => 'Code length',
            'help' => 'Number of digits in the emailed one-time code.',
        ],
        'security.two_factor.ttl_minutes' => [
            'group' => 'security',
            'config' => 'security.two_factor.ttl_minutes',
            'type' => 'integer',
            'label' => 'Code lifetime (minutes)',
            'help' => 'How long an issued code remains valid.',
        ],
        'security.two_factor.challenge_ttl_minutes' => [
            'group' => 'security',
            'config' => 'security.two_factor.challenge_ttl_minutes',
            'type' => 'integer',
            'label' => 'Challenge lifetime (minutes)',
            'help' => 'How long a pending two-factor challenge may be completed.',
        ],
        'security.support_webhook_secret' => [
            'group' => 'security',
            'config' => 'security.support_webhook_secret',
            'type' => 'secret',
            'label' => 'Support webhook secret',
            'help' => 'Shared secret used to verify inbound support webhooks. Stored encrypted at rest.',
        ],

        'compliance.audit_retention_days' => [
            'group' => 'compliance',
            'config' => 'compliance.audit_retention_days',
            'type' => 'integer',
            'label' => 'Tenant audit log retention (days)',
            'help' => 'Set to 0 to keep tenant audit rows forever.',
        ],
        'compliance.platform_audit_retention_days' => [
            'group' => 'compliance',
            'config' => 'compliance.platform_audit_retention_days',
            'type' => 'integer',
            'default' => 0,
            'label' => 'Platform audit log retention (days)',
            'help' => 'Set to 0 to keep platform audit rows forever.',
        ],
        'compliance.export.retention_days' => [
            'group' => 'compliance',
            'config' => 'compliance.export.retention_days',
            'type' => 'integer',
            'label' => 'Export retention (days)',
            'help' => 'Exported tenant archives are pruned after this many days.',
        ],
        'compliance.deletion.retention_days' => [
            'group' => 'compliance',
            'config' => 'compliance.deletion.retention_days',
            'type' => 'integer',
            'label' => 'Tenant deletion retention (days)',
            'help' => 'Soft-deleted tenants can only be purged after this window.',
        ],
        'compliance.deletion.require_code_confirmation' => [
            'group' => 'compliance',
            'config' => 'compliance.deletion.require_code_confirmation',
            'type' => 'boolean',
            'label' => 'Require code confirmation',
            'help' => 'Require the tenant code before soft deletion or purge.',
        ],

        'support.first_response_hours' => [
            'group' => 'support',
            'config' => 'platform_support.sla.first_response_hours',
            'type' => 'integer',
            'label' => 'First response target (hours)',
            'help' => 'Open tickets without a staff reply after this many hours are flagged as overdue.',
        ],
        'support.resolution_hours' => [
            'group' => 'support',
            'config' => 'platform_support.sla.resolution_hours',
            'type' => 'integer',
            'label' => 'Resolution target (hours)',
            'help' => 'Open tickets older than this are flagged as resolution overdue.',
        ],

        'limits.max_students' => [
            'group' => 'limits',
            'config' => 'platform_limits.max_students',
            'type' => 'integer',
            'default' => null,
            'label' => 'Students ceiling',
        ],
        'limits.max_branches' => [
            'group' => 'limits',
            'config' => 'platform_limits.max_branches',
            'type' => 'integer',
            'default' => null,
            'label' => 'Branches ceiling',
        ],
        'limits.max_users' => [
            'group' => 'limits',
            'config' => 'platform_limits.max_users',
            'type' => 'integer',
            'default' => null,
            'label' => 'Staff users ceiling',
        ],
        'limits.max_storage_mb' => [
            'group' => 'limits',
            'config' => 'platform_limits.max_storage_mb',
            'type' => 'integer',
            'default' => null,
            'label' => 'Storage ceiling (MB)',
        ],
        'limits.sms' => [
            'group' => 'limits',
            'config' => 'platform_limits.sms',
            'type' => 'integer',
            'default' => null,
            'label' => 'SMS credits ceiling',
        ],

    ], $moduleSettings),

];
