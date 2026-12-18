<?php

use App\Http\Controllers\Api\SchoolAdmin\PaymentController as ApiPaymentController;
use App\Http\Controllers\Api\V1\AcademicManagementController;
use App\Http\Controllers\Api\V1\AdmissionManagementController;
use App\Http\Controllers\Api\V1\AttendanceManagementController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DocumentManagementController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\Platform\PlatformAdminController;
use App\Http\Controllers\Api\V1\Platform\SchoolManagementController as ApiSchoolManagementController;
use App\Http\Controllers\Api\V1\Platform\SubscriptionPlanController;
use App\Http\Controllers\Api\V1\Platform\TenantController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SchoolConfigurationController;
use App\Http\Controllers\Api\V1\StudentManagementController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\TenantSettingsController;
use App\Http\Controllers\CertificateVerificationController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::post('/api/v1/payments/webhooks/{provider}', [ApiPaymentController::class, 'webhook'])
    ->where('provider', '[A-Za-z0-9_-]+')
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->middleware('throttle:webhooks')
    ->name('api.payments.webhook');

Route::prefix('api/v1')->group(function (): void {
    Route::get('/subscription-plans', [SubscriptionController::class, 'plans']);
    Route::get('/certificates/{code}/verify', CertificateVerificationController::class)->where('code', '[A-Za-z0-9]{32,128}')->middleware('throttle:30,1')->name('api.certificates.verify');
    Route::post('/platform/schools', [ApiSchoolManagementController::class, 'register'])->middleware('throttle:5,1');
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
            Route::post('/mfa/enable', [AuthController::class, 'enableMfa']);
            Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1');
            Route::post('/invitations', [AuthController::class, 'invite'])->middleware(['tenant.resolve', 'tenant.member']);
            Route::post('/switch-tenant', [AuthController::class, 'switchTenant'])->name('api.auth.switch-tenant');
        });
    });
    Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
        Route::get('/roles', [RoleController::class, 'index'])->middleware('permission');
        Route::post('/roles', [RoleController::class, 'store'])->middleware('permission');
        Route::patch('/roles/{id}', [RoleController::class, 'update'])->middleware('permission')->whereNumber('id');
        Route::delete('/roles/{id}', [RoleController::class, 'destroy'])->middleware('permission')->whereNumber('id');
        Route::put('/roles/{id}/permissions', [RoleController::class, 'permissions'])->middleware('permission')->whereNumber('id');
        Route::put('/roles/{id}/scopes', [RoleController::class, 'scopes'])->middleware('permission')->whereNumber('id');
        Route::put('/users/{id}/roles', [RoleController::class, 'assignUserRoles'])->middleware('permission')->whereNumber('id');
        Route::get('/users/{id}/permissions', [RoleController::class, 'userPermissions'])->middleware('permission')->whereNumber('id');
        Route::get('/permissions', [PermissionController::class, 'index'])->middleware('permission');
    });
    Route::prefix('platform/tenants')->middleware(['auth.token', 'auth', 'platform.permission'])->group(function (): void {
        Route::get('/', [TenantController::class, 'index']);
        Route::post('/', [TenantController::class, 'store']);
        Route::get('/{tenant}', [TenantController::class, 'show']);
        Route::patch('/{tenant}', [TenantController::class, 'update']);
        Route::post('/{tenant}/activate', [TenantController::class, 'activate']);
        Route::post('/{tenant}/suspend', [TenantController::class, 'suspend']);
        Route::post('/{tenant}/domains/{domain}/verify', [TenantController::class, 'verifyDomain'])->whereNumber(['tenant', 'domain']);
        Route::post('/{tenant}/terminate', [TenantController::class, 'terminate']);
        Route::get('/{tenant}/export', [TenantController::class, 'export']);
    });
    Route::middleware(['auth.token', 'auth', 'platform.permission'])->group(function (): void {
        Route::get('/platform/dashboard', [PlatformAdminController::class, 'dashboard']);
        Route::get('/platform/schools', [ApiSchoolManagementController::class, 'platformSchools']);
        Route::patch('/platform/schools/{id}', [ApiSchoolManagementController::class, 'update'])->whereNumber('id');
        Route::post('/platform/schools/{id}/approve', [ApiSchoolManagementController::class, 'approve'])->whereNumber('id');
        Route::post('/platform/schools/{id}/reject', [ApiSchoolManagementController::class, 'reject'])->whereNumber('id');
        Route::post('/platform/schools/{id}/suspend', [PlatformAdminController::class, 'suspendSchool'])->whereNumber('id');
        Route::post('/platform/schools/{id}/documents/{document}/review', [ApiSchoolManagementController::class, 'reviewDocument'])->whereNumber(['id', 'document']);
        Route::get('/platform/subscriptions', [PlatformAdminController::class, 'subscriptions']);
        Route::post('/platform/subscriptions/maintenance', [PlatformAdminController::class, 'subscriptionMaintenance']);
        Route::post('/platform/subscriptions/{id}/renew', [PlatformAdminController::class, 'renewSubscription'])->whereNumber('id');
        Route::get('/platform/invoices', [PlatformAdminController::class, 'invoices']);
        Route::get('/platform/payments', [PlatformAdminController::class, 'payments']);
        Route::get('/platform/transactions', [PlatformAdminController::class, 'transactions']);
        Route::get('/platform/vendors', [PlatformAdminController::class, 'vendors']);
        Route::post('/platform/vendors/{id}/verify', [PlatformAdminController::class, 'verifyVendor'])->whereNumber('id');
        Route::get('/platform/commission-rules', [PlatformAdminController::class, 'commissionRules']);
        Route::post('/platform/commission-rules', [PlatformAdminController::class, 'storeCommissionRule']);
        Route::patch('/platform/commission-rules/{id}', [PlatformAdminController::class, 'updateCommissionRule'])->whereNumber('id');
        Route::delete('/platform/commission-rules/{id}', [PlatformAdminController::class, 'destroyCommissionRule'])->whereNumber('id');
        Route::get('/platform/support-tickets', [PlatformAdminController::class, 'supportTickets']);
        Route::post('/platform/support-tickets', [PlatformAdminController::class, 'storeSupportTicket']);
        Route::patch('/platform/support-tickets/{id}', [PlatformAdminController::class, 'updateSupportTicket'])->whereNumber('id');
        Route::get('/platform/audit-logs', [PlatformAdminController::class, 'auditLogs']);
        Route::get('/platform/subscription-plans', [SubscriptionPlanController::class, 'index']);
        Route::post('/platform/subscription-plans', [SubscriptionPlanController::class, 'store']);
        Route::get('/platform/subscription-plans/{plan}', [SubscriptionPlanController::class, 'show']);
        Route::patch('/platform/subscription-plans/{plan}', [SubscriptionPlanController::class, 'update']);
        Route::delete('/platform/subscription-plans/{plan}', [SubscriptionPlanController::class, 'destroy']);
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
        Route::get('/branches', [ApiSchoolManagementController::class, 'branches'])->middleware('permission');
        Route::post('/branches', [ApiSchoolManagementController::class, 'storeBranch'])->middleware(['permission', 'subscription.limit:limit.branches']);
        Route::patch('/branches/{id}', [ApiSchoolManagementController::class, 'updateBranch'])->middleware('permission')->whereNumber('id');
        Route::delete('/branches/{id}', [ApiSchoolManagementController::class, 'destroyBranch'])->middleware('permission')->whereNumber('id');
    });
    Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
        Route::get('/tenant/settings', [TenantSettingsController::class, 'index']);
        Route::patch('/tenant/settings', [TenantSettingsController::class, 'update']);
    });
});

