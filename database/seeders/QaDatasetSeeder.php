<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\Branch;
use App\Models\ChartOfAccount;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\FeeInstallment;
use App\Models\FeePayment;
use App\Models\FeePlan;
use App\Models\FinanceCategory;
use App\Models\FinanceInvoice;
use App\Models\FinanceInvoiceItem;
use App\Models\Institute;
use App\Models\InternalEvaluation;
use App\Models\Lead;
use App\Models\Notice;
use App\Models\Plan;
use App\Models\PlatformAnnouncement;
use App\Models\PlatformAnnouncementDelivery;
use App\Models\PlatformInvoice;
use App\Models\Project;
use App\Models\SalarySheet;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\StudentFeePlan;
use App\Models\Subscription;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Models\TenantNote;
use App\Models\Transaction;
use App\Models\UsageRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Repeatable QA/demo dataset.
 *
 * Every row is namespaced with a QA prefix (institute code, e-mail, reference
 * number, receipt number or invoice number) so it can be re-seeded safely and
 * removed again by the qa:reset command without touching real data. The
 * dataset covers three tenants: a full-feature Growth tenant, a restricted
 * Starter tenant for plan/feature-limit checks, and a trialing Growth tenant.
 */
class QaDatasetSeeder extends Seeder
{
    private const PASSWORD = 'password123';

