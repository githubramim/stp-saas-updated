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

    // Tables that hold audit trails. The prune command updates each one.
    'audit_tables' => [
        'activity_logs',
        'finance_audit_logs',
        'exam_audit_logs',
    ],

    'export' => [
        'disk' => env('COMPLIANCE_EXPORT_DISK', 'local'),
        'path' => trim((string) env('COMPLIANCE_EXPORT_PATH', 'exports'), '/'),

        // Exported archives are pruned after this many days.
        'retention_days' => (int) env('COMPLIANCE_EXPORT_RETENTION_DAYS', 7),
    ],

    // A deletion is irreversible. The operator must type the institute code to
    // confirm it in the platform console.
    'deletion' => [
        'require_code_confirmation' => true,
        'notify_owner' => (bool) env('COMPLIANCE_DELETE_NOTIFY_OWNER', true),
    ],

];
