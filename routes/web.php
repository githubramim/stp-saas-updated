<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AssessmentAttemptController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\BatchController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\CrmController;
use App\Http\Controllers\DemoRequestController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ExamResultController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\HRController;
use App\Http\Controllers\IdCardController;
use App\Http\Controllers\InstituteController;
use App\Http\Controllers\InternalEvaluationController;
use App\Http\Controllers\MarketingController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PbtmController;
use App\Http\Controllers\Platform\AuditController as PlatformAuditController;
use App\Http\Controllers\Platform\AnnouncementController as PlatformAnnouncementController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\DemoRequestController as PlatformDemoRequestController;
use App\Http\Controllers\Platform\HealthController as PlatformHealthController;
use App\Http\Controllers\Platform\ImpersonationController as PlatformImpersonationController;
use App\Http\Controllers\Platform\InvoiceController as PlatformInvoiceController;
use App\Http\Controllers\Platform\PlanController as PlatformPlanController;
use App\Http\Controllers\Platform\SettingController as PlatformSettingController;
use App\Http\Controllers\Platform\SupportTicketController as PlatformSupportTicketController;
use App\Http\Controllers\Platform\TenantController as PlatformTenantController;
use App\Http\Controllers\Platform\UserController as PlatformUserController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\StudyMaterialController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UiStateController;
use App\Http\Controllers\Webhooks\SslCommerzWebhookController;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Institute;
use App\Models\Project;
use App\Models\Resource;
use App\Models\Student;
use App\Models\Transaction;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/', function () {
    try {
        $stats = [
            'institutes' => Institute::count(),
            'courses' => Course::count(),
            'batches' => Batch::count(),
            'students' => Student::count(),
        ];
        $courses = Course::orderBy('name')->limit(10)->pluck('name');
    } catch (Throwable) {
        // The landing page must render even if the database is unreachable.
        $stats = ['institutes' => 0, 'courses' => 0, 'batches' => 0, 'students' => 0];
        $courses = collect();
    }

    return view('welcome', ['stats' => $stats, 'courses' => $courses]);
});

// Machine-readable readiness probe (load balancer / uptime monitor).
Route::get('/health', HealthController::class)->name('health');

// Public marketing and compliance pages.
Route::get('/pricing', [MarketingController::class, 'pricing'])->name('pricing');
Route::get('/help', [MarketingController::class, 'help'])->name('help');
Route::get('/legal/terms', [MarketingController::class, 'terms'])->name('legal.terms');
Route::get('/legal/privacy', [MarketingController::class, 'privacy'])->name('legal.privacy');

Route::get('/demo', [DemoRequestController::class, 'create'])->name('demo.create');
Route::post('/demo', [DemoRequestController::class, 'store'])
    ->middleware('throttle:'.max(1, (int) config('marketing.demo.throttle_per_minute', 3)).',1')
    ->name('demo.store');

Route::get('/apply', [StudentController::class, 'showForm'])->name('apply');
Route::get('/apply/courses/{institute}', [StudentController::class, 'getCourses'])->name('apply.courses');
Route::get('/apply/batches/{course}', [StudentController::class, 'getBatches'])->name('apply.batches');
Route::post('/apply/store', [StudentController::class, 'store'])->name('apply.store');
Route::get('/apply/success/{referenceNo}', [StudentController::class, 'success'])->name('apply.success');

// Public Student Portal
Route::get('/portal', [StudentPortalController::class, 'index'])->name('portal.index');
Route::post('/portal', [StudentPortalController::class, 'show'])->name('portal.show');
Route::post('/portal/verify', [StudentPortalController::class, 'verify'])->name('portal.verify');
Route::get('/portal/material/{studyMaterial}/download', [StudentPortalController::class, 'downloadMaterial'])->name('portal.material.download');
Route::post('/portal/evaluation/store', [StudentPortalController::class, 'submitEvaluation'])->name('portal.evaluation.store');

// Student online assessments (BRD module #13). Student identity comes from the
// verified portal session; no staff branch scope is applied to these routes.
Route::get('/portal/exams', [AssessmentAttemptController::class, 'index'])->name('portal.exams.index');
Route::get('/portal/exams/answers/{answer}/file', [AssessmentAttemptController::class, 'answerFile'])->name('portal.exams.answer.file');
Route::get('/portal/exams/{exam}/instructions', [AssessmentAttemptController::class, 'instructions'])->name('portal.exams.instructions');
Route::post('/portal/exams/{exam}/start', [AssessmentAttemptController::class, 'start'])->name('portal.exams.start');
Route::get('/portal/exams/attempts/{attempt}', [AssessmentAttemptController::class, 'take'])->name('portal.exams.take');
Route::post('/portal/exams/attempts/{attempt}/answers/{question}', [AssessmentAttemptController::class, 'saveAnswer'])->name('portal.exams.answer');
Route::post('/portal/exams/attempts/{attempt}/submit', [AssessmentAttemptController::class, 'submit'])->name('portal.exams.submit');
Route::get('/portal/exams/attempts/{attempt}/result', [AssessmentAttemptController::class, 'result'])->name('portal.exams.result');

// Public QR self-attendance landing page (BRD module #10)
Route::get('/attendance/scan/{token}', [AttendanceController::class, 'scanForm'])->name('attendance.scan');
Route::post('/attendance/scan/{token}', [AttendanceController::class, 'scanStore'])->name('attendance.scan.store');

// Public ID card profile reached by scanning the QR printed on a card (BRD module #19)
Route::get('/id-card/{type}/{id}/{token}', [IdCardController::class, 'profile'])
    ->whereIn('type', ['student', 'employee'])
    ->name('id-cards.profile');

// Payment gateway returns are public because the gateway posts to them; the
// payload is only ever trusted after server-to-server validation.
Route::match(['get', 'post'], '/billing/payment/success', [BillingController::class, 'paymentSuccess'])
    ->name('billing.payment.success');
Route::match(['get', 'post'], '/billing/payment/fail', [BillingController::class, 'paymentFail'])
    ->name('billing.payment.fail');
Route::match(['get', 'post'], '/billing/payment/cancel', [BillingController::class, 'paymentCancel'])
    ->name('billing.payment.cancel');