Route::middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/api/v1/documents', [DocumentManagementController::class, 'index'])->middleware('permission');
    Route::post('/api/v1/documents', [DocumentManagementController::class, 'store'])->middleware('permission');
    Route::get('/api/v1/documents/{id}/download', [DocumentManagementController::class, 'download'])->middleware('permission')->whereNumber('id');
    Route::post('/api/v1/documents/{id}/review', [DocumentManagementController::class, 'review'])->middleware('permission')->whereNumber('id');
    Route::post('/api/v1/documents/{id}/versions', [DocumentManagementController::class, 'addVersion'])->middleware('permission')->whereNumber('id');
    Route::get('/api/v1/documents/{id}/versions', [DocumentManagementController::class, 'versions'])->middleware('permission')->whereNumber('id');
    Route::get('/api/v1/certificate-templates', [DocumentManagementController::class, 'templates'])->middleware('permission');
    Route::post('/api/v1/certificate-templates', [DocumentManagementController::class, 'storeTemplate'])->middleware('permission');
    Route::patch('/api/v1/certificate-templates/{id}', [DocumentManagementController::class, 'updateTemplate'])->middleware('permission')->whereNumber('id');
    Route::post('/api/v1/certificates/generate', [DocumentManagementController::class, 'generate'])->middleware(['permission', 'throttle:api-sensitive']);
    Route::get('/api/v1/certificates/{id}/download', [DocumentManagementController::class, 'downloadCertificate'])->middleware('permission')->whereNumber('id');
});

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/school-configuration', [SchoolConfigurationController::class, 'show'])->middleware('permission');
    Route::put('/school-configuration', [SchoolConfigurationController::class, 'update'])->middleware('permission');
    Route::get('/academic-years', [AcademicManagementController::class, 'years'])->middleware('permission');
    Route::post('/academic-years', [AcademicManagementController::class, 'storeYear'])->middleware('permission');
    Route::patch('/academic-years/{id}', [AcademicManagementController::class, 'updateYear'])->middleware('permission')->whereNumber('id');
    Route::post('/academic-years/{id}/activate', [AcademicManagementController::class, 'activateYear'])->middleware('permission')->whereNumber('id');
    Route::post('/academic-years/{id}/close', [AcademicManagementController::class, 'closeYear'])->middleware('permission')->whereNumber('id');
    Route::post('/academic-years/{id}/prepare-next', [AcademicManagementController::class, 'prepareNextYear'])->middleware('permission')->whereNumber('id');
    Route::get('/academic-terms', [AcademicManagementController::class, 'terms'])->middleware('permission');
    Route::post('/academic-terms', [AcademicManagementController::class, 'storeTerm'])->middleware('permission');
    Route::patch('/academic-terms/{id}', [AcademicManagementController::class, 'updateTerm'])->middleware('permission')->whereNumber('id');
    Route::get('/classes', [AcademicManagementController::class, 'classes'])->middleware('permission');
    Route::post('/classes', [AcademicManagementController::class, 'storeClass'])->middleware('permission');
    Route::patch('/classes/{id}', [AcademicManagementController::class, 'updateClass'])->middleware('permission')->whereNumber('id');
    Route::delete('/classes/{id}', [AcademicManagementController::class, 'destroyClass'])->middleware('permission')->whereNumber('id');
    Route::get('/classes/{id}/sections', [AcademicManagementController::class, 'sections'])->middleware('permission')->whereNumber('id');
    Route::post('/classes/{id}/sections', [AcademicManagementController::class, 'storeSection'])->middleware('permission')->whereNumber('id');
    Route::patch('/sections/{id}', [AcademicManagementController::class, 'updateSection'])->middleware('permission')->whereNumber('id');
    Route::delete('/sections/{id}', [AcademicManagementController::class, 'destroySection'])->middleware('permission')->whereNumber('id');
    Route::get('/subjects', [AcademicManagementController::class, 'subjects'])->middleware('permission');
    Route::post('/subjects', [AcademicManagementController::class, 'storeSubject'])->middleware('permission');
    Route::patch('/subjects/{id}', [AcademicManagementController::class, 'updateSubject'])->middleware('permission')->whereNumber('id');
    Route::delete('/subjects/{id}', [AcademicManagementController::class, 'destroySubject'])->middleware('permission')->whereNumber('id');
    Route::put('/classes/{id}/subjects', [AcademicManagementController::class, 'mapSubjects'])->middleware('permission')->whereNumber('id');
    Route::get('/teacher-allocations', [AcademicManagementController::class, 'allocations'])->middleware('permission');
    Route::post('/teacher-allocations', [AcademicManagementController::class, 'allocateTeacher'])->middleware('permission');
    Route::patch('/teacher-allocations/{id}', [AcademicManagementController::class, 'updateAllocation'])->middleware('permission')->whereNumber('id');
    Route::delete('/teacher-allocations/{id}', [AcademicManagementController::class, 'destroyAllocation'])->middleware('permission')->whereNumber('id');
    Route::get('/curriculums', [AcademicManagementController::class, 'curriculums'])->middleware('permission');
    Route::post('/curriculums', [AcademicManagementController::class, 'storeCurriculum'])->middleware('permission');
    Route::post('/curriculums/{id}/topics', [AcademicManagementController::class, 'storeSyllabusTopic'])->middleware('permission')->whereNumber('id');
    Route::patch('/curriculum-topics/{id}', [AcademicManagementController::class, 'updateSyllabusTopic'])->middleware('permission')->whereNumber('id');
    Route::delete('/curriculum-topics/{id}', [AcademicManagementController::class, 'destroySyllabusTopic'])->middleware('permission')->whereNumber('id');
    Route::get('/holidays', [AcademicManagementController::class, 'holidays'])->middleware('permission');
    Route::post('/holidays', [AcademicManagementController::class, 'storeHoliday'])->middleware('permission');
    Route::patch('/holidays/{id}', [AcademicManagementController::class, 'updateHoliday'])->middleware('permission')->whereNumber('id');
    Route::delete('/holidays/{id}', [AcademicManagementController::class, 'destroyHoliday'])->middleware('permission')->whereNumber('id');
    Route::get('/academic-calendar', [AcademicManagementController::class, 'calendar'])->middleware('permission');
});

