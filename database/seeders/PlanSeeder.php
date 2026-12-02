<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Starter',
                'code' => 'starter',
                'description' => 'For a single-branch institute getting started.',
                'price' => 1500,
                'billing_interval' => 'month',
                'trial_days' => 14,
                'max_students' => 500,
                'max_branches' => 1,
                'max_users' => 5,
                'features' => ['Admissions', 'Attendance', 'Fees', 'Exams', 'Basic reports'],
                'sort_order' => 1,
            ],
            [
                'name' => 'Growth',
                'code' => 'growth',
                'description' => 'Multi-branch operations with finance and HR.',
                'price' => 3500,
                'billing_interval' => 'month',
                'trial_days' => 14,
                'max_students' => 2000,
                'max_branches' => 5,
                'max_users' => 20,
                'features' => ['Everything in Starter', 'Accounts & payroll', 'CRM', 'Branch management', 'Question bank'],
                'sort_order' => 2,
            ],
            [
                'name' => 'Enterprise',
                'code' => 'enterprise',
                'description' => 'Unlimited scale with priority support.',
                'price' => 7500,
                'billing_interval' => 'month',
                'trial_days' => 14,
                'max_students' => null,
                'max_branches' => null,
                'max_users' => null,
                'features' => ['Everything in Growth', 'Unlimited students/branches/users', 'Priority support', 'Custom onboarding'],
                'sort_order' => 3,
            ],
        ];

        foreach ($plans as $plan) {
            Plan::updateOrCreate(
                ['code' => $plan['code']],
                $plan + ['currency' => 'BDT', 'is_active' => true]
            );
        }
    }
}
