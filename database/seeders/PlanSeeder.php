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
                'max_storage_mb' => 2048,
                'sms_credits' => 500,
                'features' => [
                    Plan::FEATURE_ADMISSIONS,
                    Plan::FEATURE_ATTENDANCE,
                    Plan::FEATURE_FEES,
                    Plan::FEATURE_EXAMS,
                    Plan::FEATURE_REPORTS,
                    Plan::FEATURE_SMS,
                ],
                'is_featured' => false,
                'sort_order' => 1,
            ],
            [
                'name' => 'Growth',
                'code' => 'growth',
                'description' => 'Multi-branch operations with finance, HR and CRM.',
                'price' => 3500,
                'billing_interval' => 'month',
                'trial_days' => 14,
                'max_students' => 2000,
                'max_branches' => 5,
                'max_users' => 20,
                'max_storage_mb' => 10240,
                'sms_credits' => 3000,
                'features' => [
                    Plan::FEATURE_ADMISSIONS,
                    Plan::FEATURE_ATTENDANCE,
                    Plan::FEATURE_FEES,
                    Plan::FEATURE_EXAMS,
                    Plan::FEATURE_REPORTS,
                    Plan::FEATURE_SMS,
                    Plan::FEATURE_FINANCE,
                    Plan::FEATURE_PAYROLL,
                    Plan::FEATURE_CRM,
                    Plan::FEATURE_BRANCHES,
                    Plan::FEATURE_QUESTION_BANK,
                ],
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Enterprise',
                'code' => 'enterprise',
                'description' => 'Unlimited scale with priority support and onboarding.',
                'price' => 7500,
                'billing_interval' => 'month',
                'trial_days' => 14,
                'max_students' => null,
                'max_branches' => null,
                'max_users' => null,
                'max_storage_mb' => null,
                'sms_credits' => null,
                'features' => [
                    Plan::FEATURE_ADMISSIONS,
                    Plan::FEATURE_ATTENDANCE,
                    Plan::FEATURE_FEES,
                    Plan::FEATURE_EXAMS,
                    Plan::FEATURE_REPORTS,
                    Plan::FEATURE_SMS,
                    Plan::FEATURE_FINANCE,
                    Plan::FEATURE_PAYROLL,
                    Plan::FEATURE_CRM,
                    Plan::FEATURE_BRANCHES,
                    Plan::FEATURE_QUESTION_BANK,
                    Plan::FEATURE_SUPPORT,
                ],
                'is_featured' => false,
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
