<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\Api\SchoolAdmin\AcademicController as ApiAcademicController;
use App\Http\Controllers\Api\SchoolAdmin\AccountingController as ApiAccountingController;
use App\Http\Controllers\Api\SchoolAdmin\AdmissionController as ApiAdmissionController;
use App\Http\Controllers\Api\SchoolAdmin\AdmissionEnquiryController as ApiAdmissionEnquiryController;
use App\Http\Controllers\Api\SchoolAdmin\AttendanceController as ApiAttendanceController;
use App\Http\Controllers\Api\SchoolAdmin\FeeManagementController as ApiFeeManagementController;
use App\Http\Controllers\Api\SchoolAdmin\FinanceController as ApiFinanceController;
use App\Http\Controllers\Api\SchoolAdmin\PaymentController as ApiPaymentController;
use App\Http\Controllers\Api\SchoolAdmin\ReportController as ApiReportController;
use App\Http\Controllers\Api\SchoolAdmin\SettingsController as ApiSettingsController;
use App\Http\Controllers\Api\SchoolAdmin\StudentController as ApiStudentController;
use App\Http\Controllers\Api\V1\AcademicManagementController;
use App\Http\Controllers\Api\V1\AdmissionManagementController;
use App\Http\Controllers\Api\V1\AssignmentManagementController;
use App\Http\Controllers\Api\V1\AttendanceManagementController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ExaminationManagementController;
use App\Http\Controllers\Api\V1\LmsManagementController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\Platform\SchoolManagementController as ApiSchoolManagementController;
use App\Http\Controllers\Api\V1\Platform\SubscriptionPlanController;
use App\Http\Controllers\Api\V1\Platform\TenantController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\StudentManagementController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\TenantSettingsController;
use App\Http\Controllers\Api\V1\TimetableManagementController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\PublicSchoolController;
use App\Http\Controllers\SchoolAdminController;
use App\Http\Controllers\SchoolManagementController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\UiKitController;
use App\Http\Controllers\VendorAuthController;
use App\Http\Controllers\VendorController;
use App\Http\Middleware\EnsureSchoolAccess;
use App\Services\SchoolAdmin\ReportService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

$registerTimetableRoutes = static function (): void {
    Route::get('/periods', [TimetableManagementController::class, 'periods'])->middleware('permission:timetable.view');
    Route::post('/periods', [TimetableManagementController::class, 'storePeriod'])->middleware('permission:timetable.create');
    Route::get('/classrooms', [TimetableManagementController::class, 'classrooms'])->middleware('permission:timetable.view');
    Route::post('/classrooms', [TimetableManagementController::class, 'storeClassroom'])->middleware('permission:timetable.create');
    Route::get('/teacher-availability', [TimetableManagementController::class, 'availability'])->middleware('permission:timetable.view');
    Route::post('/teacher-availability', [TimetableManagementController::class, 'storeAvailability'])->middleware('permission:timetable.update');
    Route::get('/timetable-templates', [TimetableManagementController::class, 'templates'])->middleware('permission:timetable.view');
    Route::post('/timetable-templates', [TimetableManagementController::class, 'storeTemplate'])->middleware('permission:timetable.create');
    Route::get('/timetables', [TimetableManagementController::class, 'timetables'])->middleware('permission:timetable.view');
    Route::post('/timetables', [TimetableManagementController::class, 'storeTimetable'])->middleware('permission:timetable.create');
    Route::post('/timetables/generate', [TimetableManagementController::class, 'generate'])->middleware('permission:timetable.create');
    Route::get('/timetables/classes/{id}', [TimetableManagementController::class, 'classTimetable'])->whereNumber('id')->middleware('permission:timetable.view');
    Route::get('/timetables/teachers/{id}', [TimetableManagementController::class, 'teacherTimetable'])->whereNumber('id')->middleware('permission:timetable.view');
    Route::put('/timetables/{id}', [TimetableManagementController::class, 'updateEntries'])->whereNumber('id')->middleware('permission:timetable.update');
    Route::post('/timetables/{id}/validate', [TimetableManagementController::class, 'validateTimetable'])->whereNumber('id')->middleware('permission:timetable.view');
    Route::get('/timetables/{id}/versions', [TimetableManagementController::class, 'versions'])->whereNumber('id')->middleware('permission:timetable.view');
    Route::post('/timetables/{id}/publish', [TimetableManagementController::class, 'publish'])->whereNumber('id')->middleware('permission:timetable.publish');
    Route::post('/teacher-substitutions', [TimetableManagementController::class, 'substitutions'])->middleware('permission:timetable.update');
};

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerTimetableRoutes);
Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerTimetableRoutes);