    public function run(): void
    {
        $this->call(PlanSeeder::class);

        $tenants = [];

        foreach ($this->tenantConfigs() as $config) {
            $tenants[$config['code']] = $this->seedTenant($config);
        }

        $this->seedPlatformOperators();
        $this->seedAnnouncements($tenants);

        $this->command?->info(sprintf(
            'QA dataset ready: %d tenants, %d users, %d students.',
            count($tenants),
            User::acrossInstitutes()->where('email', 'like', 'qa.%@stp.test')->count(),
            Student::acrossInstitutes()->where('reference_no', 'like', 'QA-%')->count()
        ));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function tenantConfigs(): array
    {
        return [
            [
                'code' => 'QAGROW',
                'name' => 'QA Growth Academy',
                'slug' => 'growth',
                'email' => 'qa.growth@stp.test',
                'mobile' => '01799000001',
                'plan' => 'growth',
                'status' => 'active',
                'branches' => 2,
                'courses' => 2,
                'batches' => 2,
                'students' => 4,
                'full' => true,
            ],
            [
                'code' => 'QASTART',
                'name' => 'QA Starter Academy',
                'slug' => 'starter',
                'email' => 'qa.starter@stp.test',
                'mobile' => '01799000002',
                'plan' => 'starter',
                'status' => 'active',
                'branches' => 1,
                'courses' => 2,
                'batches' => 1,
                'students' => 8,
                'full' => false,
            ],
            [
                'code' => 'QATRIAL',
                'name' => 'QA Trial Academy',
                'slug' => 'trial',
                'email' => 'qa.trial@stp.test',
                'mobile' => '01799000003',
                'plan' => 'growth',
                'status' => 'trialing',
                'branches' => 1,
                'courses' => 2,
                'batches' => 1,
                'students' => 6,
                'full' => false,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function seedTenant(array $config): array
    {
        $plan = Plan::where('code', $config['plan'])->firstOrFail();
        $slug = $config['slug'];

        $institute = Institute::updateOrCreate(
            ['code' => $config['code']],
            [
                'name' => $config['name'],
                'name_bn' => $config['name'].' (বাংলা)',
                'mobile' => $config['mobile'],
                'email' => $config['email'],
                'address' => 'QA Test Road, Dhanmondi, Dhaka',
                'district' => 'Dhaka',
                'division' => 'Dhaka',
                'status' => 'active',
                'onboarding_completed_at' => now(),
                'onboarding_step' => 'completed',
                'subdomain' => 'qa-'.$slug,
            ]
        );

        // A previous qa:reset may have soft-deleted the tenant; never re-seed
        // into a trashed row.
        if ($institute->trashed()) {
            $institute->restore();
        }

        $subscription = Subscription::updateOrCreate(
            ['institute_id' => $institute->id],
            [
                'plan_id' => $plan->id,
                'status' => $config['status'] === 'trialing'
                    ? Subscription::STATUS_TRIALING
                    : Subscription::STATUS_ACTIVE,
                'gateway' => 'manual',
                'payment_method' => 'bkash',
                'current_period_start' => now()->subDays(10)->toDateString(),
                'current_period_end' => now()->addDays(20)->toDateString(),
                'trial_ends_at' => $config['status'] === 'trialing' ? now()->addDays(10) : null,
                'grace_ends_at' => $config['status'] === 'trialing' ? now()->addDays(17) : null,
            ]
        );

        $branches = $this->seedBranches($institute, $config);
        $users = $this->seedUsers($institute, $config, $branches);
        $trainers = array_values(array_filter(
            $users,
            fn (User $user) => $user->role === 'trainer'
        ));

        $structure = $this->seedAcademicStructure($institute, $config, $branches, $trainers);
        $students = $this->seedStudents($institute, $structure, $users);
        $this->seedAttendanceAndSchedules($institute, $structure, $students, $trainers);
        $this->seedExams($institute, $structure, $students);
        $this->seedNotices($institute, $users);
        $this->seedFees($institute, $structure, $students);
        $this->seedTransactions($institute, $config);

        if ($config['full']) {
            $this->seedFinance($institute, $users);
            $this->seedPayroll($institute, $users);
            $this->seedCrm($institute, $users);
            $this->seedEvaluations($institute, $structure, $students, $users);
            $this->seedTenantNotes($institute);
        }

        $this->seedSupport($institute, $users, $config);
        $this->seedPlatformBilling($institute, $subscription, $plan, $config);

        return [
            'institute' => $institute,
            'users' => $users,
            'students' => $students,
            'config' => $config,
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<int, Branch>
     */
    private function seedBranches(Institute $institute, array $config): array
    {
        $branches = [];

        for ($i = 1; $i <= $config['branches']; $i++) {
            $branches[] = Branch::updateOrCreate(
                ['institute_id' => $institute->id, 'code' => 'QA-B'.$i],
                [
                    'name' => $config['name'].' Branch '.$i,
                    'address' => 'QA Branch '.$i.', Dhaka',
                    'phone' => $this->phone($config['code'].'-branch-'.$i),
                    'status' => 'active',
                ]
            );
        }

        return $branches;
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<int, Branch>  $branches
     * @return array<int, User>
     */
    private function seedUsers(Institute $institute, array $config, array $branches): array
    {
        $slug = $config['slug'];
        $definitions = [
            ['admin', 'Owner', $branches[0]->id, 90000],
            ['accountant', 'Accountant', $branches[0]->id, 45000],
            ['staff', 'Office Staff', $branches[0]->id, 30000],
        ];

        if ($config['full']) {
            $definitions[] = ['trainer', 'Trainer One', $branches[0]->id, 35000];
            $definitions[] = ['trainer', 'Trainer Two', $branches[min(1, count($branches) - 1)]->id, 35000];
        } else {
            $definitions[] = ['trainer', 'Trainer One', $branches[0]->id, 35000];
        }

        $users = [];

        foreach ($definitions as $index => [$role, $label, $branchId, $salary]) {
            $suffix = $role === 'trainer' ? 'trainer'.($index - 2) : $role;
            $email = sprintf('qa.%s.%s@stp.test', $slug, $suffix);

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => 'QA '.$config['name'].' '.$label,
                    'password' => Hash::make(self::PASSWORD),
                    'phone' => $this->phone($email),
                    'designation' => $label,
                    'monthly_salary' => $salary,
                ]
            );

            $user->forceFill([
                'institute_id' => $institute->id,
                'branch_id' => $branchId,
                'role' => $role,
                'is_super_admin' => false,
                'platform_role' => null,
                'email_verified_at' => now(),
                'terms_accepted_at' => now(),
                'monthly_salary' => $salary,
            ])->save();

            $users[] = $user;
        }

        return $users;
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  array<int, Branch>  $branches
     * @param  array<int, User>  $trainers
     * @return array<int, array<string, mixed>>
     */
    private function seedAcademicStructure(
        Institute $institute,
        array $config,
        array $branches,
        array $trainers
    ): array {
        $structure = [];

        foreach ($branches as $branchIndex => $branch) {
            $project = Project::updateOrCreate(
                ['institute_id' => $institute->id, 'code' => $config['code'].'-P'.($branchIndex + 1)],
                [
                    'branch_id' => $branch->id,
                    'name' => $config['name'].' Project '.($branchIndex + 1),
                    'name_bn' => $config['name'].' প্রকল্প '.($branchIndex + 1),
                    'description' => 'QA seeded project for end-to-end testing.',
                    'status' => 'active',
                    'donor_name' => 'QA Development Partner',
                    'donor_type' => 'government',
                    'budget_amount' => 2500000,
                    'mou_number' => 'QA-MOU-'.($branchIndex + 1),
                    'start_date' => now()->subMonths(3)->toDateString(),
                    'end_date' => now()->addMonths(9)->toDateString(),
                    'target_trainees' => 120,
                    'coordinator_name' => 'QA Coordinator',
                    'coordinator_contact' => $this->phone('coordinator-'.$branch->id),
                ]
            );

            $trainer = $trainers[$branchIndex % max(1, count($trainers))] ?? null;

            for ($courseIndex = 1; $courseIndex <= $config['courses']; $courseIndex++) {
                $isWeb = $courseIndex % 2 === 1;

                $course = Course::updateOrCreate(
                    ['institute_id' => $institute->id, 'course_code' => $project->code.'-C'.$courseIndex],
                    [
                        'project_id' => $project->id,
                        'name' => $isWeb ? 'Web Development & Database Administration' : 'Graphic Design & Multimedia',
                        'name_bn' => $isWeb ? 'ওয়েব ডেভেলপমেন্ট ও ডেটাবেজ' : 'গ্রাফিক ডিজাইন ও মাল্টিমিডিয়া',
                        'ntvqf_level' => $isWeb ? 'NTVQF Level 3' : 'NTVQF Level 2',
                        'tam_sector' => $isWeb ? 'Information and Communication Technology' : 'Creative Industry',
                        'tam_occupation' => $isWeb ? 'Web Developer' : 'Graphic Designer',
                        'duration' => $isWeb ? '6 Months' : '4 Months',
                        'duration_hours' => $isWeb ? 360 : 240,
                        'fee' => $isWeb ? 12000 : 9000,
                        'seat_capacity' => 40,
                        'description' => 'QA seeded course for end-to-end testing.',
                        'status' => 'active',
                    ]
                );

                for ($batchIndex = 1; $batchIndex <= $config['batches']; $batchIndex++) {
                    $shift = $batchIndex % 2 === 1 ? 'morning' : 'evening';

                    $batch = Batch::updateOrCreate(
                        [
                            'institute_id' => $institute->id,
                            'course_id' => $course->id,
                            'name' => ucfirst($shift),
                        ],
                        [
                            'project_id' => $project->id,
                            'trainer_id' => $trainer?->id,
                            'name_bn' => $shift === 'morning' ? 'সকাল' : 'বিকাল',
                            'start_date' => now()->subMonth()->toDateString(),
                            'end_date' => now()->addMonths(2)->toDateString(),
                            'shift' => $shift,
                            'seat_capacity' => 40,
                            'status' => 'ongoing',
                        ]
                    );

                    $structure[] = [
                        'project' => $project,
                        'course' => $course,
                        'batch' => $batch,
                        'branch' => $branch,
                        'trainer' => $trainer,
                        'student_target' => (int) $config['students'],
                    ];
                }
            }
        }

        return $structure;
    }

    /**
     * @param  array<int, array<string, mixed>>  $structure
     * @param  array<int, User>  $users
     * @return array<int, Student>
     */
    private function seedStudents(Institute $institute, array $structure, array $users): array
    {
        $students = [];
        $statuses = ['active', 'active', 'active', 'admitted', 'completed', 'selected'];
        $firstNames = ['Rakib', 'Sumaiya', 'Jahid', 'Nusrat', 'Sabbir', 'Fatema', 'Mehedi', 'Ayesha', 'Tariqul', 'Jannatul'];
        $lastNames = ['Hasan', 'Akter', 'Hossain', 'Jahan', 'Rahman', 'Khatun', 'Islam', 'Siddika', 'Alam', 'Ferdous'];

        foreach ($structure as $slot) {
            /** @var Batch $batch */
            $batch = $slot['batch'];
            $studentCount = (int) ($slot['student_target'] ?? 4);

            for ($i = 1; $i <= $studentCount; $i++) {
                $reference = sprintf('QA-%s-%02d', $batch->id, $i);
                $name = $firstNames[($batch->id + $i) % count($firstNames)]
                    .' '.$lastNames[($batch->id * 3 + $i) % count($lastNames)];

                $students[] = Student::firstOrCreate(
                    ['institute_id' => $institute->id, 'reference_no' => $reference],
                    [
                        'project_id' => $slot['project']->id,
                        'branch_id' => $slot['branch']->id,
                        'course_id' => $slot['course']->id,
                        'batch_id' => $batch->id,
                        'name_en' => $name,
                        'name_bn' => $name,
                        'father_name_en' => 'Md. QA Father',
                        'father_name_bn' => 'মো. কিউএ পিতা',
                        'mother_name_en' => 'Mrs. QA Mother',
                        'mother_name_bn' => 'মিসেস কিউএ মাতা',
                        'contact' => $this->phone($reference),
                        'email' => strtolower(str_replace(' ', '.', $name)).'.'.strtolower($reference).'@example.com',
                        'dob' => Carbon::create(1998 + ($i % 5), (($i * 2) % 12) + 1, (($i * 3) % 27) + 1)->toDateString(),
                        'gender' => $i % 2 === 0 ? 'Female' : 'Male',
                        'religion' => 'Islam',
                        'nationality' => 'Bangladeshi',
                        'blood_group' => ['A+', 'B+', 'O+', 'AB+'][$i % 4],
                        'id_type' => 'nid',
                        'id_no' => 'QA-NID-'.$batch->id.'-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                        'occupation' => $slot['course']->tam_occupation,
                        'ntvqf_level' => (string) $slot['course']->ntvqf_level,
                        'guardian_contact' => $this->phone($reference.'-guardian', '018'),
                        'guardian_relation' => $i % 2 === 0 ? 'Mother' : 'Father',
                        'present_village' => 'QA Village',
                        'present_road' => 'QA Road',
                        'present_po' => 'QA Post Office',
                        'present_upazila' => 'Dhanmondi',
                        'present_district' => 'Dhaka',
                        'present_division' => 'Dhaka',
                        'perm_village' => 'QA Village',
                        'perm_road' => 'QA Road',
                        'perm_po' => 'QA Post Office',
                        'perm_upazila' => 'Dhanmondi',
                        'perm_district' => 'Dhaka',
                        'perm_division' => 'Dhaka',
                        'edu_degree' => 'SSC',
                        'edu_institute' => 'QA High School',
                        'edu_year' => 2018 + ($i % 4),
                        'edu_cgpa' => 3.0 + (($i % 10) / 10),
                        'edu_address' => 'QA Education Address',
                        'status' => $statuses[$i % count($statuses)],
                    ]
                );
            }
        }

        return $students;
    }

    /**
     * @param  array<int, array<string, mixed>>  $structure
     * @param  array<int, Student>  $students
     * @param  array<int, User>  $trainers
     */
    private function seedAttendanceAndSchedules(
        Institute $institute,
        array $structure,
        array $students,
        array $trainers
    ): void {
        foreach ($structure as $slot) {
            /** @var Batch $batch */
            $batch = $slot['batch'];
            $trainer = $slot['trainer'];

            if ($trainer) {
                Schedule::firstOrCreate(
                    [
                        'institute_id' => $institute->id,
                        'batch_id' => $batch->id,
                        'day_of_week' => 1,
                    ],
                    [
                        'project_id' => $slot['project']->id,
                        'trainer_id' => $trainer->id,
                        'start_time' => '09:00:00',
                        'end_time' => '11:00:00',
                        'room' => 'QA Room 1',
                        'status' => 'active',
                    ]
                );
            }

            $session = AttendanceSession::firstOrCreate(
                [
                    'institute_id' => $institute->id,
                    'batch_id' => $batch->id,
                    'title' => 'QA Session '.$batch->name,
                ],
                [
                    'project_id' => $slot['project']->id,
                    'course_id' => $slot['course']->id,
                    'title_bn' => 'কিউএ ক্লাস '.$batch->name,
                    'session_date' => now()->subDays(7)->toDateString(),
                    'start_time' => '09:00:00',
                    'end_time' => '11:00:00',
                    'late_after_minutes' => 15,
                    'status' => 'completed',
                    'taken_by' => $trainer?->id,
                    'remarks' => 'QA seeded attendance session.',
                ]
            );

            $batchStudents = array_filter(
                $students,
                fn (Student $student) => $student->batch_id === $batch->id
            );

            foreach ($batchStudents as $index => $student) {
                Attendance::firstOrCreate(
                    [
                        'institute_id' => $institute->id,
                        'attendance_session_id' => $session->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'batch_id' => $batch->id,
                        'status' => $index % 5 === 4 ? 'absent' : 'present',
                        'method' => 'manual',
                        'marked_at' => now()->subDays(7)->setTime(9, 5),
                        'marked_by' => $trainer?->id,
                        'remarks' => $index % 5 === 4 ? 'QA absent sample.' : null,
                    ]
                );
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $structure
     * @param  array<int, Student>  $students
     */
    private function seedExams(Institute $institute, array $structure, array $students): void
    {
        foreach ($structure as $slot) {
            /** @var Batch $batch */
            $batch = $slot['batch'];

            $exam = Exam::updateOrCreate(
                ['institute_id' => $institute->id, 'title' => 'QA Midterm '.$batch->id.' '.$batch->name],
                [
                    'project_id' => $slot['project']->id,
                    'course_id' => $slot['course']->id,
                    'batch_id' => $batch->id,
                    'title_bn' => 'কিউএ মিডটার্ম '.$batch->name_bn,
                    'description' => 'QA seeded written exam.',
                    'category' => 'midterm',
                    'exam_type' => 'written',
                    'total_marks' => 100,
                    'pass_marks' => 40,
                    'negative_marks' => 0,
                    'exam_date' => now()->subDays(3)->toDateString(),
                    'duration_minutes' => 90,
                    'attempt_limit' => 1,
                    'online_enabled' => false,
                    'instructions' => 'Answer all questions.',
                    'status' => Exam::STATUS_COMPLETED,
                    'result_release' => Exam::RESULT_RELEASE_AFTER_PUBLISH,
                    'published_at' => now()->subDays(3),
                    'result_published_at' => now()->subDays(1),
                    'created_by' => $slot['trainer']?->id,
                ]
            );

            $batchStudents = array_filter(
                $students,
                fn (Student $student) => $student->batch_id === $batch->id
            );

            foreach ($batchStudents as $student) {
                $marks = 45 + (abs(crc32($student->reference_no)) % 50);
                $percentage = round($marks, 2);
                $letter = $marks >= 80 ? 'A+' : ($marks >= 70 ? 'A' : ($marks >= 60 ? 'B' : ($marks >= 50 ? 'C' : 'D')));

                ExamResult::updateOrCreate(
                    ['exam_id' => $exam->id, 'student_id' => $student->id],
                    [
                        'institute_id' => $institute->id,
                        'batch_id' => $batch->id,
                        'total_marks' => 100,
                        'obtained_marks' => $marks,
                        'percentage' => $percentage,
                        'grade_point' => min(5, round($marks / 20, 2)),
                        'grade_letter' => $letter,
                        'is_pass' => $marks >= 40,
                        'is_absent' => false,
                        'remarks' => 'QA seeded result.',
                        'entered_by' => $slot['trainer']?->id,
                        'entered_at' => now()->subDays(2),
                        'result_published_at' => now()->subDays(1),
                    ]
                );
            }
        }
    }

    /**
     * @param  array<int, User>  $users
     */
    private function seedNotices(Institute $institute, array $users): void
    {
        $creator = $users[0] ?? null;

        $notices = [
            ['QA Welcome Notice', 'Welcome to the QA dataset. This notice verifies the notice list and detail pages.', true],
            ['QA Exam Schedule Notice', 'The QA midterm exam schedule has been published. Check the routine module.', false],
        ];

        foreach ($notices as [$title, $body, $pinned]) {
            Notice::updateOrCreate(
                ['institute_id' => $institute->id, 'title' => $title],
                [
                    'created_by' => $creator?->id,
                    'body' => $body,
                    'is_pinned' => $pinned,
                    'expiry_date' => now()->addMonth()->toDateString(),
                ]
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $structure
     * @param  array<int, Student>  $students
     */
    private function seedFees(Institute $institute, array $structure, array $students): void
    {
        foreach ($structure as $slot) {
            /** @var Course $course */
            $course = $slot['course'];

            FeePlan::updateOrCreate(
                ['institute_id' => $institute->id, 'code' => 'QA-FP-'.$course->course_code],
                [
                    'branch_id' => $slot['branch']->id,
                    'course_id' => $course->id,
                    'batch_id' => $slot['batch']->id,
                    'name' => 'QA Fee Plan '.$course->course_code,
                    'duration_months' => 3,
                    'total_amount' => (float) $course->fee,
                    'description' => 'QA seeded installment plan.',
                    'status' => FeePlan::STATUS_ACTIVE,
                ]
            );
        }

        $selected = array_slice($students, 0, 4);
        $feePlans = FeePlan::where('institute_id', $institute->id)
            ->where('code', 'like', 'QA-FP-%')
            ->get()
            ->keyBy('course_id');

        foreach ($selected as $index => $student) {
            $plan = $feePlans->get($student->course_id);

            if (! $plan) {
                continue;
            }

            $studentPlan = StudentFeePlan::updateOrCreate(
                ['institute_id' => $institute->id, 'code' => 'QA-SFP-'.$student->id],
                [
                    'branch_id' => $student->branch_id,
                    'student_id' => $student->id,
                    'fee_plan_id' => $plan->id,
                    'course_id' => $student->course_id,
                    'batch_id' => $student->batch_id,
                    'plan_months' => 3,
                    'gross_amount' => (float) $plan->total_amount,
                    'discount_amount' => 0,
                    'scholarship_amount' => 0,
                    'waiver_amount' => 0,
                    'net_amount' => (float) $plan->total_amount,
                    'start_date' => now()->subMonth()->toDateString(),
                    'status' => StudentFeePlan::STATUS_ACTIVE,
                    'notes' => 'QA seeded student fee plan.',
                ]
            );

            $perInstallment = round((float) $plan->total_amount / 3, 2);

            for ($sequence = 1; $sequence <= 3; $sequence++) {
                $paid = $sequence === 1 ? $perInstallment : ($index % 2 === 0 && $sequence === 2 ? round($perInstallment / 2, 2) : 0);
                $dueDate = now()->subMonth()->addMonths($sequence - 1)->toDateString();
                $status = $paid >= $perInstallment
                    ? FeeInstallment::STATUS_PAID
                    : ($paid > 0 ? FeeInstallment::STATUS_PARTIAL : (Carbon::parse($dueDate)->isPast() ? FeeInstallment::STATUS_OVERDUE : FeeInstallment::STATUS_UNPAID));

                $installment = FeeInstallment::updateOrCreate(
                    ['student_fee_plan_id' => $studentPlan->id, 'sequence' => $sequence],
                    [
                        'institute_id' => $institute->id,
                        'branch_id' => $student->branch_id,
                        'student_id' => $student->id,
                        'due_date' => $dueDate,
                        'amount' => $perInstallment,
                        'paid_amount' => $paid,
                        'status' => $status,
                        'paid_at' => $paid > 0 ? now()->subDays(20 - $sequence)->toDateString() : null,
                    ]
                );

                if ($paid > 0) {
                    FeePayment::updateOrCreate(
                        ['fee_installment_id' => $installment->id, 'reference_no' => 'QA-FEE-'.$installment->id],
                        [
                            'institute_id' => $institute->id,
                            'branch_id' => $student->branch_id,
                            'student_fee_plan_id' => $studentPlan->id,
                            'student_id' => $student->id,
                            'amount' => $paid,
                            'payment_date' => now()->subDays(20 - $sequence)->toDateString(),
                            'payment_method' => $sequence % 2 === 0 ? 'cash' : 'bkash',
                            'receipt_number' => 'QA-RCPT-'.$installment->id,
                            'note' => 'QA seeded fee payment.',
                        ]
                    );
                }
            }
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function seedTransactions(Institute $institute, array $config): void
    {
        $incomes = [
            ['Admission Fee', 2500],
            ['Course Fee', 6000],
            ['Donation', 15000],
            ['Training Material Sale', 1200],
        ];

        $expenses = [
            ['Office Rent', 18000],
            ['Utilities', 4500],
            ['Training Materials', 7200],
        ];

        foreach ($incomes as $index => [$category, $amount]) {
            Transaction::updateOrCreate(
                ['institute_id' => $institute->id, 'receipt_number' => 'QA-'.$config['code'].'-INC-'.$index],
                [
                    'type' => 'income',
                    'category' => $category,
                    'amount' => $amount,
                    'transaction_date' => now()->subDays(5 + $index * 7)->toDateString(),
                    'payment_method' => $index % 2 === 0 ? 'bkash' : 'cash',
                    'description' => 'QA seeded income transaction.',
                    'status' => 'approved',
                ]
            );
        }

        foreach ($expenses as $index => [$category, $amount]) {
            Transaction::updateOrCreate(
                ['institute_id' => $institute->id, 'receipt_number' => 'QA-'.$config['code'].'-EXP-'.$index],
                [
                    'type' => 'expense',
                    'category' => $category,
                    'amount' => $amount,
                    'transaction_date' => now()->subDays(10 + $index * 9)->toDateString(),
                    'payment_method' => 'cash',
                    'description' => 'QA seeded expense transaction.',
                    'status' => 'approved',
                ]
            );
        }
    }

    /**
     * @param  array<int, User>  $users
     */
    private function seedFinance(Institute $institute, array $users): void
    {
        $accounts = [
            ['1000', 'QA Cash', 'asset', 'current_asset', 'debit'],
            ['1100', 'QA Accounts Receivable', 'asset', 'current_asset', 'debit'],
            ['2000', 'QA Accounts Payable', 'liability', 'current_liability', 'credit'],
            ['3000', 'QA Owner Equity', 'equity', 'equity', 'credit'],
            ['4000', 'QA Tuition Income', 'income', 'operating_income', 'credit'],
            ['5000', 'QA Salary Expense', 'expense', 'operating_expense', 'debit'],
        ];

        foreach ($accounts as [$code, $name, $type, $subType, $normal]) {
            ChartOfAccount::updateOrCreate(
                ['institute_id' => $institute->id, 'code' => $code],
                [
                    'name' => $name,
                    'type' => $type,
                    'sub_type' => $subType,
                    'normal_balance' => $normal,
                    'is_system' => false,
                    'is_active' => true,
                    'description' => 'QA seeded chart of accounts row.',
                ]
            );
        }

        $categories = [
            ['income', 'QA Tuition Fees'],
            ['income', 'QA Admission Fees'],
            ['expense', 'QA Salary'],
            ['expense', 'QA Office Rent'],
        ];

        foreach ($categories as [$kind, $name]) {
            FinanceCategory::updateOrCreate(
                ['institute_id' => $institute->id, 'kind' => $kind, 'name' => $name],
                [
                    'is_system' => false,
                    'is_active' => true,
                ]
            );
        }

        $admin = $users[0] ?? null;

        $invoices = [
            ['QA-INV-QAGROW-001', 'open', 0],
            ['QA-INV-QAGROW-002', 'paid', 12000],
        ];

        foreach ($invoices as [$number, $status, $paid]) {
            $total = 12000;

            $invoice = FinanceInvoice::updateOrCreate(
                ['institute_id' => $institute->id, 'invoice_no' => $number],
                [
                    'customer_type' => 'student',
                    'customer_name' => 'QA Invoice Customer',
                    'customer_email' => 'qa.customer@example.com',
                    'customer_phone' => $this->phone($number),
                    'customer_address' => 'QA Address, Dhaka',
                    'invoice_date' => now()->subDays(10)->toDateString(),
                    'due_date' => now()->addDays(10)->toDateString(),
                    'subtotal' => $total,
                    'discount_amount' => 0,
                    'tax_amount' => 0,
                    'total_amount' => $total,
                    'paid_amount' => $paid,
                    'due_amount' => $total - $paid,
                    'status' => $status,
                    'notes' => 'QA seeded finance invoice.',
                    'terms' => 'Payment due within 30 days.',
                    'created_by' => $admin?->id,
                ]
            );

            FinanceInvoiceItem::updateOrCreate(
                ['invoice_id' => $invoice->id, 'description' => 'QA Training Service'],
                [
                    'quantity' => 1,
                    'unit_price' => $total,
                    'tax_amount' => 0,
                    'line_total' => $total,
                ]
            );
        }
    }

    /**
     * @param  array<int, User>  $users
     */
    private function seedPayroll(Institute $institute, array $users): void
    {
        $months = [now()->subMonth()->format('Y-m'), now()->format('Y-m')];

        foreach ($users as $user) {
            foreach ($months as $index => $month) {
                $basic = (float) ($user->monthly_salary ?: 30000);

                SalarySheet::updateOrCreate(
                    ['institute_id' => $institute->id, 'user_id' => $user->id, 'month' => $month],
                    [
                        'basic_salary' => $basic,
                        'allowance' => 2000,
                        'bonus' => 0,
                        'overtime' => 0,
                        'advance_salary' => 0,
                        'deduction' => 500,
                        'net_salary' => $basic + 2000 - 500,
                        'status' => $index === 0 ? 'paid' : 'pending',
                        'paid_on' => $index === 0 ? now()->subMonth()->endOfMonth()->toDateString() : null,
                        'payment_method' => 'bank',
                        'slip_number' => 'QA-SLIP-'.$user->id.'-'.$month,
                        'notes' => 'QA seeded salary sheet.',
                    ]
                );
            }
        }
    }

    /**
     * @param  array<int, User>  $users
     */
    private function seedCrm(Institute $institute, array $users): void
    {
        $owner = $users[2] ?? $users[0] ?? null;
        $sources = array_keys(Lead::SOURCES);
        $statuses = [Lead::STATUS_NEW, Lead::STATUS_CONTACTED, Lead::STATUS_QUALIFIED, Lead::STATUS_FOLLOW_UP, Lead::STATUS_CONVERTED, Lead::STATUS_LOST];

        for ($i = 0; $i < 8; $i++) {
            Lead::updateOrCreate(
                ['institute_id' => $institute->id, 'phone' => $this->phone('QA-LEAD-'.$i)],
                [
                    'name' => 'QA Lead '.($i + 1),
                    'email' => 'qa.lead'.$i.'@example.com',
                    'source' => $sources[$i % count($sources)],
                    'status' => $statuses[$i % count($statuses)],
                    'course_id' => null,
                    'assigned_to' => $owner?->id,
                    'notes' => 'QA seeded lead.',
                    'next_follow_up_at' => now()->addDays($i + 1),
                ]
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $structure
     * @param  array<int, Student>  $students
     * @param  array<int, User>  $users
     */
    private function seedEvaluations(
        Institute $institute,
        array $structure,
        array $students,
        array $users
    ): void {
        $trainers = array_values(array_filter($users, fn (User $user) => $user->role === 'trainer'));

        if ($trainers === []) {
            return;
        }

        $selected = array_slice($students, 0, 5);

        foreach ($selected as $index => $student) {
            InternalEvaluation::firstOrCreate(
                [
                    'institute_id' => $institute->id,
                    'student_id' => $student->id,
                    'batch_id' => $student->batch_id,
                ],
                [
                    'trainer_id' => $trainers[$index % count($trainers)]->id,
                    'rating_score' => 3 + ($index % 3),
                    'review_comments' => 'QA seeded internal evaluation.',
                    'is_anonymous' => $index % 2 === 0,
                ]
            );
        }
    }

    private function seedTenantNotes(Institute $institute): void
    {
        TenantNote::firstOrCreate(
            ['institute_id' => $institute->id, 'body' => 'QA internal note: customer is on the Growth plan.'],
            ['user_id' => null]
        );

        TenantNote::firstOrCreate(
            ['institute_id' => $institute->id, 'body' => 'QA internal note: follow up about onboarding training.'],
            ['user_id' => null]
        );
    }

    /**
     * @param  array<int, User>  $users
     * @param  array<string, mixed>  $config
     */
    private function seedSupport(Institute $institute, array $users, array $config): void
    {
        $requester = $users[0] ?? null;
        $tickets = [
            [
                'subject' => 'QA Support: Cannot open exam results',
                'message' => 'The QA exam result page shows an error when filtering by batch.',
                'category' => SupportTicket::CATEGORY_TECHNICAL,
                'priority' => SupportTicket::PRIORITY_HIGH,
                'status' => SupportTicket::STATUS_OPEN,
                'first_responded_at' => now()->subHours(3),
                'replies' => [
                    ['body' => 'Thanks for reporting this. We are checking the batch filter.', 'is_staff' => true, 'is_internal' => false],
                    ['body' => 'Internal: reproduce with QAGROW batch id on staging.', 'is_staff' => true, 'is_internal' => true],
                ],
            ],
            [
                'subject' => 'QA Support: Invoice PDF question',
                'message' => 'How do I download the QA platform invoice PDF?',
                'category' => SupportTicket::CATEGORY_BILLING,
                'priority' => SupportTicket::PRIORITY_NORMAL,
                'status' => $config['code'] === 'QAGROW' ? SupportTicket::STATUS_RESOLVED : SupportTicket::STATUS_PENDING,
                'first_responded_at' => now()->subDay(),
                'resolved_at' => $config['code'] === 'QAGROW' ? now()->subHours(20) : null,
                'replies' => [
                    ['body' => 'Open Billing -> Invoices and use the download action.', 'is_staff' => true, 'is_internal' => false],
                ],
            ],
        ];

        foreach ($tickets as $definition) {
            $ticket = SupportTicket::updateOrCreate(
                ['institute_id' => $institute->id, 'subject' => $definition['subject']],
                [
                    'user_id' => $requester?->id,
                    'message' => $definition['message'],
                    'category' => $definition['category'],
                    'priority' => $definition['priority'],
                    'status' => $definition['status'],
                    'last_reply_at' => now()->subHours(2),
                    'first_responded_at' => $definition['first_responded_at'],
                    'resolved_at' => $definition['resolved_at'] ?? null,
                ]
            );

            foreach ($definition['replies'] as $reply) {
                SupportTicketReply::firstOrCreate(
                    ['ticket_id' => $ticket->id, 'body' => $reply['body']],
                    [
                        'user_id' => $requester?->id,
                        'is_staff' => $reply['is_staff'],
                        'is_internal' => $reply['is_internal'],
                    ]
                );
            }
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function seedPlatformBilling(
        Institute $institute,
        Subscription $subscription,
        Plan $plan,
        array $config
    ): void {
        $price = (float) $plan->price;

        PlatformInvoice::updateOrCreate(
            ['number' => 'QA-INV-'.$config['code'].'-001'],
            [
                'institute_id' => $institute->id,
                'subscription_id' => $subscription->id,
                'plan_id' => $plan->id,
                'status' => PlatformInvoice::STATUS_PAID,
                'subtotal' => $price,
                'tax' => 0,
                'total' => $price,
                'amount_paid' => $price,
                'currency' => 'BDT',
                'billing_interval' => 'month',
                'period_start' => now()->subMonth()->toDateString(),
                'period_end' => now()->toDateString(),
                'issued_at' => now()->subMonth(),
                'due_at' => now()->subMonth()->addDays(7),
                'paid_at' => now()->subMonth()->addDays(3),
                'gateway' => 'manual',
                'line_items' => [
                    ['description' => $plan->name.' plan (monthly)', 'amount' => $price],
                ],
            ]
        );

        PlatformInvoice::updateOrCreate(
            ['number' => 'QA-INV-'.$config['code'].'-002'],
            [
                'institute_id' => $institute->id,
                'subscription_id' => $subscription->id,
                'plan_id' => $plan->id,
                'status' => PlatformInvoice::STATUS_OPEN,
                'subtotal' => $price,
                'tax' => 0,
                'total' => $price,
                'amount_paid' => 0,
                'currency' => 'BDT',
                'billing_interval' => 'month',
                'period_start' => now()->toDateString(),
                'period_end' => now()->addMonth()->toDateString(),
                'issued_at' => now()->subDays(5),
                'due_at' => $config['code'] === 'QASTART' ? now()->subDays(2) : now()->addDays(7),
                'gateway' => 'manual',
                'line_items' => [
                    ['description' => $plan->name.' plan (monthly)', 'amount' => $price],
                ],
            ]
        );

        $metrics = [
            'students' => Student::where('institute_id', $institute->id)->count(),
            'users' => User::withoutGlobalScope('institute')->where('institute_id', $institute->id)->count(),
            'storage_mb' => 128,
            'sms' => 250,
        ];

        foreach ($metrics as $metric => $value) {
            UsageRecord::updateOrCreate(
                ['institute_id' => $institute->id, 'metric' => $metric],
                [
                    'subscription_id' => $subscription->id,
                    'value' => $value,
                    'recorded_at' => now(),
                    'metadata' => ['source' => 'qa-seeder'],
                ]
            );
        }
    }

    private function seedPlatformOperators(): void
    {
        $operators = [
            ['qa.owner@stp.test', 'QA Platform Owner', 'owner'],
            ['qa.support@stp.test', 'QA Support Agent', 'support'],
            ['qa.billing@stp.test', 'QA Billing Manager', 'billing'],
            ['qa.developer@stp.test', 'QA Developer', 'developer'],
        ];

        foreach ($operators as [$email, $name, $role]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make(self::PASSWORD),
                    'phone' => $this->phone($email),
                    'designation' => 'Platform '.ucfirst($role),
                ]
            );

            $user->forceFill([
                'institute_id' => null,
                'branch_id' => null,
                'role' => 'admin',
                'is_super_admin' => true,
                'platform_role' => $role,
                'platform_status' => 'active',
                'email_verified_at' => now(),
            ])->save();
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $tenants
     */
    private function seedAnnouncements(array $tenants): void
    {
        $owner = User::withoutGlobalScope('institute')->where('email', 'qa.owner@stp.test')->first();

        $all = PlatformAnnouncement::updateOrCreate(
            ['title' => 'QA Announcement: Platform maintenance window'],
            [
                'body' => 'The QA environment will be unavailable for scheduled maintenance.',
                'severity' => PlatformAnnouncement::SEVERITY_INFO,
                'audience' => PlatformAnnouncement::AUDIENCE_ALL,
                'status' => PlatformAnnouncement::STATUS_PUBLISHED,
                'published_at' => now()->subDay(),
                'recipients_count' => count($tenants),
                'created_by' => $owner?->id,
            ]
        );

        $trial = PlatformAnnouncement::updateOrCreate(
            ['title' => 'QA Announcement: Trial ending soon'],
            [
                'body' => 'Your trial is ending soon. Add a payment method to keep access.',
                'severity' => PlatformAnnouncement::SEVERITY_WARNING,
                'audience' => PlatformAnnouncement::AUDIENCE_TRIALING,
                'status' => PlatformAnnouncement::STATUS_PUBLISHED,
                'published_at' => now()->subHours(12),
                'recipients_count' => 1,
                'created_by' => $owner?->id,
            ]
        );

        foreach ($tenants as $tenant) {
            /** @var Institute $institute */
            $institute = $tenant['institute'];

            PlatformAnnouncementDelivery::updateOrCreate(
                ['announcement_id' => $all->id, 'institute_id' => $institute->id],
                ['emailed_at' => now()->subDay(), 'read_at' => null]
            );

            if ($tenant['config']['status'] === 'trialing') {
                PlatformAnnouncementDelivery::updateOrCreate(
                    ['announcement_id' => $trial->id, 'institute_id' => $institute->id],
                    ['emailed_at' => now()->subHours(12), 'read_at' => null]
                );
            }
        }
    }

    private function phone(string $seed, string $prefix = '017'): string
    {
        return $prefix.str_pad((string) (abs(crc32($seed)) % 100000000), 8, '0', STR_PAD_LEFT);
    }
}
