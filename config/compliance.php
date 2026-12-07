<?php

/**
 * Data-protection and audit configuration. These defaults are intentionally
 * conservative; change them only after reviewing the legal requirements for
 * the jurisdictions you operate in.
 */
return [

    // Audit rows older than this are eligible for pruning. "Forever" is a valid
    // policy too: set this to 0 and the prune command will report no-op.
    'audit_retention_days' => (int) env('COMPLIANCE_AUDIT_RETENTION_DAYS', 730),

    // Tables that hold tenant-scoped audit trails. The prune command updates
    // each one using audit_retention_days above.
    'audit_tables' => [
        'activity_logs',
        'finance_audit_logs',
        'exam_audit_logs',
    ],

    // The platform console audit trail is kept separately so it can have a
    // longer (or unlimited) retention window than tenant audit tables. A value
    // of 0 keeps platform audit rows forever, which is the safe default.
    'platform_audit_retention_days' => (int) env('COMPLIANCE_PLATFORM_AUDIT_RETENTION_DAYS', 0),

    'platform_audit_tables' => [
        'platform_audit_logs',
    ],

    'export' => [
        'disk' => env('COMPLIANCE_EXPORT_DISK', 'local'),
        'path' => trim((string) env('COMPLIANCE_EXPORT_PATH', 'exports'), '/'),

        // Exported archives are pruned after this many days.
        'retention_days' => (int) env('COMPLIANCE_EXPORT_RETENTION_DAYS', 7),

        // Platform-internal tables that also carry institute_id but must never
        // be handed to a tenant in a portability export.
        'excluded_tables' => [
            'platform_audit_logs',
            'tenant_deletions',
            'tenant_notes',
        ],
    ],

    // A deletion is irreversible. A tenant is soft-deleted first and can only
    // be purged by an owner after this retention window.
    'deletion' => [
        'require_code_confirmation' => true,
        'notify_owner' => (bool) env('COMPLIANCE_DELETE_NOTIFY_OWNER', true),
        'retention_days' => (int) env('COMPLIANCE_TENANT_RETENTION_DAYS', 30),
    ],

];
