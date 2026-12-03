<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Account Categories
    |--------------------------------------------------------------------------
    |
    | The daily expense and P&L screens use these category lists. A custom
    | category can still be typed on the expense form when "Others" is chosen.
    |
    */

    'expense_categories' => [
        'Salary',
        'Rent',
        'Utilities',
        'Internet & Phone',
        'Transport',
        'Marketing',
        'Training Materials',
        'Equipment Maintenance',
        'Office Supplies',
        'Refreshments',
        'Repairs',
        'Miscellaneous',
    ],

    'income_categories' => [
        'Course Fees',
        'Admission Fees',
        'Exam Fees',
        'Certificate Fees',
        'Donation',
        'Grant',
        'Other Income',
    ],

    /*
    |--------------------------------------------------------------------------
    | Salary Expense Category
    |--------------------------------------------------------------------------
    |
    | When a salary sheet is marked paid, an expense transaction is created in
    | this category so the Profit & Loss report includes payroll automatically.
    |
    */

    'salary_category' => 'Salary',

    /*
    |--------------------------------------------------------------------------
    | Default Tax Rates
    |--------------------------------------------------------------------------
    |
    | Provisioned for every new tenant so invoices and expenses can apply a tax
    | from day one. "No Tax" is the default; the others are ready to select.
    |
    */

    'default_tax_rates' => [
        ['name' => 'No Tax', 'rate' => 0, 'type' => 'vat', 'applies_to' => 'both', 'is_default' => true],
        ['name' => 'VAT 15%', 'rate' => 15, 'type' => 'vat', 'applies_to' => 'both', 'is_default' => false],
        ['name' => 'AIT 5%', 'rate' => 5, 'type' => 'tax', 'applies_to' => 'income', 'is_default' => false],
    ],

];
