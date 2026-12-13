<?php

use App\Http\Controllers\Api\V1\HostelManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/hostel')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [HostelManagementController::class, 'dashboard'])->middleware('permission:hostel.view');

    Route::get('/hostels', [HostelManagementController::class, 'hostels'])->middleware('permission:hostel.view');
    Route::post('/hostels', [HostelManagementController::class, 'storeHostel'])->middleware('permission:hostel.create');
    Route::patch('/hostels/{id}', [HostelManagementController::class, 'updateHostel'])->whereNumber('id')->middleware('permission:hostel.update');

    Route::get('/rooms', [HostelManagementController::class, 'rooms'])->middleware('permission:hostel.view');
    Route::post('/rooms', [HostelManagementController::class, 'storeRoom'])->middleware('permission:hostel.create');
    Route::patch('/rooms/{id}', [HostelManagementController::class, 'updateRoom'])->whereNumber('id')->middleware('permission:hostel.update');

    Route::get('/allocations', [HostelManagementController::class, 'allocations'])->middleware('permission:hostel.view');
    Route::get('/allocations/{id}', [HostelManagementController::class, 'showAllocation'])->whereNumber('id')->middleware('permission:hostel.view');
    Route::post('/allocations', [HostelManagementController::class, 'storeAllocation'])->middleware('permission:hostel.create');
    Route::post('/allocations/{id}/transfer', [HostelManagementController::class, 'transferAllocation'])->whereNumber('id')->middleware('permission:hostel.update');
    Route::post('/allocations/{id}/checkout', [HostelManagementController::class, 'checkoutAllocation'])->whereNumber('id')->middleware('permission:hostel.update');

    Route::get('/attendance', [HostelManagementController::class, 'attendance'])->middleware('permission:hostel.view');
    Route::post('/attendance', [HostelManagementController::class, 'markAttendance'])->middleware('permission:hostel.create');

    Route::get('/mess-menus', [HostelManagementController::class, 'messMenus'])->middleware('permission:hostel.view');
    Route::post('/mess-menus', [HostelManagementController::class, 'storeMessMenu'])->middleware('permission:hostel.create');
    Route::patch('/mess-menus/{id}', [HostelManagementController::class, 'updateMessMenu'])->whereNumber('id')->middleware('permission:hostel.update');

    Route::get('/complaints', [HostelManagementController::class, 'complaints'])->middleware('permission:hostel.view');
    Route::post('/complaints', [HostelManagementController::class, 'storeComplaint'])->middleware('permission:hostel.create');
    Route::post('/complaints/{id}/resolve', [HostelManagementController::class, 'resolveComplaint'])->whereNumber('id')->middleware('permission:hostel.update');
    Route::patch('/complaints/{id}', [HostelManagementController::class, 'updateComplaintStatus'])->whereNumber('id')->middleware('permission:hostel.update');

    Route::get('/leave-requests', [HostelManagementController::class, 'leaveRequests'])->middleware('permission:hostel.view');
    Route::post('/leave-requests', [HostelManagementController::class, 'storeLeaveRequest'])->middleware('permission:hostel.create');
    Route::post('/leave-requests/{id}/approve', [HostelManagementController::class, 'approveLeaveRequest'])->whereNumber('id')->middleware('permission:hostel.update');
    Route::post('/leave-requests/{id}/reject', [HostelManagementController::class, 'rejectLeaveRequest'])->whereNumber('id')->middleware('permission:hostel.update');
});
