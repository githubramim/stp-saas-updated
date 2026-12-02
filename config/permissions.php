<?php

/**
 * Role -> ability map for the SaaS permission layer.
 *
 * This is intentionally a small, dependency-free policy table rather than a
 * full package. Roles are stored on users.role; the platform super admin flag
 * (users.is_super_admin) bypasses every check through Gate::before().
 *
 * Add new abilities here and protect routes with the "permission:<ability>"
 * middleware alias or App\Support\Permissions::allows().
 */
return [

    /**
     * Every named ability, including the ones only granted through the
     * administrator's "*" wildcard. Used to register Gates for @can checks.
     */
    'abilities' => [
        'accounts.manage',
        'accounts.reports',
        'accounts.view',
        'assessment.manage',
        'attendance.manage',
        'branches.manage',
        'crm.manage',
        'exams.view',
        'hr.manage',
        'payroll.manage',
        'payroll.view',
        'reports.view',
        'settings.manage',
        'students.manage',
        'students.view',
        'users.manage',
    ],

    'roles' => [

        // Institute owner / administrator. Full control of their tenant.
        'admin' => ['*'],

        // Finance-only operator. Cannot manage users, branches or settings.
        'accountant' => [
            'accounts.view',
            'accounts.manage',
            'accounts.reports',
            'payroll.view',
            'payroll.manage',
            'reports.view',
        ],

        // General office staff. No access to money, payroll or user roles.
        'staff' => [
            'students.view',
            'students.manage',
            'attendance.manage',
            'exams.view',
            'assessment.manage',
            'reports.view',
            'crm.manage',
        ],

        // Trainers are limited to classroom work.
        'trainer' => [
            'students.view',
            'attendance.manage',
            'exams.view',
            'assessment.manage',
        ],
    ],

];
