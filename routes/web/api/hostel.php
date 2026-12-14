<?php

use App\Http\Controllers\Api\V1\HostelManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/hostel')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [HostelManagementController::class, 'dashboard']);

    Route::get('/hostels', [HostelManagementController::class, 'hostels']);
    Route::post('/hostels', [HostelManagementController::class, 'storeHostel']);
    Route::patch('/hostels/{id}', [HostelManagementController::class, 'updateHostel'])->whereNumber('id');

    Route::get('/rooms', [HostelManagementController::class, 'rooms']);
    Route::post('/rooms', [HostelManagementController::class, 'storeRoom']);
    Route::patch('/rooms/{id}', [HostelManagementController::class, 'updateRoom'])->whereNumber('id');

    Route::get('/allocations', [HostelManagementController::class, 'allocations']);
    Route::get('/allocations/{id}', [HostelManagementController::class, 'showAllocation'])->whereNumber('id');
    Route::post('/allocations', [HostelManagementController::class, 'storeAllocation']);
    Route::post('/allocations/{id}/transfer', [HostelManagementController::class, 'transferAllocation'])->whereNumber('id');
    Route::post('/allocations/{id}/checkout', [HostelManagementController::class, 'checkoutAllocation'])->whereNumber('id');

    Route::get('/attendance', [HostelManagementController::class, 'attendance']);
    Route::post('/attendance', [HostelManagementController::class, 'markAttendance']);

    Route::get('/mess-menus', [HostelManagementController::class, 'messMenus']);
    Route::post('/mess-menus', [HostelManagementController::class, 'storeMessMenu']);
    Route::patch('/mess-menus/{id}', [HostelManagementController::class, 'updateMessMenu'])->whereNumber('id');

    Route::get('/complaints', [HostelManagementController::class, 'complaints']);
    Route::post('/complaints', [HostelManagementController::class, 'storeComplaint']);
    Route::post('/complaints/{id}/resolve', [HostelManagementController::class, 'resolveComplaint'])->whereNumber('id');
    Route::patch('/complaints/{id}', [HostelManagementController::class, 'updateComplaintStatus'])->whereNumber('id');

    Route::get('/leave-requests', [HostelManagementController::class, 'leaveRequests']);
    Route::post('/leave-requests', [HostelManagementController::class, 'storeLeaveRequest']);
    Route::post('/leave-requests/{id}/approve', [HostelManagementController::class, 'approveLeaveRequest'])->whereNumber('id');
    Route::post('/leave-requests/{id}/reject', [HostelManagementController::class, 'rejectLeaveRequest'])->whereNumber('id');
});