Route::post('/webhooks/sslcommerz', SslCommerzWebhookController::class)
    ->name('webhooks.sslcommerz');

Route::middleware('auth')->group(function () {
    // Clean-URL UI state: replaces `?create=1` and filter query strings.
    Route::get('/open-create/{area}', [UiStateController::class, 'openCreate'])
        ->where('area', '[a-z.\-]+')
        ->name('ui.open-create');
    // Filter forms across the app POST to this endpoint so their fields never
    // appear in the address bar; direct links still use GET.
    Route::match(['get', 'post'], '/ui/set/{area}/{params?}', [UiStateController::class, 'setParams'])
        ->where('area', '[a-z.\-]+')
        ->where('params', '.*')
        ->name('ui.set');

    // Language switch for the bilingual UI (English / Bangla).
    Route::post('/locale', function (Request $request) {
        $data = $request->validate([
            'locale' => ['required', 'string', Rule::in(array_keys((array) config('app.available_locales', ['en' => 'English'])))],
        ]);

        $request->session()->put('locale', $data['locale']);

        return back();
    })->name('locale.update');

    // Tenant support inbox (BRD module #1: platform support management).
    Route::get('/support', [SupportTicketController::class, 'index'])->name('support.index');
    Route::post('/support', [SupportTicketController::class, 'store'])->name('support.store');
    Route::get('/support/{ticket}', [SupportTicketController::class, 'show'])->name('support.show');
    Route::post('/support/{ticket}/reply', [SupportTicketController::class, 'reply'])->name('support.reply');
    Route::post('/support/{ticket}/close', [SupportTicketController::class, 'close'])->name('support.close');
    Route::post('/support/announcements/{announcement}/read', [SupportTicketController::class, 'markAnnouncementRead'])
        ->name('support.announcements.read');

    Route::get('/dashboard', function () {
        $institute = Auth::user()->institute;
        $instituteId = $institute?->id;
        $projects = $institute ? Project::where('institute_id', $institute->id)->get() : collect();

        // Plan-driven quick actions. Null means unrestricted (platform operator
        // or a legacy tenant with no plan feature list).
        $planFeatures = $institute && ! Auth::user()->isSuperAdmin()
            ? app(\App\Services\Billing\PlanLimitService::class)->featureKeys($institute)
            : null;

        $courseCount = $institute ? Course::where('institute_id', $institute->id)->count() : 0;
        $batchCount = $institute ? Batch::where('institute_id', $institute->id)->count() : 0;
        $studentCount = $institute ? Student::where('institute_id', $institute->id)->count() : 0;
        $appliedCount = $institute ? Student::where('institute_id', $institute->id)->where('status', 'applied')->count() : 0;
        $admittedCount = $institute ? Student::where('institute_id', $institute->id)->where('status', 'admitted')->count() : 0;
        $rejectedCount = $institute ? Student::where('institute_id', $institute->id)->where('status', 'rejected')->count() : 0;

        $projectStats = $projects->map(fn ($p) => [
            'project' => $p,
            'courses' => Course::where('project_id', $p->id)->count(),
            'batches' => Batch::where('project_id', $p->id)->count(),
            'students' => Student::where('project_id', $p->id)->count(),
            'applied' => Student::where('project_id', $p->id)->where('status', 'applied')->count(),
            'admitted' => Student::where('project_id', $p->id)->where('status', 'admitted')->count(),
        ]);

        $allStudents = $institute ? Student::with(['course', 'batch', 'project'])
            ->where('institute_id', $institute->id)
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get() : collect();

        $institutesCount = Institute::count();

        $todaySessions = $institute ? AttendanceSession::where('institute_id', $institute->id)
            ->whereDate('session_date', today())->count() : 0;

        $todayRows = $institute ? Attendance::where('institute_id', $institute->id)
            ->whereDate('created_at', today())
            // Attendance of the selected branch's students only (BRD module #21).
            ->whereHas('student', fn ($q) => $q->where('branch_id', BranchContext::scopeId()))
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status') : collect();

        $todayPresent = (int) ($todayRows->get(Attendance::STATUS_PRESENT, 0) + $todayRows->get(Attendance::STATUS_LATE, 0));
        $todayAbsent = (int) $todayRows->get(Attendance::STATUS_ABSENT, 0);
        $todayTotal = $todayPresent + $todayAbsent;

        $examCount = $institute ? Exam::where('institute_id', $institute->id)->count() : 0;
        $publishedExamCount = $institute ? Exam::where('institute_id', $institute->id)
            ->where('status', Exam::STATUS_PUBLISHED)->count() : 0;
        $awaitingPublication = $examCount - $publishedExamCount;

        // ===== Financial metrics (current month income/expense) â€” Admin Dashboard upgrade (BRD module #1/#3) =====
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        $monthlyIncome = (float) Transaction::where('institute_id', $instituteId)
            ->where('type', 'income')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $monthlyExpense = (float) Transaction::where('institute_id', $instituteId)
            ->where('type', 'expense')
            ->whereBetween('transaction_date', [$monthStart, $monthEnd])
            ->sum('amount');

        $netCashflow = $monthlyIncome - $monthlyExpense;

        // ===== Financial performance trend (last 6 months) for analytics chart =====
        $financialTrend = collect();
        for ($i = 5; $i >= 0; $i--) {
            $start = now()->subMonths($i)->startOfMonth();
            $end = now()->subMonths($i)->endOfMonth();

            $income = (float) Transaction::where('institute_id', $instituteId)
                ->where('type', 'income')
                ->whereBetween('transaction_date', [$start, $end])
                ->sum('amount');

            $expense = (float) Transaction::where('institute_id', $instituteId)
                ->where('type', 'expense')
                ->whereBetween('transaction_date', [$start, $end])
                ->sum('amount');

            $financialTrend->push([
                'label' => now()->subMonths($i)->translatedFormat('M Y'),
                'income' => $income,
                'expense' => $expense,
            ]);
        }

        // ===== Trainer / Instructor count =====
        $trainerCount = User::where('institute_id', $instituteId)
            ->where('role', 'trainer')
            ->where('branch_id', BranchContext::scopeId())
            ->count();

        // ===== Damaged / Maintenance lab resources alert =====
        $damagedResourcesCount = Resource::where('institute_id', $instituteId)
            ->whereIn('condition', ['damaged', 'under_maintenance'])
            ->count();

        $damagedResources = Resource::where('institute_id', $instituteId)
            ->whereIn('condition', ['damaged', 'under_maintenance'])
            ->orderBy('condition', 'asc')
            ->take(8)
            ->get();

        // ===== Course-wise student distribution (chart data) =====
        $courseDistribution = Course::where('institute_id', $instituteId)
            ->withCount('students')
            ->get();

        // ===== Low attendance warnings (<80%), statuses admitted/active (BRD module #10 fix) =====
        $lowAttendanceStudents = Student::where('institute_id', $instituteId)
            ->whereIn('status', ['admitted', 'active'])
            ->has('attendances')
            ->with(['batch.course'])
            ->get()
            ->filter(fn ($student) => ($student->attendanceSummary()['percentage'] ?? 0) < 80)
            ->take(10);

        return view('dashboard', compact(
            'institute', 'projects', 'projectStats', 'courseCount', 'batchCount', 'studentCount',
            'appliedCount', 'admittedCount', 'rejectedCount', 'allStudents', 'institutesCount',
            'todaySessions', 'todayPresent', 'todayAbsent', 'todayTotal',
            'examCount', 'publishedExamCount', 'awaitingPublication',
            'monthlyIncome', 'monthlyExpense', 'netCashflow', 'financialTrend',
            'damagedResourcesCount', 'damagedResources', 'trainerCount', 'courseDistribution',
            'lowAttendanceStudents', 'planFeatures'
        ));
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // First-run setup wizard. Registration already creates a usable tenant;
    // this is the guided path for profile, first course/batch and staff invite.
    Route::prefix('onboarding')->name('onboarding.')->middleware('permission:settings.manage')->group(function () {
        Route::get('/', [OnboardingController::class, 'index'])->name('index');
        Route::patch('/institute', [OnboardingController::class, 'updateInstitute'])->name('institute');
        Route::post('/courses', [OnboardingController::class, 'storeCourse'])->name('courses.store');
        Route::post('/batches', [OnboardingController::class, 'storeBatch'])->name('batches.store');
        Route::post('/staff', [OnboardingController::class, 'inviteStaff'])->name('staff.invite');
        Route::post('/complete', [OnboardingController::class, 'complete'])->name('complete');
    });

    // Tenant billing console. Always reachable, including while suspended, so
    // the tenant can settle an invoice and recover access.
    Route::prefix('billing')->name('billing.')->group(function () {
        Route::get('/', [BillingController::class, 'index'])->name('index');
        Route::get('/plans', [BillingController::class, 'plans'])->name('plans');
        Route::post('/plans/{plan}/subscribe', [BillingController::class, 'subscribe'])->name('subscribe');
        Route::get('/invoices', [BillingController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/{invoice}', [BillingController::class, 'invoice'])->name('invoice');
        Route::post('/invoices/{invoice}/checkout', [BillingController::class, 'checkout'])->name('checkout');
        Route::post('/payment-method', [BillingController::class, 'updatePaymentMethod'])->name('payment-method.update');
        Route::post('/cancel', [BillingController::class, 'cancel'])->name('cancel');
        Route::post('/resume', [BillingController::class, 'resume'])->name('resume');
    });

    // Leaving impersonation must stay available to the impersonated tenant
    // account itself (it is no longer a super admin in the session).
    Route::post('/impersonation/stop', [PlatformImpersonationController::class, 'stop'])
        ->name('impersonation.stop');

    // Platform (super admin) console: tenants, plans, invoices and revenue.
    // "platform" enforces membership; "platform.permission" narrows the route
    // by the operator's platform role (owner/support/billing/developer).
    Route::prefix('platform')->name('platform.')->middleware('platform')->group(function () {
        Route::get('/', [PlatformDashboardController::class, 'index'])
            ->middleware('platform.permission:platform.dashboard.view')
            ->name('dashboard');

        Route::get('/tenants', [PlatformTenantController::class, 'index'])
            ->middleware('platform.permission:platform.tenants.view')
            ->name('tenants.index');
        Route::post('/tenants', [PlatformTenantController::class, 'store'])
            ->middleware('platform.permission:platform.tenants.create')
            ->name('tenants.store');
        Route::get('/tenants/{institute}', [PlatformTenantController::class, 'show'])
            ->middleware('platform.permission:platform.tenants.view')
            ->withTrashed()
            ->name('tenants.show');
        Route::post('/tenants/{institute}/plan', [PlatformTenantController::class, 'changePlan'])
            ->middleware('platform.permission:platform.billing.manage')
            ->name('tenants.plan');
        Route::post('/tenants/{institute}/suspend', [PlatformTenantController::class, 'suspend'])
            ->middleware('platform.permission:platform.tenants.manage')
            ->name('tenants.suspend');
        Route::post('/tenants/{institute}/reactivate', [PlatformTenantController::class, 'reactivate'])
            ->middleware('platform.permission:platform.tenants.manage')
            ->name('tenants.reactivate');
        Route::post('/tenants/{institute}/extend-trial', [PlatformTenantController::class, 'extendTrial'])
            ->middleware('platform.permission:platform.tenants.manage')
            ->name('tenants.extend-trial');
        Route::post('/tenants/{institute}/domains', [PlatformTenantController::class, 'updateDomains'])
            ->middleware('platform.permission:platform.tenants.domains')
            ->name('tenants.domains');
        Route::post('/tenants/{institute}/impersonate', [PlatformImpersonationController::class, 'start'])
            ->middleware('platform.permission:platform.tenants.impersonate')
            ->name('tenants.impersonate');
        Route::get('/tenants/{institute}/export', [PlatformTenantController::class, 'export'])
            ->middleware('platform.permission:platform.tenants.export')
            ->withTrashed()
            ->name('tenants.export');
        Route::delete('/tenants/{institute}', [PlatformTenantController::class, 'destroy'])
            ->middleware('platform.permission:platform.tenants.delete')
            ->name('tenants.destroy');
        Route::post('/tenants/{institute}/restore', [PlatformTenantController::class, 'restore'])
            ->middleware('platform.permission:platform.tenants.restore')
            ->withTrashed()
            ->name('tenants.restore');
        Route::delete('/tenants/{institute}/purge', [PlatformTenantController::class, 'purge'])
            ->middleware('platform.permission:platform.tenants.purge')
            ->withTrashed()
            ->name('tenants.purge');
        Route::post('/tenants/{institute}/notes', [PlatformTenantController::class, 'storeNote'])
            ->middleware('platform.permission:platform.tenants.manage')
            ->name('tenants.notes.store');
        Route::delete('/tenants/{institute}/notes/{note}', [PlatformTenantController::class, 'destroyNote'])
            ->middleware('platform.permission:platform.tenants.manage')
            ->name('tenants.notes.destroy');

        Route::get('/demo-requests', [PlatformDemoRequestController::class, 'index'])
            ->middleware('platform.permission:platform.demo-requests.view')
            ->name('demo-requests.index');
        Route::post('/demo-requests/{demoRequest}/contacted', [PlatformDemoRequestController::class, 'markContacted'])
            ->middleware('platform.permission:platform.demo-requests.manage')
            ->name('demo-requests.contacted');

        Route::get('/plans', [PlatformPlanController::class, 'index'])
            ->middleware('platform.permission:platform.plans.view')
            ->name('plans.index');
        Route::post('/plans', [PlatformPlanController::class, 'store'])
            ->middleware('platform.permission:platform.plans.manage')
            ->name('plans.store');
        Route::put('/plans/{plan}', [PlatformPlanController::class, 'update'])
            ->middleware('platform.permission:platform.plans.manage')
            ->name('plans.update');

        Route::get('/invoices', [PlatformInvoiceController::class, 'index'])
            ->middleware('platform.permission:platform.billing.view')
            ->name('invoices.index');
        Route::post('/invoices', [PlatformInvoiceController::class, 'store'])
            ->middleware('platform.permission:platform.billing.manage')
            ->name('invoices.store');
        Route::post('/invoices/{invoice}/paid', [PlatformInvoiceController::class, 'markPaid'])
            ->middleware('platform.permission:platform.billing.manage')
            ->name('invoices.paid');
        Route::post('/invoices/{invoice}/void', [PlatformInvoiceController::class, 'void'])
            ->middleware('platform.permission:platform.billing.manage')
            ->name('invoices.void');

        Route::get('/support', [PlatformSupportTicketController::class, 'index'])
            ->middleware('platform.permission:platform.support.view')
            ->name('support.index');
        Route::get('/support/{ticket}', [PlatformSupportTicketController::class, 'show'])
            ->middleware('platform.permission:platform.support.view')
            ->name('support.show');
        Route::post('/support/{ticket}/reply', [PlatformSupportTicketController::class, 'reply'])
            ->middleware('platform.permission:platform.support.manage')
            ->name('support.reply');
        Route::post('/support/{ticket}/internal-note', [PlatformSupportTicketController::class, 'internalNote'])
            ->middleware('platform.permission:platform.support.manage')
            ->name('support.internal-note');
        Route::post('/support/{ticket}/assign', [PlatformSupportTicketController::class, 'assign'])
            ->middleware('platform.permission:platform.support.manage')
            ->name('support.assign');
        Route::post('/support/{ticket}/priority', [PlatformSupportTicketController::class, 'updatePriority'])
            ->middleware('platform.permission:platform.support.manage')
            ->name('support.priority');
        Route::post('/support/{ticket}/status', [PlatformSupportTicketController::class, 'updateStatus'])
            ->middleware('platform.permission:platform.support.manage')
            ->name('support.status');

        // MS7: tenant communication and broadcast announcements.
        Route::get('/announcements', [PlatformAnnouncementController::class, 'index'])
            ->middleware('platform.permission:platform.communication.view')
            ->name('announcements.index');
        Route::post('/announcements', [PlatformAnnouncementController::class, 'store'])
            ->middleware('platform.permission:platform.communication.manage')
            ->name('announcements.store');
        Route::put('/announcements/{announcement}', [PlatformAnnouncementController::class, 'update'])
            ->middleware('platform.permission:platform.communication.manage')
            ->name('announcements.update');
        Route::post('/announcements/{announcement}/publish', [PlatformAnnouncementController::class, 'publish'])
            ->middleware('platform.permission:platform.communication.manage')
            ->name('announcements.publish');
        Route::post('/announcements/{announcement}/archive', [PlatformAnnouncementController::class, 'archive'])
            ->middleware('platform.permission:platform.communication.manage')
            ->name('announcements.archive');
        Route::delete('/announcements/{announcement}', [PlatformAnnouncementController::class, 'destroy'])
            ->middleware('platform.permission:platform.communication.manage')
            ->name('announcements.destroy');

        // MS3: platform operator directory and access control.
        Route::get('/users', [PlatformUserController::class, 'index'])
            ->middleware('platform.permission:platform.users.view')
            ->name('users.index');
        Route::post('/users', [PlatformUserController::class, 'store'])
            ->middleware('platform.permission:platform.users.manage')
            ->name('users.store');
        Route::put('/users/{user}/role', [PlatformUserController::class, 'updateRole'])
            ->middleware('platform.permission:platform.users.manage')
            ->name('users.role');
        Route::post('/users/{user}/status', [PlatformUserController::class, 'updateStatus'])
            ->middleware('platform.permission:platform.users.manage')
            ->name('users.status');
        Route::post('/users/{user}/invite', [PlatformUserController::class, 'resendInvitation'])
            ->middleware('platform.permission:platform.users.manage')
            ->name('users.invite');

        // MS5: immutable audit trail and security posture.
        Route::get('/audit', [PlatformAuditController::class, 'index'])
            ->middleware('platform.permission:platform.audit.view')
            ->name('audit.index');
        Route::get('/audit/{auditLog}', [PlatformAuditController::class, 'show'])
            ->middleware('platform.permission:platform.audit.view')
            ->name('audit.show');

        // MS4: database-backed platform settings.
        Route::get('/settings', [PlatformSettingController::class, 'index'])
            ->middleware('platform.permission:platform.settings.manage')
            ->name('settings.index');
        Route::put('/settings', [PlatformSettingController::class, 'update'])
            ->middleware('platform.permission:platform.settings.manage')
            ->name('settings.update');
        Route::post('/settings/reset', [PlatformSettingController::class, 'reset'])
            ->middleware('platform.permission:platform.settings.manage')
            ->name('settings.reset');

        // MS8: system health, queue observability and backup operations.
        Route::get('/health', [PlatformHealthController::class, 'index'])
            ->middleware('platform.permission:platform.health.view')
            ->name('health.index');
        Route::post('/health/backup', [PlatformHealthController::class, 'backup'])
            ->middleware('platform.permission:platform.health.manage')
            ->name('health.backup');
        Route::post('/health/drill', [PlatformHealthController::class, 'drill'])
            ->middleware('platform.permission:platform.health.manage')
            ->name('health.drill');
    });
    // Standalone "create" pages were replaced by Bootstrap modals on each index page.
    Route::get('/{module}/create', fn () => abort(404))
        ->whereIn('module', [
            'projects', 'courses', 'batches', 'attendance', 'exams', 'schedules',
            'transactions', 'study-materials', 'resources', 'certificates', 'id-cards',
            'notifications', 'notices', 'evaluations', 'accounts', 'crm', 'fees',
        ]);

    // Projects
    Route::post('/projects/switch-context', [ProjectController::class, 'switchContext'])->name('projects.switch-context');
    Route::post('/projects/{project}/switch', [ProjectController::class, 'switch'])->name('projects.switch');
    Route::get('/projects/{project}/dashboard', [ProjectController::class, 'dashboard'])->name('projects.dashboard');
    Route::resource('projects', ProjectController::class)->except(['create', 'show']);

    // Project-Based Training Management (BRD module #20)
    Route::prefix('pbtm')->name('pbtm.')->group(function () {
        Route::get('/', [PbtmController::class, 'index'])->name('index');

        Route::get('/trainees', [PbtmController::class, 'trainees'])->name('trainees');
        Route::post('/trainees/{student}/status', [PbtmController::class, 'updateTraineeStatus'])->name('trainees.status');

        Route::get('/stipends', [PbtmController::class, 'stipends'])->name('stipends');
        Route::post('/stipends', [PbtmController::class, 'storeStipend'])->name('stipends.store');
        Route::post('/stipends/{stipend}/pay', [PbtmController::class, 'payStipend'])->name('stipends.pay');
        Route::delete('/stipends/{stipend}', [PbtmController::class, 'destroyStipend'])->name('stipends.destroy');

        Route::get('/assets', [PbtmController::class, 'assets'])->name('assets');
        Route::post('/assets', [PbtmController::class, 'storeAsset'])->name('assets.store');
        Route::post('/assets/{asset}/return', [PbtmController::class, 'returnAsset'])->name('assets.return');
        Route::delete('/assets/{asset}', [PbtmController::class, 'destroyAsset'])->name('assets.destroy');

        Route::get('/placements', [PbtmController::class, 'placements'])->name('placements');
        Route::post('/placements', [PbtmController::class, 'storePlacement'])->name('placements.store');
        Route::delete('/placements/{placement}', [PbtmController::class, 'destroyPlacement'])->name('placements.destroy');

        Route::get('/reports', [PbtmController::class, 'reports'])
            ->middleware('plan.feature:reports')->name('reports');
        Route::get('/reports.csv', [PbtmController::class, 'reportCsv'])
            ->middleware('plan.feature:reports')->name('reports.csv');
    });

    Route::post('/courses/tam-lookup', [CourseController::class, 'tamLookup'])->name('courses.tam-lookup');
    Route::resource('courses', CourseController::class)->except(['create', 'show']);
    Route::resource('batches', BatchController::class)->except(['create', 'show']);
    Route::post('/projects/{project}/courses/inline-store', [CourseController::class, 'inlineStore'])->name('courses.inline-store');
    Route::post('/projects/{project}/batches/inline-store', [BatchController::class, 'inlineStore'])->name('batches.inline-store');

    // Admissions, application review and the student register. Plans without
    // the admissions flag keep the rest of the portal but cannot open these
    // routes (feature flags are plan-driven).
    Route::middleware('plan.feature:admissions')->group(function () {
        Route::get('/applications', [AdmissionController::class, 'applications'])->name('admissions.applications');
        Route::get('/applications/{student}', [AdmissionController::class, 'show'])->name('admissions.show');
        Route::get('/applications/{student}/print', [AdmissionController::class, 'print'])->name('admissions.print');
        Route::post('/applications/{student}/approve', [AdmissionController::class, 'approve'])->name('admissions.approve');
        Route::post('/applications/{student}/reject', [AdmissionController::class, 'reject'])->name('admissions.reject');
        Route::post('/applications/{student}/change-batch', [AdmissionController::class, 'changeBatch'])->name('admissions.change-batch');
        Route::post('/applications/{student}/change-branch', [AdmissionController::class, 'changeBranch'])->name('admissions.change-branch');
        Route::post('/applications/{student}/remove-batch', [AdmissionController::class, 'removeFromBatch'])->name('admissions.remove-batch');
        Route::get('/students', [AdmissionController::class, 'students'])->name('admissions.students');
    });

    // Tenant settings are owner-only; finance/staff roles must not be able to
    // rename the institute or change its billing/identity details.
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/institute/edit', [InstituteController::class, 'edit'])->name('institute.edit');
        Route::patch('/institute/update', [InstituteController::class, 'update'])->name('institute.update');
    });

    // Branch Management (BRD module #21). switch/assign must be registered
    // before the resource so /branches/switch is not captured by show().
    Route::middleware('permission:branches.manage')->group(function () {
        // Switching between existing branches is part of the top-bar context
        // and stays available even when the multi-branch module is not on the
        // plan. Creating/editing branches is feature-gated below.
        Route::post('/branches/switch', [BranchController::class, 'switchBranch'])->name('branches.switch');
    });

    Route::middleware(['permission:branches.manage', 'plan.feature:branches'])->group(function () {
        Route::post('/branches/assign', [BranchController::class, 'assign'])->name('branches.assign');
        Route::resource('branches', BranchController::class)->except(['create', 'show']);
    });

    // HR & Employee Management (BRD module #22). Employee records, leave
    // approvals and payroll are owner-only; trainers/staff cannot reach them.
    Route::prefix('hr')->name('hr.')->middleware(['permission:hr.manage', 'plan.feature:payroll'])->group(function () {
        Route::get('/', [HRController::class, 'dashboard'])->name('dashboard');

        Route::get('/employees/create', [HRController::class, 'createEmployee'])->name('employees.create');
        Route::get('/employees', [HRController::class, 'employees'])->name('employees');
        Route::post('/employees', [HRController::class, 'storeEmployee'])->name('employees.store');
        Route::get('/employees/{user}/edit', [HRController::class, 'editEmployee'])->name('employees.edit');
        Route::put('/employees/{user}', [HRController::class, 'updateEmployee'])->name('employees.update');
        Route::put('/employees/{user}/status', [HRController::class, 'toggleStatus'])->name('employees.status');

        Route::get('/attendance', [HRController::class, 'attendance'])->name('attendance');
        Route::post('/attendance', [HRController::class, 'storeAttendance'])->name('attendance.store');

        Route::get('/leaves', [HRController::class, 'leaves'])->name('leaves');
        Route::post('/leaves', [HRController::class, 'storeLeave'])->name('leaves.store');
        Route::put('/leaves/{leave}/status', [HRController::class, 'updateLeaveStatus'])->name('leaves.status');

        Route::get('/payroll', [HRController::class, 'payroll'])->name('payroll');
        Route::post('/payroll/generate', [HRController::class, 'generatePayroll'])->name('payroll.generate');

        Route::get('/performance', [HRController::class, 'performance'])->name('performance');
    });

    // Attendance (BRD module #10)
    Route::middleware('plan.feature:attendance')->group(function () {
        Route::get('/attendance/monthly-report', [AttendanceController::class, 'monthlyReport'])
            ->middleware('plan.feature:reports')->name('attendance.monthly-report');
        Route::get('/attendance/monthly-report.csv', [AttendanceController::class, 'monthlyReportCsv'])
            ->middleware('plan.feature:reports')->name('attendance.monthly-report.csv');
        Route::get('/attendance/project-report', [AttendanceController::class, 'projectReport'])
            ->middleware('plan.feature:reports')->name('attendance.project-report');
        Route::get('/attendance/project-report.csv', [AttendanceController::class, 'projectReportCsv'])
            ->middleware('plan.feature:reports')->name('attendance.project-report.csv');
        Route::post('/attendance/{attendance_session}/mark', [AttendanceController::class, 'mark'])->name('attendance.mark');
        Route::post('/attendance/{attendance_session}/close', [AttendanceController::class, 'close'])->name('attendance.close');
        Route::post('/attendance/{attendance_session}/reopen', [AttendanceController::class, 'reopen'])->name('attendance.reopen');
        Route::post('/attendance/{attendance_session}/qr/regenerate', [AttendanceController::class, 'regenerateQr'])->name('attendance.qr.regenerate');
        Route::resource('attendance', AttendanceController::class)
            ->parameters(['attendance' => 'attendance_session'])
            ->except(['edit', 'update', 'create']);
    });

    // Exams and results (BRD module #15)
    Route::middleware('plan.feature:exams')->group(function () {
        Route::post('/exams/{exam}/publish', [ExamController::class, 'publish'])->name('exams.publish');
        Route::post('/exams/{exam}/revert', [ExamController::class, 'revert'])->name('exams.revert');
        Route::get('/exams/{exam}/marks', [ExamResultController::class, 'edit'])->name('exams.marks.edit');
        Route::post('/exams/{exam}/marks', [ExamResultController::class, 'update'])->name('exams.marks.update');
        Route::get('/exams/{exam}/results', [ExamResultController::class, 'results'])->name('exams.results');
        Route::get('/exams/{exam}/results.csv', [ExamResultController::class, 'resultsCsv'])
            ->middleware('plan.feature:reports')->name('exams.results.csv');
        Route::get('/exams/{exam}/report-card/{student}', [ExamResultController::class, 'reportCard'])
            ->middleware('plan.feature:reports')->name('exams.report-card');
        Route::resource('exams', ExamController::class)->except(['create']);
    });

    // Assessment Management (BRD module #13)
    Route::prefix('assessment')->name('assessment.')->middleware('plan.feature:exams')->group(function () {
        Route::get('/', [AssessmentController::class, 'dashboard'])->name('dashboard');

        Route::get('/exam-settings/{exam}', [AssessmentController::class, 'examSettings'])->name('exam-settings');
        Route::put('/exam-settings/{exam}', [AssessmentController::class, 'updateExamSettings'])->name('exam-settings.update');
        Route::post('/exam-settings/{exam}/questions', [AssessmentController::class, 'attachBankQuestions'])->name('questions.attach');
        Route::delete('/exam-settings/{exam}/questions/{question}', [AssessmentController::class, 'detachQuestion'])->name('questions.detach');
        Route::post('/exams/{exam}/archive', [AssessmentController::class, 'archive'])->name('exams.archive');
        Route::post('/exams/{exam}/results/publish', [AssessmentController::class, 'publishResults'])->name('results.publish');

        Route::middleware('plan.feature:question_bank')->group(function () {
            Route::get('/question-bank/export', [AssessmentController::class, 'exportBankQuestions'])->name('question-bank.export');
            Route::get('/question-bank/template', [AssessmentController::class, 'bankTemplate'])->name('question-bank.template');
            Route::post('/question-bank/import', [AssessmentController::class, 'importBankQuestions'])->name('question-bank.import');
            Route::get('/question-bank', [AssessmentController::class, 'questionBank'])->name('question-bank.index');
            Route::post('/question-bank', [AssessmentController::class, 'storeBankQuestion'])->name('question-bank.store');
            Route::post('/question-bank/{question}/duplicate', [AssessmentController::class, 'duplicateBankQuestion'])->name('question-bank.duplicate');
            Route::put('/question-bank/{question}', [AssessmentController::class, 'updateBankQuestion'])->name('question-bank.update');
            Route::delete('/question-bank/{question}', [AssessmentController::class, 'destroyBankQuestion'])->name('question-bank.destroy');
        });

        Route::get('/evaluations', [AssessmentController::class, 'evaluations'])->name('evaluations.index');
        Route::get('/evaluations/{attempt}', [AssessmentController::class, 'evaluationShow'])->name('evaluations.show');
        Route::post('/evaluations/{attempt}/answers/{answer}', [AssessmentController::class, 'saveManualGrade'])->name('evaluations.manual');
        Route::post('/evaluations/{attempt}/criteria/{criterion}', [AssessmentController::class, 'saveCriterionGrade'])->name('evaluations.criterion');

        Route::get('/results', [AssessmentController::class, 'results'])
            ->middleware('plan.feature:reports')->name('results');
        Route::get('/results/{exam}/csv', [AssessmentController::class, 'resultsCsv'])
            ->middleware('plan.feature:reports')->name('results.csv');
        Route::get('/results/attempts/{attempt}', [AssessmentController::class, 'resultAttempt'])->name('results.attempt');

        Route::get('/answers/{answer}/file', [AssessmentController::class, 'answerFile'])->name('answer.file');
        Route::get('/answers/{answer}/download', [AssessmentController::class, 'answerDownload'])->name('answer.download');
    });

    // Class routine (BRD module #11)
    Route::get('/schedules/print', [ScheduleController::class, 'print'])->name('schedules.print');
    Route::resource('schedules', ScheduleController::class)->except(['show', 'create']);

    // Transactions belong to the Finance module and follow its plan flag.
    Route::middleware('plan.feature:finance')->group(function () {
        Route::get('/transactions/export', [TransactionController::class, 'export'])->name('export.transactions');
        Route::get('/transactions/receipt/{transaction}', [TransactionController::class, 'receipt'])->name('transactions.receipt');
        Route::resource('transactions', TransactionController::class)->except(['create']);
    });

    // Enrollment & Fee Management (BRD module #8)
    Route::prefix('fees')->name('fees.')->middleware('plan.feature:fees')->group(function () {
        Route::get('/', [FeeController::class, 'dashboard'])->name('dashboard');

        Route::get('/plans', [FeeController::class, 'feePlans'])->name('plans');
        Route::post('/plans', [FeeController::class, 'storeFeePlan'])->name('plans.store');
        Route::put('/plans/{feePlan}', [FeeController::class, 'updateFeePlan'])->name('plans.update');
        Route::delete('/plans/{feePlan}', [FeeController::class, 'destroyFeePlan'])->name('plans.destroy');

        Route::get('/students', [FeeController::class, 'studentPlans'])->name('students');
        Route::post('/students', [FeeController::class, 'storeStudentPlan'])->name('students.store');
        Route::get('/students/{student_fee_plan}', [FeeController::class, 'showStudentPlan'])->name('students.show');

        Route::get('/installments', [FeeController::class, 'installments'])->name('installments');
        Route::post('/installments/{fee_installment}/payments', [FeeController::class, 'storePayment'])->name('payments.store');

        Route::get('/adjustments', [FeeController::class, 'adjustments'])->name('adjustments');
        Route::post('/adjustments', [FeeController::class, 'storeAdjustment'])->name('adjustments.store');
        Route::delete('/adjustments/{fee_adjustment}', [FeeController::class, 'destroyAdjustment'])->name('adjustments.destroy');

        Route::get('/reminders', [FeeController::class, 'reminders'])->name('reminders');
        Route::post('/reminders/send', [FeeController::class, 'sendReminders'])->name('reminders.send');
    });

        // Accounts & Expense Management (daily expenses, salary sheets, P&L)
    Route::prefix('accounts')->name('accounts.')->middleware(['permission:accounts.manage', 'plan.feature:finance'])->group(function () {
        Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
        Route::get('/income', [AccountController::class, 'income'])->name('income');
        Route::post('/income', [AccountController::class, 'storeIncome'])->name('income.store');
        Route::put('/income/{transaction}', [AccountController::class, 'updateIncome'])->name('income.update');
        Route::delete('/income/{transaction}', [AccountController::class, 'destroyIncome'])->name('income.destroy');
        Route::get('/income/export', [AccountController::class, 'exportIncome'])->name('income.export');
        Route::get('/expenses', [AccountController::class, 'expenses'])->name('expenses');
        Route::post('/expenses', [AccountController::class, 'storeExpense'])->name('expenses.store');
        Route::put('/expenses/{transaction}', [AccountController::class, 'updateExpense'])->name('expenses.update');
        Route::delete('/expenses/{transaction}', [AccountController::class, 'destroyExpense'])->name('expenses.destroy');
        Route::get('/expenses/export', [AccountController::class, 'exportExpenses'])->name('expenses.export');
        Route::get('/categories', [AccountController::class, 'categories'])->name('categories');
        Route::post('/categories', [AccountController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [AccountController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [AccountController::class, 'destroyCategory'])->name('categories.destroy');
        Route::get('/accounts', [AccountController::class, 'financeAccounts'])->name('accounts');
        Route::post('/accounts', [AccountController::class, 'storeFinanceAccount'])->name('accounts.store');
        Route::put('/accounts/{financeAccount}', [AccountController::class, 'updateFinanceAccount'])->name('accounts.update');
        Route::post('/accounts/transfer', [AccountController::class, 'transferFunds'])->name('accounts.transfer');
        Route::get('/invoices', [AccountController::class, 'invoices'])->name('invoices');
        Route::post('/invoices', [AccountController::class, 'storeInvoice'])->name('invoices.store');
        Route::get('/invoices/{invoice}', [AccountController::class, 'showInvoice'])->name('invoices.show');
        Route::post('/invoices/{invoice}/payments', [AccountController::class, 'storeInvoicePayment'])->name('invoices.payments.store');
        Route::post('/invoices/{invoice}/void', [AccountController::class, 'voidInvoice'])->name('invoices.void');
        Route::get('/salaries', [AccountController::class, 'salaries'])->name('salaries');
        Route::post('/salaries/generate', [AccountController::class, 'generateSalaries'])->name('salaries.generate');
        Route::post('/salaries/pay-all', [AccountController::class, 'payAllSalaries'])->name('salaries.pay-all');
        Route::put('/salaries/{salarySheet}', [AccountController::class, 'updateSalary'])->name('salaries.update');
        Route::post('/salaries/{salarySheet}/pay', [AccountController::class, 'paySalary'])->name('salaries.pay');
        Route::post('/salaries/{salarySheet}/unpay', [AccountController::class, 'unpaySalary'])->name('salaries.unpay');
        Route::delete('/salaries/{salarySheet}', [AccountController::class, 'destroySalary'])->name('salaries.destroy');
        Route::get('/salaries/{salarySheet}/slip', [AccountController::class, 'salarySlip'])->name('salaries.slip');
        Route::get('/tax', [AccountController::class, 'taxSettings'])->name('tax');
        Route::post('/tax', [AccountController::class, 'storeTaxRate'])->name('tax.store');
        Route::put('/tax/{taxRate}', [AccountController::class, 'updateTaxRate'])->name('tax.update');
        Route::get('/assets-liabilities', [AccountController::class, 'assetsLiabilities'])->name('assets-liabilities');
        Route::post('/assets', [AccountController::class, 'storeAsset'])->name('assets.store');
        Route::post('/liabilities', [AccountController::class, 'storeLiability'])->name('liabilities.store');
        Route::get('/coa', [AccountController::class, 'chartOfAccounts'])->name('coa');
        Route::post('/coa', [AccountController::class, 'storeCoaAccount'])->name('coa.store');
        Route::put('/coa/{chartOfAccount}', [AccountController::class, 'updateCoaAccount'])->name('coa.update');
        Route::get('/journals', [AccountController::class, 'journals'])->name('journals');
        Route::get('/audit', [AccountController::class, 'auditLogs'])->name('audit');
        Route::get('/reports', [AccountController::class, 'reports'])->name('reports');
        Route::get('/reports/export', [AccountController::class, 'exportReport'])->name('reports.export');
        Route::get('/profit-loss', [AccountController::class, 'profitLoss'])->name('profit-loss');
        Route::get('/profit-loss.csv', [AccountController::class, 'profitLossCsv'])->name('profit-loss.csv');
    });
    // Marketing & Lead Management (Mini CRM)
    Route::prefix('crm')->name('crm.')->middleware(['permission:crm.manage', 'plan.feature:crm'])->group(function () {
        Route::get('/', [CrmController::class, 'dashboard'])->name('dashboard');

        Route::get('/leads', [CrmController::class, 'leads'])->name('leads');
        Route::post('/leads', [CrmController::class, 'storeLead'])->name('leads.store');
        Route::get('/leads/export', [CrmController::class, 'exportCsv'])->name('leads.export');
        Route::get('/leads/{lead}', [CrmController::class, 'showLead'])->name('leads.show');
        Route::put('/leads/{lead}', [CrmController::class, 'updateLead'])->name('leads.update');
        Route::patch('/leads/{lead}/status', [CrmController::class, 'updateStatus'])->name('leads.status');
        Route::delete('/leads/{lead}', [CrmController::class, 'destroyLead'])->name('leads.destroy');
        Route::post('/leads/{lead}/convert', [CrmController::class, 'convert'])->name('leads.convert');
        Route::post('/leads/{lead}/messages', [CrmController::class, 'sendMessage'])->name('messages.store');

        Route::post('/leads/{lead}/follow-ups', [CrmController::class, 'storeFollowUp'])->name('follow-ups.store');
        Route::post('/follow-ups/{followUp}/complete', [CrmController::class, 'completeFollowUp'])->name('follow-ups.complete');
        Route::post('/follow-ups/{followUp}/reschedule', [CrmController::class, 'rescheduleFollowUp'])->name('follow-ups.reschedule');
        Route::delete('/follow-ups/{followUp}', [CrmController::class, 'destroyFollowUp'])->name('follow-ups.destroy');

        Route::get('/reminders', [CrmController::class, 'reminders'])->name('reminders');
    });

    // Study Materials
    Route::get('/study-materials/{studyMaterial}/download', [StudyMaterialController::class, 'download'])->name('study-materials.download');
    Route::resource('study-materials', StudyMaterialController::class)->except(['create', 'show']);

    // Resources
    Route::resource('resources', ResourceController::class)->except(['create', 'show']);

    // Certificate bulk upload. These must be registered before the resource
    // routes so /certificates/bulk-template is not captured by show().
    Route::get('/certificates/bulk-template', [CertificateController::class, 'bulkTemplate'])->name('certificates.bulk-template');
    Route::post('/certificates/bulk', [CertificateController::class, 'bulkStore'])->name('certificates.bulk');
    Route::resource('certificates', CertificateController::class)->except(['create']);

    // Student & Employee ID Card Generator (BRD module #19)
    Route::get('/id-cards', [IdCardController::class, 'index'])->name('id-cards.index');
    Route::get('/id-cards/editor', [IdCardController::class, 'editor'])->name('id-cards.editor');
    Route::put('/id-cards/editor', [IdCardController::class, 'updateDesign'])->name('id-cards.editor.update');
    Route::get('/id-cards/print', [IdCardController::class, 'printCards'])->name('id-cards.print');
    Route::post('/id-cards/{type}/{person}/photo', [IdCardController::class, 'uploadPhoto'])
        ->whereIn('type', ['student', 'employee'])
        ->name('id-cards.photo');

    // Notifications
    Route::post('/notifications/send-single', [NotificationController::class, 'sendSingle'])
        ->middleware('plan.feature:sms')->name('notifications.send-single');
    Route::post('/notifications/send-bulk', [NotificationController::class, 'sendBulk'])
        ->middleware('plan.feature:sms')->name('notifications.send-bulk');
    Route::resource('notifications', NotificationController::class)->only(['index']);
    Route::resource('notices', NoticeController::class)->except(['create']);

    // Internal Evaluations
    Route::get('/evaluations/report', [InternalEvaluationController::class, 'report'])->name('evaluations.report');
    Route::resource('evaluations', InternalEvaluationController::class)->except(['create', 'show']);
});

require __DIR__.'/auth.php';
