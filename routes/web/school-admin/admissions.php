<?php

use App\Http\Controllers\AdmissionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,principal'])->group(function (): void {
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
});
