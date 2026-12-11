<?php

use App\Http\Controllers\AdmissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal', 'permission:admissions.view', 'module.permission:admissions', 'subscription.feature:admissions'])->group(function (): void {
    Route::get('/workspace/modules/admissions', [AdmissionController::class, 'index'])->name('school-admin.admissions.index');
    Route::get('/workspace/modules/admissions/create', [AdmissionController::class, 'create'])->name('school-admin.admissions.create');
    Route::post('/workspace/modules/admissions/applications', [AdmissionController::class, 'storeApplication'])->middleware('permission:admissions.create')->name('school-admin.admissions.applications.store');
    Route::post('/workspace/modules/admissions/applications/{application}/approve', [AdmissionController::class, 'approveApplication'])->middleware('permission:admissions.approve')->name('school-admin.admissions.approve');
    Route::post('/workspace/modules/admissions/applications/{application}/reject', [AdmissionController::class, 'rejectApplication'])->middleware('permission:admissions.approve')->name('school-admin.admissions.reject');
    Route::get('/workspace/modules/admissions/enquiries/create', [AdmissionController::class, 'createEnquiry'])->name('school-admin.admissions.enquiries.create');
    Route::post('/workspace/modules/admissions/enquiries', [AdmissionController::class, 'storeEnquiry'])->middleware('permission:admissions.create')->name('school-admin.admissions.enquiries.store');
    Route::get('/workspace/modules/admissions/applications/{application}', [AdmissionController::class, 'details'])->name('school-admin.admissions.details');
    Route::get('/workspace/modules/admissions/receipts/{application}', [AdmissionController::class, 'receipt'])->name('school-admin.admissions.receipt');
    Route::get('/workspace/modules/admissions/{screen}', [AdmissionController::class, 'show'])->whereIn('screen', [
        'enquiries', 'applications', 'approvals', 'waiting-list',
    ])->name('school-admin.admissions.screen');
});