$registerExaminationRoutes = static function (): void {
    Route::get('/exams', [ExaminationManagementController::class, 'index'])->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/exams', [ExaminationManagementController::class, 'store'])->middleware(['permission:examinations.create', 'subscription.feature:examinations']);
    Route::get('/exam-types', [ExaminationManagementController::class, 'examTypes'])->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/exam-types', [ExaminationManagementController::class, 'storeExamType'])->middleware(['permission:examinations.create', 'subscription.feature:examinations']);
    Route::get('/exams/{id}/schedules', [ExaminationManagementController::class, 'schedules'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/schedules', [ExaminationManagementController::class, 'storeSchedule'])->whereNumber('id')->middleware(['permission:examinations.update', 'subscription.feature:examinations']);
    Route::get('/grading-systems', [ExaminationManagementController::class, 'gradingSystems'])->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/grading-systems', [ExaminationManagementController::class, 'storeGradingSystem'])->middleware(['permission:examinations.create', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/marks/bulk', [ExaminationManagementController::class, 'bulkMarks'])->whereNumber('id')->middleware(['permission:examinations.update', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/marks/verify', [ExaminationManagementController::class, 'verifyMarks'])->whereNumber('id')->middleware(['permission:examinations.verify', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/results/calculate', [ExaminationManagementController::class, 'calculateResults'])->whereNumber('id')->middleware(['permission:examinations.update', 'subscription.feature:examinations']);
    Route::get('/exams/{id}/results/preview', [ExaminationManagementController::class, 'previewResults'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/results/approve', [ExaminationManagementController::class, 'approveResults'])->whereNumber('id')->middleware(['permission:examinations.approve', 'subscription.feature:examinations']);
    Route::post('/exams/{id}/results/publish', [ExaminationManagementController::class, 'publishResults'])->whereNumber('id')->middleware(['permission:examinations.publish', 'subscription.feature:examinations']);
    Route::get('/exams/{id}/performance', [ExaminationManagementController::class, 'performance'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::get('/students/{id}/results', [ExaminationManagementController::class, 'studentResults'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::get('/students/{id}/report-cards', [ExaminationManagementController::class, 'studentReportCards'])->whereNumber('id')->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::get('/students/{id}/report-cards/{reportCard}/pdf', [ExaminationManagementController::class, 'studentReportCardPdf'])->whereNumber(['id', 'reportCard'])->middleware(['permission:examinations.view', 'subscription.feature:examinations']);
    Route::post('/revaluation-requests', [ExaminationManagementController::class, 'createRevaluationRequest'])->middleware(['permission:examinations.revaluation', 'subscription.feature:examinations']);
    Route::post('/revaluation-requests/{id}/review', [ExaminationManagementController::class, 'reviewRevaluationRequest'])->whereNumber('id')->middleware(['permission:examinations.approve', 'subscription.feature:examinations']);
};

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerExaminationRoutes);
Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerExaminationRoutes);

$registerAssignmentRoutes = static function (): void {
    Route::get('/assignments', [AssignmentManagementController::class, 'index'])->middleware(['permission:assignments.view', 'subscription.feature:assignments']);
    Route::post('/assignments', [AssignmentManagementController::class, 'store'])->middleware(['permission:assignments.create', 'subscription.feature:assignments']);
    Route::get('/assignments/{id}', [AssignmentManagementController::class, 'show'])->whereNumber('id')->middleware(['permission:assignments.view', 'subscription.feature:assignments']);
    Route::post('/assignments/{id}/publish', [AssignmentManagementController::class, 'publish'])->whereNumber('id')->middleware(['permission:assignments.publish', 'subscription.feature:assignments']);
    Route::post('/assignments/{id}/submit', [AssignmentManagementController::class, 'submit'])->whereNumber('id')->middleware(['permission:assignments.submit', 'subscription.feature:assignments']);
    Route::post('/assignments/{id}/evaluate', [AssignmentManagementController::class, 'evaluate'])->whereNumber('id')->middleware(['permission:assignments.evaluate', 'subscription.feature:assignments']);
    Route::post('/assignments/{id}/attachments', [AssignmentManagementController::class, 'storeAttachments'])->whereNumber('id')->middleware(['permission:assignments.update', 'subscription.feature:assignments']);
};

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerAssignmentRoutes);
Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerAssignmentRoutes);

$registerLmsRoutes = static function (): void {
    Route::get('/courses', [LmsManagementController::class, 'courses'])->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/courses', [LmsManagementController::class, 'storeCourse'])->middleware(['permission:lms.create', 'subscription.feature:lms']);
    Route::get('/courses/{id}', [LmsManagementController::class, 'showCourse'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/courses/{id}/publish', [LmsManagementController::class, 'publishCourse'])->whereNumber('id')->middleware(['permission:lms.publish', 'subscription.feature:lms']);
    Route::post('/courses/{id}/enroll', [LmsManagementController::class, 'enroll'])->whereNumber('id')->middleware(['permission:lms.enroll', 'subscription.feature:lms']);
    Route::get('/courses/{id}/lessons', [LmsManagementController::class, 'lessons'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/courses/{id}/lessons', [LmsManagementController::class, 'storeLesson'])->whereNumber('id')->middleware(['permission:lms.create', 'subscription.feature:lms']);
    Route::get('/courses/{id}/progress', [LmsManagementController::class, 'courseProgress'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/lessons/{id}/progress', [LmsManagementController::class, 'progress'])->whereNumber('id')->middleware(['permission:lms.progress', 'subscription.feature:lms']);
    Route::get('/quizzes', [LmsManagementController::class, 'quizzes'])->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/quizzes', [LmsManagementController::class, 'storeQuiz'])->middleware(['permission:lms.create', 'subscription.feature:lms']);
    Route::get('/quizzes/{id}', [LmsManagementController::class, 'showQuiz'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/quizzes/{id}/publish', [LmsManagementController::class, 'publishQuiz'])->whereNumber('id')->middleware(['permission:lms.publish', 'subscription.feature:lms']);
    Route::get('/quizzes/{id}/attempts', [LmsManagementController::class, 'attempts'])->whereNumber('id')->middleware(['permission:lms.view', 'subscription.feature:lms']);
    Route::post('/quizzes/{id}/attempts', [LmsManagementController::class, 'startAttempt'])->whereNumber('id')->middleware(['permission:lms.submit', 'subscription.feature:lms']);
    Route::post('/quiz-attempts/{id}/submit', [LmsManagementController::class, 'submitAttempt'])->whereNumber('id')->middleware(['permission:lms.submit', 'subscription.feature:lms']);
    Route::post('/quiz-attempts/{id}/evaluate', [LmsManagementController::class, 'evaluateAttempt'])->whereNumber('id')->middleware(['permission:lms.evaluate', 'subscription.feature:lms']);
};

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerLmsRoutes);
Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group($registerLmsRoutes);

Route::post('/api/v1/payments/webhooks/{provider}', [ApiPaymentController::class, 'webhook'])
    ->where('provider', '[A-Za-z0-9_-]+')
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->name('api.payments.webhook');

Route::prefix('api/v1')->group(function (): void {
    Route::get('/subscription-plans', [SubscriptionController::class, 'plans']);
    Route::post('/platform/schools', [ApiSchoolManagementController::class, 'register'])->middleware('throttle:5,1');
    Route::prefix('auth')->group(function (): void {
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
        Route::get('/verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware('signed');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
        Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:5,1');
        Route::post('/mfa/verify', [AuthController::class, 'verifyMfa'])->middleware('throttle:5,1');
        Route::middleware(['auth.token', 'auth'])->group(function (): void {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/logout-all', [AuthController::class, 'logoutAll']);
            Route::get('/me', [AuthController::class, 'me']);
            Route::get('/sessions', [AuthController::class, 'sessions']);
            Route::delete('/sessions/{id}', [AuthController::class, 'deleteSession']);
            Route::post('/change-password', [AuthController::class, 'changePassword']);
            Route::post('/mfa/enable', [AuthController::class, 'enableMfa']);
            Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1');
            Route::post('/invitations', [AuthController::class, 'invite']);
            Route::post('/switch-tenant', [AuthController::class, 'switchTenant']);
        });
    });
    Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
        Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.view');
        Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.manage');
        Route::patch('/roles/{id}', [RoleController::class, 'update'])->whereNumber('id')->middleware('permission:roles.manage');
        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->whereNumber('id')->middleware('permission:roles.manage');
        Route::put('/roles/{id}/permissions', [RoleController::class, 'permissions'])->whereNumber('id')->middleware('permission:roles.manage');
        Route::put('/roles/{id}/scopes', [RoleController::class, 'scopes'])->whereNumber('id')->middleware('permission:roles.manage');
        Route::put('/users/{id}/roles', [RoleController::class, 'assignUserRoles'])->whereNumber('id')->middleware('permission:users.assign_roles');
        Route::get('/users/{id}/permissions', [RoleController::class, 'userPermissions'])->whereNumber('id')->middleware('permission:roles.view');
        Route::get('/permissions', [PermissionController::class, 'index'])->middleware('permission:roles.view');
    });
    Route::prefix('platform/tenants')->middleware(['auth', 'role:super_admin'])->group(function (): void {
        Route::get('/', [TenantController::class, 'index']);
        Route::post('/', [TenantController::class, 'store']);
        Route::get('/{tenant}', [TenantController::class, 'show']);
        Route::patch('/{tenant}', [TenantController::class, 'update']);
        Route::post('/{tenant}/activate', [TenantController::class, 'activate']);
        Route::post('/{tenant}/suspend', [TenantController::class, 'suspend']);
        Route::post('/{tenant}/terminate', [TenantController::class, 'terminate']);
        Route::get('/{tenant}/export', [TenantController::class, 'export']);
    });
    Route::middleware(['auth.token', 'auth', 'role:super_admin'])->group(function (): void {
        Route::get('/platform/dashboard', [ApiSchoolManagementController::class, 'dashboard']);
        Route::get('/platform/schools', [ApiSchoolManagementController::class, 'platformSchools']);
        Route::post('/platform/schools/{id}/approve', [ApiSchoolManagementController::class, 'approve'])->whereNumber('id');
        Route::post('/platform/schools/{id}/reject', [ApiSchoolManagementController::class, 'reject'])->whereNumber('id');
        Route::post('/platform/schools/{id}/documents/{document}/review', [ApiSchoolManagementController::class, 'reviewDocument'])->whereNumber(['id', 'document']);
        Route::post('/platform/subscription-plans', [SubscriptionPlanController::class, 'store']);
        Route::post('/platform/subscription-coupons', [SubscriptionPlanController::class, 'createCoupon']);
        Route::post('/platform/subscription-invoices/{invoice}/payments', [SubscriptionPlanController::class, 'createPayment'])->whereNumber('invoice');
        Route::post('/platform/subscription-payments/{payment}/reconcile', [SubscriptionPlanController::class, 'reconcilePayment'])->whereNumber('payment');
    });
    Route::middleware(['auth.token', 'auth'])->group(function (): void {
        Route::get('/schools/{id}', [ApiSchoolManagementController::class, 'show'])->whereNumber('id');
        Route::patch('/schools/{id}', [ApiSchoolManagementController::class, 'update'])->whereNumber('id');
        Route::patch('/schools/{id}/branding', [ApiSchoolManagementController::class, 'branding'])->whereNumber('id');
    });
    Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
        Route::get('/subscription/current', [SubscriptionController::class, 'current']);
        Route::post('/subscriptions', [SubscriptionController::class, 'store']);
        Route::post('/subscriptions/{id}/upgrade', [SubscriptionController::class, 'upgrade'])->whereNumber('id');
        Route::post('/subscriptions/{id}/renew', [SubscriptionController::class, 'renew'])->whereNumber('id');
        Route::post('/subscriptions/{id}/cancel', [SubscriptionController::class, 'cancel'])->whereNumber('id');
        Route::get('/subscription/usage', [SubscriptionController::class, 'usage']);
        Route::get('/subscription/invoices', [SubscriptionController::class, 'invoices']);
        Route::get('/branches', [ApiSchoolManagementController::class, 'branches'])->middleware('permission:branches.view');
        Route::post('/branches', [ApiSchoolManagementController::class, 'storeBranch'])->middleware(['permission:branches.create', 'subscription.limit:limit.branches']);
        Route::patch('/branches/{id}', [ApiSchoolManagementController::class, 'updateBranch'])->whereNumber('id')->middleware('permission:branches.update');
    });
    Route::middleware(['auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
        Route::get('/tenant/settings', [TenantSettingsController::class, 'index']);
        Route::patch('/tenant/settings', [TenantSettingsController::class, 'update']);
    });
});

Route::get('/subscription-plans', [SubscriptionController::class, 'plans']);
Route::middleware(['auth.token', 'auth', 'role:super_admin'])->group(function (): void {
    Route::post('/platform/subscription-plans', [SubscriptionPlanController::class, 'store']);
    Route::post('/platform/subscription-coupons', [SubscriptionPlanController::class, 'createCoupon']);
    Route::post('/platform/subscription-invoices/{invoice}/payments', [SubscriptionPlanController::class, 'createPayment'])->whereNumber('invoice');
    Route::post('/platform/subscription-payments/{payment}/reconcile', [SubscriptionPlanController::class, 'reconcilePayment'])->whereNumber('payment');
});
Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/subscription/current', [SubscriptionController::class, 'current']);
    Route::post('/subscriptions', [SubscriptionController::class, 'store']);
    Route::post('/subscriptions/{id}/upgrade', [SubscriptionController::class, 'upgrade'])->whereNumber('id');
    Route::post('/subscriptions/{id}/renew', [SubscriptionController::class, 'renew'])->whereNumber('id');
    Route::post('/subscriptions/{id}/cancel', [SubscriptionController::class, 'cancel'])->whereNumber('id');
    Route::get('/subscription/usage', [SubscriptionController::class, 'usage']);
    Route::get('/subscription/invoices', [SubscriptionController::class, 'invoices']);
});

Route::post('/platform/schools', [ApiSchoolManagementController::class, 'register'])->middleware('throttle:5,1');

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/academic-years', [AcademicManagementController::class, 'years'])->middleware('permission:academics.view');
    Route::post('/academic-years', [AcademicManagementController::class, 'storeYear'])->middleware('permission:academics.create');
    Route::post('/academic-years/{id}/activate', [AcademicManagementController::class, 'activateYear'])->whereNumber('id')->middleware('permission:academics.update');
    Route::post('/academic-years/{id}/close', [AcademicManagementController::class, 'closeYear'])->whereNumber('id')->middleware('permission:academics.update');
    Route::get('/academic-terms', [AcademicManagementController::class, 'terms'])->middleware('permission:academics.view');
    Route::post('/academic-terms', [AcademicManagementController::class, 'storeTerm'])->middleware('permission:academics.create');
    Route::get('/classes', [AcademicManagementController::class, 'classes'])->middleware('permission:academics.view');
    Route::post('/classes', [AcademicManagementController::class, 'storeClass'])->middleware('permission:academics.create');
    Route::get('/classes/{id}/sections', [AcademicManagementController::class, 'sections'])->whereNumber('id')->middleware('permission:academics.view');
    Route::post('/classes/{id}/sections', [AcademicManagementController::class, 'storeSection'])->whereNumber('id')->middleware('permission:academics.create');
    Route::get('/subjects', [AcademicManagementController::class, 'subjects'])->middleware('permission:academics.view');
    Route::post('/subjects', [AcademicManagementController::class, 'storeSubject'])->middleware('permission:academics.create');
    Route::put('/classes/{id}/subjects', [AcademicManagementController::class, 'mapSubjects'])->whereNumber('id')->middleware('permission:academics.update');
    Route::get('/teacher-allocations', [AcademicManagementController::class, 'allocations'])->middleware('permission:academics.view');
    Route::post('/teacher-allocations', [AcademicManagementController::class, 'allocateTeacher'])->middleware('permission:academics.create');
    Route::get('/curriculums', [AcademicManagementController::class, 'curriculums'])->middleware('permission:academics.view');
    Route::post('/curriculums', [AcademicManagementController::class, 'storeCurriculum'])->middleware('permission:academics.create');
    Route::get('/holidays', [AcademicManagementController::class, 'holidays'])->middleware('permission:academics.view');
    Route::post('/holidays', [AcademicManagementController::class, 'storeHoliday'])->middleware('permission:academics.create');
    Route::get('/academic-calendar', [AcademicManagementController::class, 'calendar'])->middleware('permission:academics.view');
});

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/students', [StudentManagementController::class, 'index'])->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students', [StudentManagementController::class, 'store'])->middleware(['permission:students.create', 'subscription.feature:students', 'subscription.limit:limit.students']);
    Route::get('/students/export', [StudentManagementController::class, 'export'])->middleware(['permission:students.export', 'subscription.feature:students']);
    Route::post('/students/import', [StudentManagementController::class, 'import'])->middleware(['permission:students.create', 'subscription.feature:students', 'subscription.limit:limit.students']);
    Route::post('/students/promotions/preview', [StudentManagementController::class, 'previewPromotion'])->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::post('/students/promotions/execute', [StudentManagementController::class, 'executePromotion'])->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}', [StudentManagementController::class, 'show'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::patch('/students/{id}', [StudentManagementController::class, 'update'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}/guardians', [StudentManagementController::class, 'guardians'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students/{id}/guardians', [StudentManagementController::class, 'attachGuardian'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}/enrollments', [StudentManagementController::class, 'enrollments'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students/{id}/enrollments', [StudentManagementController::class, 'createEnrollment'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}/documents', [StudentManagementController::class, 'documents'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students/{id}/documents', [StudentManagementController::class, 'uploadDocuments'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}/documents/{document}', [StudentManagementController::class, 'downloadDocument'])->whereNumber(['id', 'document'])->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::get('/students/{id}/id-card', [StudentManagementController::class, 'idCard'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students/{id}/transfer', [StudentManagementController::class, 'transfer'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::post('/students/{id}/transfers/{transfer}/approve', [StudentManagementController::class, 'approveTransfer'])->whereNumber(['id', 'transfer'])->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::post('/students/{id}/withdraw', [StudentManagementController::class, 'withdraw'])->whereNumber('id')->middleware(['permission:students.archive', 'subscription.feature:students']);
    Route::get('/students/{id}/medical-records', [StudentManagementController::class, 'medical'])->whereNumber('id')->middleware(['permission:students.medical.view', 'subscription.feature:students']);
    Route::post('/students/{id}/medical-records', [StudentManagementController::class, 'updateMedical'])->whereNumber('id')->middleware(['permission:students.medical.manage', 'subscription.feature:students']);

    Route::get('/admissions/enquiries', [AdmissionManagementController::class, 'enquiries'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/enquiries', [AdmissionManagementController::class, 'storeEnquiry'])->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::get('/admissions/applications', [AdmissionManagementController::class, 'applications'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/applications', [AdmissionManagementController::class, 'storeApplication'])->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::get('/admissions/applications/{id}', [AdmissionManagementController::class, 'showApplication'])->whereNumber('id')->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::patch('/admissions/applications/{id}', [AdmissionManagementController::class, 'updateApplication'])->whereNumber('id')->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/submit', [AdmissionManagementController::class, 'submitApplication'])->whereNumber('id')->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/approve', [AdmissionManagementController::class, 'approveApplication'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/reject', [AdmissionManagementController::class, 'rejectApplication'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/enroll', [AdmissionManagementController::class, 'enrollApplication'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/cancel', [AdmissionManagementController::class, 'cancelApplication'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/fees', [AdmissionManagementController::class, 'collectFee'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/documents', [AdmissionManagementController::class, 'uploadDocuments'])->whereNumber('id')->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::get('/admissions/applications/{id}/documents/{document}', [AdmissionManagementController::class, 'downloadDocument'])->whereNumber(['id', 'document'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/documents/{document}/review', [AdmissionManagementController::class, 'reviewDocument'])->whereNumber(['id', 'document'])->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::get('/admissions/applications/{id}/assessments', [AdmissionManagementController::class, 'assessments'])->whereNumber('id')->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/assessments', [AdmissionManagementController::class, 'createAssessment'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::patch('/admissions/assessments/{assessment}', [AdmissionManagementController::class, 'updateAssessment'])->whereNumber('assessment')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::get('/admissions/waiting-list', [AdmissionManagementController::class, 'waitingList'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/waitlist', [AdmissionManagementController::class, 'addToWaitingList'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/waiting-list/{entry}/offer', [AdmissionManagementController::class, 'offerWaitingList'])->whereNumber('entry')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::get('/admissions/form', [AdmissionManagementController::class, 'form'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::patch('/admissions/form', [AdmissionManagementController::class, 'updateForm'])->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
});

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/attendance/students', [AttendanceManagementController::class, 'students'])->middleware(['permission:attendance.view', 'subscription.feature:attendance']);
    Route::post('/attendance/students/bulk', [AttendanceManagementController::class, 'bulkStudents'])->middleware(['permission:attendance.create', 'subscription.feature:attendance']);
    Route::get('/attendance/students/{id}/summary', [AttendanceManagementController::class, 'studentSummary'])->whereNumber('id')->middleware(['permission:attendance.view', 'subscription.feature:attendance']);
    Route::get('/attendance/employees', [AttendanceManagementController::class, 'employees'])->middleware(['permission:attendance.view', 'subscription.feature:attendance']);
    Route::post('/attendance/employees/bulk', [AttendanceManagementController::class, 'bulkEmployees'])->middleware(['permission:attendance.create', 'subscription.feature:attendance']);
    Route::get('/attendance/corrections', [AttendanceManagementController::class, 'corrections'])->middleware(['permission:attendance.view', 'subscription.feature:attendance']);
    Route::post('/attendance/corrections', [AttendanceManagementController::class, 'requestCorrection'])->middleware(['permission:attendance.correct', 'subscription.feature:attendance']);
    Route::post('/attendance/corrections/{id}/approve', [AttendanceManagementController::class, 'approveCorrection'])->whereNumber('id')->middleware(['permission:attendance.approve', 'subscription.feature:attendance']);
    Route::post('/attendance/sessions/{id}/submit', [AttendanceManagementController::class, 'submitSession'])->whereNumber('id')->middleware(['permission:attendance.create', 'subscription.feature:attendance']);
    Route::post('/attendance/sessions/{id}/approve', [AttendanceManagementController::class, 'approveSession'])->whereNumber('id')->middleware(['permission:attendance.approve', 'subscription.feature:attendance']);
    Route::post('/attendance/sessions/{id}/lock', [AttendanceManagementController::class, 'lockSession'])->whereNumber('id')->middleware(['permission:attendance.approve', 'subscription.feature:attendance']);
    Route::get('/attendance/reports/monthly', [AttendanceManagementController::class, 'monthlyReport'])->middleware(['permission:attendance.view', 'subscription.feature:attendance']);
    Route::get('/attendance/policy', [AttendanceManagementController::class, 'policy'])->middleware(['permission:attendance.view', 'subscription.feature:attendance']);
    Route::put('/attendance/policy', [AttendanceManagementController::class, 'updatePolicy'])->middleware(['permission:settings.update', 'subscription.feature:attendance']);
    Route::get('/attendance/leaves', [AttendanceManagementController::class, 'leaves'])->middleware(['permission:attendance.view', 'subscription.feature:attendance']);
    Route::post('/attendance/leaves', [AttendanceManagementController::class, 'applyLeave'])->middleware(['permission:attendance.create', 'subscription.feature:attendance']);
    Route::post('/attendance/leaves/{id}/review', [AttendanceManagementController::class, 'reviewLeave'])->whereNumber('id')->middleware(['permission:attendance.approve', 'subscription.feature:attendance']);
    Route::get('/attendance/notification-logs', [AttendanceManagementController::class, 'notificationLogs'])->middleware(['permission:attendance.view', 'subscription.feature:attendance']);

    Route::get('/students', [StudentManagementController::class, 'index'])->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students', [StudentManagementController::class, 'store'])->middleware(['permission:students.create', 'subscription.feature:students', 'subscription.limit:limit.students']);
    Route::get('/students/export', [StudentManagementController::class, 'export'])->middleware(['permission:students.export', 'subscription.feature:students']);
    Route::post('/students/import', [StudentManagementController::class, 'import'])->middleware(['permission:students.create', 'subscription.feature:students', 'subscription.limit:limit.students']);
    Route::post('/students/promotions/preview', [StudentManagementController::class, 'previewPromotion'])->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::post('/students/promotions/execute', [StudentManagementController::class, 'executePromotion'])->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}', [StudentManagementController::class, 'show'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::patch('/students/{id}', [StudentManagementController::class, 'update'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}/guardians', [StudentManagementController::class, 'guardians'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students/{id}/guardians', [StudentManagementController::class, 'attachGuardian'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}/enrollments', [StudentManagementController::class, 'enrollments'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students/{id}/enrollments', [StudentManagementController::class, 'createEnrollment'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}/documents', [StudentManagementController::class, 'documents'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students/{id}/documents', [StudentManagementController::class, 'uploadDocuments'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::get('/students/{id}/documents/{document}', [StudentManagementController::class, 'downloadDocument'])->whereNumber(['id', 'document'])->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::get('/students/{id}/id-card', [StudentManagementController::class, 'idCard'])->whereNumber('id')->middleware(['permission:students.view', 'subscription.feature:students']);
    Route::post('/students/{id}/transfer', [StudentManagementController::class, 'transfer'])->whereNumber('id')->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::post('/students/{id}/transfers/{transfer}/approve', [StudentManagementController::class, 'approveTransfer'])->whereNumber(['id', 'transfer'])->middleware(['permission:students.update', 'subscription.feature:students']);
    Route::post('/students/{id}/withdraw', [StudentManagementController::class, 'withdraw'])->whereNumber('id')->middleware(['permission:students.archive', 'subscription.feature:students']);
    Route::get('/students/{id}/medical-records', [StudentManagementController::class, 'medical'])->whereNumber('id')->middleware(['permission:students.medical.view', 'subscription.feature:students']);
    Route::post('/students/{id}/medical-records', [StudentManagementController::class, 'updateMedical'])->whereNumber('id')->middleware(['permission:students.medical.manage', 'subscription.feature:students']);

    Route::get('/admissions/enquiries', [AdmissionManagementController::class, 'enquiries'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/enquiries', [AdmissionManagementController::class, 'storeEnquiry'])->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::get('/admissions/applications', [AdmissionManagementController::class, 'applications'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/applications', [AdmissionManagementController::class, 'storeApplication'])->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::get('/admissions/applications/{id}', [AdmissionManagementController::class, 'showApplication'])->whereNumber('id')->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::patch('/admissions/applications/{id}', [AdmissionManagementController::class, 'updateApplication'])->whereNumber('id')->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/submit', [AdmissionManagementController::class, 'submitApplication'])->whereNumber('id')->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/approve', [AdmissionManagementController::class, 'approveApplication'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/reject', [AdmissionManagementController::class, 'rejectApplication'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/enroll', [AdmissionManagementController::class, 'enrollApplication'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/cancel', [AdmissionManagementController::class, 'cancelApplication'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/fees', [AdmissionManagementController::class, 'collectFee'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/documents', [AdmissionManagementController::class, 'uploadDocuments'])->whereNumber('id')->middleware(['permission:admissions.create', 'subscription.feature:admissions']);
    Route::get('/admissions/applications/{id}/documents/{document}', [AdmissionManagementController::class, 'downloadDocument'])->whereNumber(['id', 'document'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/documents/{document}/review', [AdmissionManagementController::class, 'reviewDocument'])->whereNumber(['id', 'document'])->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::get('/admissions/applications/{id}/assessments', [AdmissionManagementController::class, 'assessments'])->whereNumber('id')->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/assessments', [AdmissionManagementController::class, 'createAssessment'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::patch('/admissions/assessments/{assessment}', [AdmissionManagementController::class, 'updateAssessment'])->whereNumber('assessment')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::get('/admissions/waiting-list', [AdmissionManagementController::class, 'waitingList'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/waitlist', [AdmissionManagementController::class, 'addToWaitingList'])->whereNumber('id')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::post('/admissions/waiting-list/{entry}/offer', [AdmissionManagementController::class, 'offerWaitingList'])->whereNumber('entry')->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
    Route::get('/admissions/form', [AdmissionManagementController::class, 'form'])->middleware(['permission:admissions.view', 'subscription.feature:admissions']);
    Route::patch('/admissions/form', [AdmissionManagementController::class, 'updateForm'])->middleware(['permission:admissions.approve', 'subscription.feature:admissions']);
});
Route::middleware(['auth.token', 'auth', 'role:super_admin'])->group(function (): void {
    Route::get('/platform/dashboard', [ApiSchoolManagementController::class, 'dashboard']);
    Route::get('/platform/schools', [ApiSchoolManagementController::class, 'platformSchools']);
    Route::post('/platform/schools/{id}/approve', [ApiSchoolManagementController::class, 'approve'])->whereNumber('id');
    Route::post('/platform/schools/{id}/reject', [ApiSchoolManagementController::class, 'reject'])->whereNumber('id');
    Route::post('/platform/schools/{id}/documents/{document}/review', [ApiSchoolManagementController::class, 'reviewDocument'])->whereNumber(['id', 'document']);
});
Route::middleware(['auth.token', 'auth'])->group(function (): void {
    Route::get('/schools/{id}', [ApiSchoolManagementController::class, 'show'])->whereNumber('id');
    Route::patch('/schools/{id}', [ApiSchoolManagementController::class, 'update'])->whereNumber('id');
    Route::patch('/schools/{id}/branding', [ApiSchoolManagementController::class, 'branding'])->whereNumber('id');
});
Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/branches', [ApiSchoolManagementController::class, 'branches'])->middleware('permission:branches.view');
    Route::post('/branches', [ApiSchoolManagementController::class, 'storeBranch'])->middleware(['permission:branches.create', 'subscription.limit:limit.branches']);
    Route::patch('/branches/{id}', [ApiSchoolManagementController::class, 'updateBranch'])->whereNumber('id')->middleware('permission:branches.update');
});

Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])->middleware('signed')->name('verification.verify');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:5,1');
    Route::post('/mfa/verify', [AuthController::class, 'verifyMfa'])->middleware('throttle:5,1');
    Route::middleware(['auth.token', 'auth'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/sessions', [AuthController::class, 'sessions']);
        Route::delete('/sessions/{id}', [AuthController::class, 'deleteSession']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);
        Route::post('/switch-tenant', [AuthController::class, 'switchTenant']);
    });
});

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.view');
    Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.manage');
    Route::patch('/roles/{id}', [RoleController::class, 'update'])->whereNumber('id')->middleware('permission:roles.manage');
    Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->whereNumber('id')->middleware('permission:roles.manage');
    Route::put('/roles/{id}/permissions', [RoleController::class, 'permissions'])->whereNumber('id')->middleware('permission:roles.manage');
    Route::put('/roles/{id}/scopes', [RoleController::class, 'scopes'])->whereNumber('id')->middleware('permission:roles.manage');
    Route::put('/users/{id}/roles', [RoleController::class, 'assignUserRoles'])->whereNumber('id')->middleware('permission:users.assign_roles');
    Route::get('/users/{id}/permissions', [RoleController::class, 'userPermissions'])->whereNumber('id')->middleware('permission:roles.view');
    Route::get('/permissions', [PermissionController::class, 'index'])->middleware('permission:roles.view');
});

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'role:super_admin'])->name('dashboard');
Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
Route::post('/login', [AccountController::class, 'authenticate'])->middleware('throttle:5,1')->name('login.store');
Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
$webAuthModules = array_keys(config('portals.modules', []));
Route::get('/login/{module}', [AccountController::class, 'loginForm'])
    ->whereIn('module', $webAuthModules)
    ->name('module.login');
Route::post('/login/{module}', [AccountController::class, 'authenticate'])
    ->whereIn('module', $webAuthModules)
    ->middleware('throttle:5,1')
    ->name('module.login.store');
Route::get('/register/{module}', [AccountController::class, 'registerForm'])
    ->whereIn('module', config('portals.invitation_roles', []))
    ->name('module.register');
Route::post('/register/{module}', [AccountController::class, 'register'])
    ->whereIn('module', config('portals.invitation_roles', []))
    ->middleware('throttle:5,1')
    ->name('module.register.store');
Route::post('/logout', [AccountController::class, 'logout'])->middleware('auth')->name('account.logout');
Route::get('/vendor/login', [AccountController::class, 'loginForm'])
    ->defaults('module', 'vendor')
    ->name('vendor.login');
Route::post('/vendor/login', [AccountController::class, 'authenticate'])
    ->defaults('module', 'vendor')
    ->middleware('throttle:5,1')
    ->name('vendor.login.store');
Route::get('/vendor/register', [VendorAuthController::class, 'registerForm'])->name('vendor.register');
Route::post('/vendor/register', [VendorAuthController::class, 'register'])->middleware('throttle:10,1')->name('vendor.register.store');

Route::get('/ui-kit', [UiKitController::class, 'index'])->name('ui-kit');
Route::get('/schools', [SchoolManagementController::class, 'index'])->middleware(['auth', 'role:super_admin'])->name('schools.index');
Route::middleware(['auth', 'vendor.access'])->group(function (): void {
    Route::get('/vendor', [VendorController::class, 'index'])->name('vendor.dashboard');
    Route::get('/vendor/{screen}', [VendorController::class, 'show'])
        ->whereIn('screen', VendorController::screens())
        ->name('vendor.screen');
    Route::post('/vendor/products', [VendorController::class, 'storeProduct'])->name('vendor.products.store');
    Route::post('/vendor/inventory-adjustments', [VendorController::class, 'adjustStock'])->name('vendor.inventory-adjustments.store');
    Route::patch('/vendor/order-items/{item}', [VendorController::class, 'updateOrderItem'])->name('vendor.order-items.update');
    Route::put('/vendor/profile', [VendorController::class, 'updateProfile'])->name('vendor.profile.update');
    Route::put('/vendor/bank-details', [VendorController::class, 'updateBankDetails'])->name('vendor.bank-details.update');
});
Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.home');
Route::get('/marketplace/{screen}', [MarketplaceController::class, 'show'])
    ->whereIn('screen', MarketplaceController::screens())
    ->name('marketplace.screen');
Route::post('/marketplace/cart', [MarketplaceController::class, 'addToCart'])->name('marketplace.cart.store');
Route::post('/marketplace/checkout', [MarketplaceController::class, 'checkout'])->middleware('auth')->name('marketplace.checkout.store');
Route::get('/school-site/{slug?}', [PublicSchoolController::class, 'index'])
    ->where('slug', '[a-z0-9-]+')
    ->name('school.public');
Route::middleware(['auth', 'role:parent'])->group(function (): void {
    Route::get('/parent-portal', [PortalController::class, 'parent'])->name('parent.portal');
    Route::get('/parent-portal/{screen}', [PortalController::class, 'parentScreen'])
        ->whereIn('screen', PortalController::parentScreens())
        ->name('parent.screen');
});
Route::middleware(['auth', 'role:student'])->group(function (): void {
    Route::get('/student-portal', [PortalController::class, 'student'])->name('student.portal');
    Route::get('/student-portal/{screen}', [PortalController::class, 'studentScreen'])
        ->whereIn('screen', PortalController::studentScreens())
        ->name('student.screen');
});
Route::middleware(['auth', 'role:teacher'])->group(function (): void {
    Route::get('/teacher-portal', [PortalController::class, 'teacher'])->name('teacher.portal');
    Route::get('/teacher-portal/{screen}', [PortalController::class, 'teacherScreen'])
        ->whereIn('screen', PortalController::teacherScreens())
        ->name('teacher.screen');
});
Route::get('/principal-portal', [PortalController::class, 'principal'])->middleware(['auth', 'role:principal'])->name('principal.portal');
Route::get('/accountant-portal', [PortalController::class, 'accountant'])->middleware(['auth', 'role:accountant'])->name('accountant.portal');
Route::get('/hr-portal', [PortalController::class, 'hr'])->middleware(['auth', 'role:hr'])->name('hr.portal');
Route::middleware(['auth', 'role:school_admin,super_admin'])->group(function (): void {
    Route::get('/school-admin', [SchoolAdminController::class, 'index'])->name('school-admin.dashboard');
    Route::get('/school-admin/admissions', [AdmissionController::class, 'index'])->name('school-admin.admissions.index');
    Route::get('/school-admin/admissions/create', [AdmissionController::class, 'create'])->name('school-admin.admissions.create');
    Route::post('/school-admin/admissions/applications', [AdmissionController::class, 'storeApplication'])->name('school-admin.admissions.applications.store');
    Route::post('/school-admin/admissions/applications/{application}/approve', [AdmissionController::class, 'approveApplication'])->name('school-admin.admissions.approve');
    Route::post('/school-admin/admissions/applications/{application}/reject', [AdmissionController::class, 'rejectApplication'])->name('school-admin.admissions.reject');
    Route::get('/school-admin/admissions/enquiries/create', [AdmissionController::class, 'createEnquiry'])->name('school-admin.admissions.enquiries.create');
    Route::post('/school-admin/admissions/enquiries', [AdmissionController::class, 'storeEnquiry'])->name('school-admin.admissions.enquiries.store');
    Route::get('/school-admin/admissions/applications/{application}', [AdmissionController::class, 'details'])->name('school-admin.admissions.details');
    Route::get('/school-admin/admissions/receipts/{application}', [AdmissionController::class, 'receipt'])->name('school-admin.admissions.receipt');
    Route::get('/school-admin/admissions/{screen}', [AdmissionController::class, 'show'])->whereIn('screen', [
        'enquiries', 'applications', 'approvals', 'waiting-list',
    ])->name('school-admin.admissions.screen');
    Route::get('/school-admin/students', [StudentController::class, 'index'])->name('school-admin.students.index');
    Route::get('/school-admin/students/create', [StudentController::class, 'create'])->name('school-admin.students.create');
    Route::post('/school-admin/students', [StudentController::class, 'store'])->name('school-admin.students.store');
    Route::get('/school-admin/students/{admissionNumber}', [StudentController::class, 'show'])->name('school-admin.students.show');
    Route::get('/school-admin/academics', [AcademicController::class, 'index'])->name('school-admin.academics.index');
    Route::get('/school-admin/academics/{screen}', [AcademicController::class, 'show'])->whereIn('screen', [
        'academic-year', 'terms', 'classes', 'sections', 'subjects', 'allocation', 'curriculum', 'calendar', 'promotion',
    ])->name('school-admin.academics.screen');
    Route::get('/school-admin/attendance', [AttendanceController::class, 'index'])->name('school-admin.attendance.index');
    Route::get('/school-admin/attendance/student', [AttendanceController::class, 'student'])->name('school-admin.attendance.student');
    Route::get('/school-admin/attendance/{screen}', [AttendanceController::class, 'show'])->whereIn('screen', [
        'daily', 'monthly', 'staff', 'corrections', 'leave-approvals', 'reports', 'notification-history',
    ])->name('school-admin.attendance.screen');
    Route::get('/school-admin/timetable', [TimetableController::class, 'index'])->name('school-admin.timetable.index');
    Route::get('/school-admin/timetable/class', [TimetableController::class, 'class'])->name('school-admin.timetable.class');
    Route::get('/school-admin/timetable/teacher', [TimetableController::class, 'teacher'])->name('school-admin.timetable.teacher');
    Route::get('/school-admin/timetable/substitution', [TimetableController::class, 'substitution'])->name('school-admin.timetable.substitution');
    Route::get('/school-admin/examinations', [ExaminationController::class, 'index'])->name('school-admin.examinations.index');
    Route::get('/school-admin/examinations/{screen}', [ExaminationController::class, 'show'])->whereIn('screen', [
        'dashboard', 'create', 'timetable', 'marks', 'grades', 'verification', 'publishing', 'report-card', 'performance',
    ])->name('school-admin.examinations.screen');
    Route::get('/school-admin/finance', [FinanceController::class, 'index'])->name('school-admin.finance.index');
    Route::get('/school-admin/finance/{screen}', [FinanceController::class, 'show'])->whereIn('screen', [
        'dashboard', 'categories', 'structure', 'collection', 'invoice', 'receipt', 'outstanding', 'refunds', 'scholarships',
        'income', 'expenses', 'accounts', 'reconciliation', 'reports',
    ])->name('school-admin.finance.screen');
    Route::get('/school-admin/modules/settings/users', [OperationsController::class, 'show'])
        ->middleware('auth')
        ->defaults('module', 'settings')
        ->defaults('screen', 'users')
        ->name('school-admin.users.index');
    Route::post('/school-admin/modules/settings/users', [OperationsController::class, 'storeUser'])
        ->middleware('auth')
        ->name('school-admin.users.store');
    Route::patch('/school-admin/modules/settings/users/{user}', [OperationsController::class, 'updateUserStatus'])
        ->whereNumber('user')
        ->middleware('auth')
        ->name('school-admin.users.status');
    Route::get('/school-admin/modules/{module}', [OperationsController::class, 'index'])
        ->whereIn('module', OperationsController::modules())
        ->name('school-admin.operations.index');
    Route::get('/school-admin/modules/{module}/{screen}', [OperationsController::class, 'show'])
        ->whereIn('module', OperationsController::modules())
        ->where('screen', '[a-z0-9-]+')
        ->name('school-admin.operations.screen');
});

Route::prefix('/api/v1/schools/{school}')->whereNumber('school')->middleware(['auth', EnsureSchoolAccess::class])->group(function (): void {
    Route::apiResource('students', ApiStudentController::class)->names('api.students')
        ->middleware('subscription.feature:students')
        ->middlewareFor(['index', 'show'], 'permission:students.view')
        ->middlewareFor('store', ['permission:students.create', 'subscription.limit:limit.students'])
        ->middlewareFor('update', 'permission:students.update')
        ->middlewareFor('destroy', 'permission:students.archive');

    Route::apiResource('admission-applications', ApiAdmissionController::class)
        ->except(['destroy'])
        ->parameters(['admission-applications' => 'application'])
        ->names('api.admission-applications')
        ->middlewareFor(['index', 'show'], 'permission:admissions.view')
        ->middlewareFor('store', 'permission:admissions.create')
        ->middlewareFor('update', 'permission:admissions.approve')
        ->middleware('subscription.feature:admissions');
    Route::post('admission-applications/{application}/decision', [ApiAdmissionController::class, 'decide'])->middleware(['permission:admissions.approve', 'subscription.feature:admissions'])->name('api.admission-applications.decision');
    Route::apiResource('admission-enquiries', ApiAdmissionEnquiryController::class)
        ->parameters(['admission-enquiries' => 'enquiry'])
        ->names('api.admission-enquiries')
        ->middlewareFor(['index', 'show'], 'permission:admissions.view')
        ->middlewareFor('store', 'permission:admissions.create')
        ->middlewareFor(['update', 'destroy'], 'permission:admissions.approve')
        ->middleware('subscription.feature:admissions');

    Route::get('academic/years', [ApiAcademicController::class, 'years'])->middleware('permission:academics.view')->name('api.academic.years');
    Route::get('academic/terms', [ApiAcademicController::class, 'terms'])->middleware('permission:academics.view')->name('api.academic.terms');
    Route::get('academic/classes', [ApiAcademicController::class, 'classes'])->middleware('permission:academics.view')->name('api.academic.classes');
    Route::post('academic/classes', [ApiAcademicController::class, 'storeClass'])->middleware('permission:academics.create')->name('api.academic.classes.store');
    Route::get('academic/sections', [ApiAcademicController::class, 'sections'])->middleware('permission:academics.view')->name('api.academic.sections');
    Route::get('academic/subjects', [ApiAcademicController::class, 'subjects'])->middleware('permission:academics.view')->name('api.academic.subjects');
    Route::post('academic/subjects', [ApiAcademicController::class, 'storeSubject'])->middleware('permission:academics.create')->name('api.academic.subjects.store');
    Route::get('academic/allocations', [ApiAcademicController::class, 'allocations'])->middleware('permission:academics.view')->name('api.academic.allocations');
    Route::post('academic/allocations', [ApiAcademicController::class, 'storeAllocation'])->middleware('permission:academics.create')->name('api.academic.allocations.store');

    Route::get('attendance', [ApiAttendanceController::class, 'index'])->middleware(['permission:attendance.view', 'subscription.feature:attendance'])->name('api.attendance.index');
    Route::post('attendance', [ApiAttendanceController::class, 'store'])->middleware(['permission:attendance.create', 'subscription.feature:attendance'])->name('api.attendance.store');
    Route::post('attendance/{attendance}/submit', [ApiAttendanceController::class, 'submit'])->middleware(['permission:attendance.correct', 'subscription.feature:attendance'])->whereNumber('attendance')->name('api.attendance.submit');
    Route::post('attendance/{attendance}/approve', [ApiAttendanceController::class, 'approve'])->middleware(['permission:attendance.approve', 'subscription.feature:attendance'])->whereNumber('attendance')->name('api.attendance.approve');
    Route::delete('attendance/{attendance}', [ApiAttendanceController::class, 'destroy'])->middleware(['permission:attendance.correct', 'subscription.feature:attendance'])->whereNumber('attendance')->name('api.attendance.destroy');

    Route::prefix('finance')->middleware('subscription.feature:finance')->group(function (): void {
        Route::get('account-groups', [ApiAccountingController::class, 'accountGroups'])->middleware('permission:finance.view')->name('api.finance.account-groups.index');
        Route::post('account-groups', [ApiAccountingController::class, 'storeAccountGroup'])->middleware('permission:finance.create')->name('api.finance.account-groups.store');
        Route::get('accounts', [ApiAccountingController::class, 'accounts'])->middleware('permission:finance.view')->name('api.finance.accounts.index');
        Route::post('accounts', [ApiAccountingController::class, 'storeAccount'])->middleware('permission:finance.create')->name('api.finance.accounts.store');
        Route::get('income-categories', [ApiAccountingController::class, 'incomeCategories'])->middleware('permission:finance.view')->name('api.finance.income-categories.index');
        Route::post('income-categories', [ApiAccountingController::class, 'storeIncomeCategory'])->middleware('permission:finance.create')->name('api.finance.income-categories.store');
        Route::get('expense-categories', [ApiAccountingController::class, 'expenseCategories'])->middleware('permission:finance.view')->name('api.finance.expense-categories.index');
        Route::post('expense-categories', [ApiAccountingController::class, 'storeExpenseCategory'])->middleware('permission:finance.create')->name('api.finance.expense-categories.store');
        Route::get('financial-years', [ApiAccountingController::class, 'financialYears'])->middleware('permission:finance.view')->name('api.finance.financial-years.index');
        Route::post('financial-years', [ApiAccountingController::class, 'storeFinancialYear'])->middleware('permission:finance.create')->name('api.finance.financial-years.store');
        Route::get('periods', [ApiAccountingController::class, 'periods'])->middleware('permission:finance.view')->name('api.finance.periods.index');
        Route::post('periods', [ApiAccountingController::class, 'storePeriod'])->middleware('permission:finance.create')->name('api.finance.periods.store');
        Route::post('periods/{period}/close', [ApiAccountingController::class, 'closePeriod'])->whereNumber('period')->middleware('permission:finance.close')->name('api.finance.periods.close');
        Route::get('budgets', [ApiAccountingController::class, 'budgets'])->middleware('permission:finance.view')->name('api.finance.budgets.index');
        Route::post('budgets', [ApiAccountingController::class, 'storeBudget'])->middleware('permission:finance.create')->name('api.finance.budgets.store');
        Route::get('journal-entries', [ApiAccountingController::class, 'journalEntries'])->middleware('permission:finance.view')->name('api.finance.journal-entries.index');
        Route::post('journal-entries', [ApiAccountingController::class, 'storeJournalEntry'])->middleware('permission:finance.create')->name('api.finance.journal-entries.store');
        Route::post('journal-entries/{entry}/post', [ApiAccountingController::class, 'postJournalEntry'])->whereNumber('entry')->middleware('permission:finance.post')->name('api.finance.journal-entries.post');
        Route::post('journal-entries/{entry}/reverse', [ApiAccountingController::class, 'reverseJournalEntry'])->whereNumber('entry')->middleware('permission:finance.reverse')->name('api.finance.journal-entries.reverse');
        Route::get('expenses', [ApiAccountingController::class, 'expenses'])->middleware('permission:finance.view')->name('api.finance.expenses.index');
        Route::post('expenses', [ApiAccountingController::class, 'storeExpense'])->middleware('permission:finance.create')->name('api.finance.expenses.store');
        Route::get('income', [ApiAccountingController::class, 'income'])->middleware('permission:finance.view')->name('api.finance.income.index');
        Route::post('income', [ApiAccountingController::class, 'storeIncome'])->middleware('permission:finance.create')->name('api.finance.income.store');
        Route::get('general-ledger', [ApiAccountingController::class, 'generalLedger'])->middleware('permission:finance.view')->name('api.finance.general-ledger');
        Route::get('trial-balance', [ApiAccountingController::class, 'trialBalance'])->middleware('permission:finance.view')->name('api.finance.trial-balance');
        Route::get('profit-loss', [ApiAccountingController::class, 'profitLoss'])->middleware('permission:finance.view')->name('api.finance.profit-loss');
        Route::get('balance-sheet', [ApiAccountingController::class, 'balanceSheet'])->middleware('permission:finance.view')->name('api.finance.balance-sheet');
        Route::get('cash-flow', [ApiAccountingController::class, 'cashFlow'])->middleware('permission:finance.view')->name('api.finance.cash-flow');
        Route::get('bank-accounts', [ApiAccountingController::class, 'bankAccounts'])->middleware('permission:finance.view')->name('api.finance.bank-accounts.index');
        Route::post('bank-accounts', [ApiAccountingController::class, 'storeBankAccount'])->middleware('permission:finance.reconcile')->name('api.finance.bank-accounts.store');
        Route::get('bank-transactions', [ApiAccountingController::class, 'bankTransactions'])->middleware('permission:finance.reconcile')->name('api.finance.bank-transactions.index');
        Route::post('bank-transactions', [ApiAccountingController::class, 'storeBankTransaction'])->middleware('permission:finance.reconcile')->name('api.finance.bank-transactions.store');
        Route::get('bank-reconciliations', [ApiAccountingController::class, 'reconciliations'])->middleware('permission:finance.reconcile')->name('api.finance.bank-reconciliations.index');
        Route::post('bank-reconciliations', [ApiAccountingController::class, 'storeReconciliation'])->middleware('permission:finance.reconcile')->name('api.finance.bank-reconciliations.store');
    });

    Route::get('fee-categories', [ApiFeeManagementController::class, 'categories'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fee-categories.index');
    Route::post('fee-categories', [ApiFeeManagementController::class, 'storeCategory'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-categories.store');
    Route::get('fee-types', [ApiFeeManagementController::class, 'types'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fee-types.index');
    Route::post('fee-types', [ApiFeeManagementController::class, 'storeType'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-types.store');
    Route::get('fee-structures', [ApiFeeManagementController::class, 'structures'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fee-structures.index');
    Route::post('fee-structures', [ApiFeeManagementController::class, 'storeStructure'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-structures.store');
    Route::post('fee-structures/{structure}/assign', [ApiFeeManagementController::class, 'assign'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('structure')->name('api.fee-structures.assign');
    Route::post('fee-invoices/generate', [ApiFeeManagementController::class, 'generateInvoice'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-invoices.generate');
    Route::get('students/{student}/fees', [ApiFeeManagementController::class, 'studentFees'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('student')->name('api.students.fees');
    Route::post('fee-discounts', [ApiFeeManagementController::class, 'storeDiscount'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-discounts.store');
    Route::post('scholarships', [ApiFeeManagementController::class, 'storeScholarship'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.scholarships.store');
    Route::get('fees/outstanding', [ApiFeeManagementController::class, 'outstanding'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fees.outstanding');
    Route::get('fees/collection-summary', [ApiFeeManagementController::class, 'collectionSummary'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fees.collection-summary');
    Route::get('fee-invoices', [ApiFinanceController::class, 'index'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fee-invoices.index');
    Route::post('fee-invoices', [ApiFinanceController::class, 'store'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-invoices.store');
    Route::get('fee-invoices/{invoice}', [ApiFinanceController::class, 'show'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.show');
    Route::put('fee-invoices/{invoice}', [ApiFinanceController::class, 'update'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.update');
    Route::post('fee-invoices/{invoice}/payments', [ApiFinanceController::class, 'payment'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.payment');
    Route::get('payments', [ApiPaymentController::class, 'index'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.payments.index');
    Route::post('payments', [ApiPaymentController::class, 'initiate'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.store');
    Route::post('payments/initiate', [ApiPaymentController::class, 'initiate'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.initiate');
    Route::post('payments/offline', [ApiPaymentController::class, 'storeOffline'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.offline');
    Route::post('payments/verify', [ApiPaymentController::class, 'verify'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.verify');
    Route::get('payments/reconciliation', [ApiPaymentController::class, 'reconciliation'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.payments.reconciliation');
    Route::post('payments/reconciliation', [ApiPaymentController::class, 'storeReconciliation'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.reconciliation.store');
    Route::post('payments/reconciliation/{reconciliation}/match', [ApiPaymentController::class, 'matchReconciliation'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('reconciliation')->name('api.payments.reconciliation.match');
    Route::get('payments/{payment}', [ApiPaymentController::class, 'show'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('payment')->name('api.payments.show');
    Route::post('payments/{payment}/retry', [ApiPaymentController::class, 'retry'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('payment')->name('api.payments.retry');
    Route::get('payments/{payment}/receipt', [ApiPaymentController::class, 'receipt'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('payment')->name('api.payments.receipt');
    Route::post('refund-requests', [ApiPaymentController::class, 'requestRefund'])->middleware(['permission:fees.refund', 'subscription.feature:finance'])->name('api.refund-requests.store');
    Route::get('refund-requests', [ApiPaymentController::class, 'refunds'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.refund-requests.index');
    Route::post('refund-requests/{refundRequest}/approve', [ApiPaymentController::class, 'approveRefund'])->middleware(['permission:fees.approve_refund', 'subscription.feature:finance'])->whereNumber('refundRequest')->name('api.refund-requests.approve');
    Route::get('refunds/{refund}', [ApiPaymentController::class, 'refund'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('refund')->name('api.refunds.show');
    Route::post('refunds/{refund}/process', [ApiPaymentController::class, 'processRefund'])->middleware(['permission:fees.approve_refund', 'subscription.feature:finance'])->whereNumber('refund')->name('api.refunds.process');
    Route::get('payment-gateway-accounts', [ApiPaymentController::class, 'gatewayAccounts'])->middleware(['permission:settings.view', 'subscription.feature:finance'])->name('api.payment-gateway-accounts.index');
    Route::post('payment-gateway-accounts', [ApiPaymentController::class, 'storeGatewayAccount'])->middleware(['permission:settings.update', 'subscription.feature:finance'])->name('api.payment-gateway-accounts.store');
    Route::post('fee-invoices/{invoice}/adjustments', [ApiFeeManagementController::class, 'storeAdjustment'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.adjustments');
    Route::post('fee-invoices/{invoice}/penalties', [ApiFeeManagementController::class, 'storePenalty'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.penalties');
    Route::post('fee-invoices/{invoice}/cancel', [ApiFeeManagementController::class, 'cancelInvoice'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.cancel');

    Route::get('reports', [ApiReportController::class, 'index'])->middleware('permission:reports.view')->name('api.reports.index');
    Route::get('reports/{category}', [ApiReportController::class, 'show'])->middleware('permission:reports.view')->whereIn('category', ReportService::CATEGORIES)->name('api.reports.show');
    Route::get('settings', [ApiSettingsController::class, 'index'])->middleware('permission:settings.view')->name('api.settings.index');
    Route::put('settings', [ApiSettingsController::class, 'update'])->middleware('permission:settings.update')->name('api.settings.update');
});

Route::redirect('/super-admin/schools', '/schools')->name('super-admin.schools');

Route::get('/super-admin/{module}', [SuperAdminController::class, 'show'])->middleware(['auth', 'role:super_admin'])->whereIn('module', [
    'create-school', 'school-details', 'branches', 'school-approvals', 'plans', 'subscriptions', 'invoices', 'transactions', 'coupons',
    'vendors', 'vendor-approvals', 'categories', 'commissions', 'settlements', 'products', 'orders', 'returns', 'refunds',
    'users', 'roles-permissions', 'support-tickets', 'audit-logs', 'notifications', 'settings',
])->name('super-admin.module');
