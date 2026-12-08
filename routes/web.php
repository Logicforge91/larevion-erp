<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AcademicController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\SchoolAdminController;
use App\Http\Controllers\SchoolManagementController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\UiKitController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::get('/ui-kit', [UiKitController::class, 'index'])->name('ui-kit');
Route::get('/schools', [SchoolManagementController::class, 'index'])->name('schools.index');
Route::get('/vendor', [VendorController::class, 'index'])->name('vendor.dashboard');
Route::get('/vendor/{screen}', [VendorController::class, 'show'])
    ->whereIn('screen', VendorController::screens())
    ->name('vendor.screen');
Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.home');
Route::get('/marketplace/{screen}', [MarketplaceController::class, 'show'])
    ->whereIn('screen', MarketplaceController::screens())
    ->name('marketplace.screen');
Route::get('/parent-portal', [PortalController::class, 'parent'])->name('parent.portal');
Route::get('/parent-portal/{screen}', [PortalController::class, 'parentScreen'])
    ->whereIn('screen', PortalController::parentScreens())
    ->name('parent.screen');
Route::get('/student-portal', [PortalController::class, 'student'])->name('student.portal');
Route::get('/student-portal/{screen}', [PortalController::class, 'studentScreen'])
    ->whereIn('screen', PortalController::studentScreens())
    ->name('student.screen');
Route::get('/teacher-portal', [PortalController::class, 'teacher'])->name('teacher.portal');
Route::get('/teacher-portal/{screen}', [PortalController::class, 'teacherScreen'])
    ->whereIn('screen', PortalController::teacherScreens())
    ->name('teacher.screen');
Route::get('/school-admin', [SchoolAdminController::class, 'index'])->name('school-admin.dashboard');
Route::get('/school-admin/admissions', [AdmissionController::class, 'index'])->name('school-admin.admissions.index');
Route::get('/school-admin/admissions/create', [AdmissionController::class, 'create'])->name('school-admin.admissions.create');
Route::get('/school-admin/admissions/enquiries/create', [AdmissionController::class, 'createEnquiry'])->name('school-admin.admissions.enquiries.create');
Route::get('/school-admin/admissions/applications/{application}', [AdmissionController::class, 'details'])->name('school-admin.admissions.details');
Route::get('/school-admin/admissions/receipts/{application}', [AdmissionController::class, 'receipt'])->name('school-admin.admissions.receipt');
Route::get('/school-admin/admissions/{screen}', [AdmissionController::class, 'show'])->whereIn('screen', [
    'enquiries', 'applications', 'approvals', 'waiting-list',
])->name('school-admin.admissions.screen');
Route::get('/school-admin/students', [StudentController::class, 'index'])->name('school-admin.students.index');
Route::get('/school-admin/students/create', [StudentController::class, 'create'])->name('school-admin.students.create');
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
Route::get('/school-admin/examinations', [ExaminationController::class, 'index'])->name('school-admin.examinations.index');
Route::get('/school-admin/examinations/{screen}', [ExaminationController::class, 'show'])->whereIn('screen', [
    'dashboard', 'create', 'timetable', 'marks', 'grades', 'verification', 'publishing', 'report-card', 'performance',
])->name('school-admin.examinations.screen');
Route::get('/school-admin/finance', [FinanceController::class, 'index'])->name('school-admin.finance.index');
Route::get('/school-admin/finance/{screen}', [FinanceController::class, 'show'])->whereIn('screen', [
    'dashboard', 'categories', 'structure', 'collection', 'invoice', 'receipt', 'outstanding', 'refunds', 'scholarships',
    'income', 'expenses', 'accounts', 'reconciliation', 'reports',
])->name('school-admin.finance.screen');
Route::get('/school-admin/modules/{module}', [OperationsController::class, 'index'])
    ->whereIn('module', OperationsController::modules())
    ->name('school-admin.operations.index');
Route::get('/school-admin/modules/{module}/{screen}', [OperationsController::class, 'show'])
    ->whereIn('module', OperationsController::modules())
    ->where('screen', '[a-z0-9-]+')
    ->name('school-admin.operations.screen');

Route::redirect('/super-admin/schools', '/schools')->name('super-admin.schools');

Route::get('/super-admin/{module}', [SuperAdminController::class, 'show'])->whereIn('module', [
    'create-school', 'school-details', 'school-approvals', 'plans', 'subscriptions', 'transactions',
    'vendors', 'commissions', 'settlements', 'support-tickets', 'audit-logs', 'settings',
])->name('super-admin.module');