Route::prefix('api/v1')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/attendance/students', [AttendanceManagementController::class, 'students'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::post('/attendance/students/bulk', [AttendanceManagementController::class, 'bulkStudents'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/students/{id}/summary', [AttendanceManagementController::class, 'studentSummary'])->whereNumber('id')->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/employees', [AttendanceManagementController::class, 'employees'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::post('/attendance/employees/bulk', [AttendanceManagementController::class, 'bulkEmployees'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/corrections', [AttendanceManagementController::class, 'corrections'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::post('/attendance/corrections', [AttendanceManagementController::class, 'requestCorrection'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::post('/attendance/corrections/{id}/approve', [AttendanceManagementController::class, 'approveCorrection'])->whereNumber('id')->middleware(['permission', 'subscription.feature:attendance']);
    Route::post('/attendance/sessions/{id}/submit', [AttendanceManagementController::class, 'submitSession'])->whereNumber('id')->middleware(['permission', 'subscription.feature:attendance']);
    Route::post('/attendance/sessions/{id}/approve', [AttendanceManagementController::class, 'approveSession'])->whereNumber('id')->middleware(['permission', 'subscription.feature:attendance']);
    Route::post('/attendance/sessions/{id}/lock', [AttendanceManagementController::class, 'lockSession'])->whereNumber('id')->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/reports/monthly', [AttendanceManagementController::class, 'monthlyReport'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/reports/daily', [AttendanceManagementController::class, 'dailyReport'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/dashboard', [AttendanceManagementController::class, 'dailyReport'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/reports/yearly', [AttendanceManagementController::class, 'yearlyReport'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/policy', [AttendanceManagementController::class, 'policy'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::put('/attendance/policy', [AttendanceManagementController::class, 'updatePolicy'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/leaves', [AttendanceManagementController::class, 'leaves'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::post('/attendance/leaves', [AttendanceManagementController::class, 'applyLeave'])->middleware(['permission', 'subscription.feature:attendance']);
    Route::post('/attendance/leaves/{id}/review', [AttendanceManagementController::class, 'reviewLeave'])->whereNumber('id')->middleware(['permission', 'subscription.feature:attendance']);
    Route::get('/attendance/notification-logs', [AttendanceManagementController::class, 'notificationLogs'])->middleware(['permission', 'subscription.feature:attendance']);

    Route::get('/students', [StudentManagementController::class, 'index'])->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students', [StudentManagementController::class, 'store'])->middleware(['permission', 'subscription.feature:students', 'subscription.limit:limit.students']);
    Route::get('/students/export', [StudentManagementController::class, 'export'])->middleware(['permission', 'subscription.feature:students', 'throttle:api-sensitive']);
    Route::post('/students/import', [StudentManagementController::class, 'import'])->middleware(['permission', 'subscription.feature:students', 'subscription.limit:limit.students', 'throttle:api-sensitive']);
    Route::post('/students/promotions/preview', [StudentManagementController::class, 'previewPromotion'])->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students/promotions/execute', [StudentManagementController::class, 'executePromotion'])->middleware(['permission', 'subscription.feature:students']);
    Route::get('/students/{id}', [StudentManagementController::class, 'show'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::patch('/students/{id}', [StudentManagementController::class, 'update'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::get('/students/{id}/guardians', [StudentManagementController::class, 'guardians'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students/{id}/guardians', [StudentManagementController::class, 'attachGuardian'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::get('/students/{id}/enrollments', [StudentManagementController::class, 'enrollments'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students/{id}/enrollments', [StudentManagementController::class, 'createEnrollment'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::get('/students/{id}/documents', [StudentManagementController::class, 'documents'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students/{id}/documents', [StudentManagementController::class, 'uploadDocuments'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::get('/students/{id}/documents/{document}', [StudentManagementController::class, 'downloadDocument'])->whereNumber(['id', 'document'])->middleware(['permission', 'subscription.feature:students']);
    Route::get('/students/{id}/id-card', [StudentManagementController::class, 'idCard'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students/{id}/transfer', [StudentManagementController::class, 'transfer'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students/{id}/transfers/{transfer}/approve', [StudentManagementController::class, 'approveTransfer'])->whereNumber(['id', 'transfer'])->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students/{id}/transfers/{transfer}/certificate', [StudentManagementController::class, 'transferCertificate'])->whereNumber(['id', 'transfer'])->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students/{id}/withdraw', [StudentManagementController::class, 'withdraw'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::get('/students/{id}/medical-records', [StudentManagementController::class, 'medical'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);
    Route::post('/students/{id}/medical-records', [StudentManagementController::class, 'updateMedical'])->whereNumber('id')->middleware(['permission', 'subscription.feature:students']);

    Route::get('/admissions/enquiries', [AdmissionManagementController::class, 'enquiries'])->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/enquiries', [AdmissionManagementController::class, 'storeEnquiry'])->middleware(['permission', 'subscription.feature:admissions']);
    Route::get('/admissions/applications', [AdmissionManagementController::class, 'applications'])->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications', [AdmissionManagementController::class, 'storeApplication'])->middleware(['permission', 'subscription.feature:admissions']);
    Route::get('/admissions/applications/{id}', [AdmissionManagementController::class, 'showApplication'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::patch('/admissions/applications/{id}', [AdmissionManagementController::class, 'updateApplication'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/submit', [AdmissionManagementController::class, 'submitApplication'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/approve', [AdmissionManagementController::class, 'approveApplication'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/reject', [AdmissionManagementController::class, 'rejectApplication'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/enroll', [AdmissionManagementController::class, 'enrollApplication'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/cancel', [AdmissionManagementController::class, 'cancelApplication'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/fees', [AdmissionManagementController::class, 'collectFee'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/payment-arrangement', [AdmissionManagementController::class, 'approvePaymentArrangement'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/documents', [AdmissionManagementController::class, 'uploadDocuments'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::get('/admissions/applications/{id}/documents/{document}', [AdmissionManagementController::class, 'downloadDocument'])->whereNumber(['id', 'document'])->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/documents/{document}/review', [AdmissionManagementController::class, 'reviewDocument'])->whereNumber(['id', 'document'])->middleware(['permission', 'subscription.feature:admissions']);
    Route::get('/admissions/applications/{id}/assessments', [AdmissionManagementController::class, 'assessments'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/assessments', [AdmissionManagementController::class, 'createAssessment'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::patch('/admissions/assessments/{assessment}', [AdmissionManagementController::class, 'updateAssessment'])->whereNumber('assessment')->middleware(['permission', 'subscription.feature:admissions']);
    Route::get('/admissions/waiting-list', [AdmissionManagementController::class, 'waitingList'])->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/applications/{id}/waitlist', [AdmissionManagementController::class, 'addToWaitingList'])->whereNumber('id')->middleware(['permission', 'subscription.feature:admissions']);
    Route::post('/admissions/waiting-list/{entry}/offer', [AdmissionManagementController::class, 'offerWaitingList'])->whereNumber('entry')->middleware(['permission', 'subscription.feature:admissions']);
    Route::get('/admissions/form', [AdmissionManagementController::class, 'form'])->middleware(['permission', 'subscription.feature:admissions']);
    Route::patch('/admissions/form', [AdmissionManagementController::class, 'updateForm'])->middleware(['permission', 'subscription.feature:admissions']);
});
