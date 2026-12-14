<?php

use App\Http\Controllers\Api\V1\TransportManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/transport')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [TransportManagementController::class, 'dashboard']);
    Route::get('/tracking', [TransportManagementController::class, 'tracking']);

    Route::get('/vehicles', [TransportManagementController::class, 'vehicles']);
    Route::post('/vehicles', [TransportManagementController::class, 'storeVehicle']);
    Route::patch('/vehicles/{id}', [TransportManagementController::class, 'updateVehicle'])->whereNumber('id');
    Route::delete('/vehicles/{id}', [TransportManagementController::class, 'destroyVehicle'])->whereNumber('id');

    Route::get('/drivers', [TransportManagementController::class, 'drivers']);
    Route::post('/drivers', [TransportManagementController::class, 'storeDriver']);
    Route::patch('/drivers/{id}', [TransportManagementController::class, 'updateDriver'])->whereNumber('id');
    Route::delete('/drivers/{id}', [TransportManagementController::class, 'destroyDriver'])->whereNumber('id');

    Route::get('/routes', [TransportManagementController::class, 'routes']);
    Route::post('/routes', [TransportManagementController::class, 'storeRoute']);
    Route::patch('/routes/{id}', [TransportManagementController::class, 'updateRoute'])->whereNumber('id');
    Route::post('/routes/{id}/assign', [TransportManagementController::class, 'assignRoute'])->whereNumber('id');
    Route::delete('/routes/{id}', [TransportManagementController::class, 'destroyRoute'])->whereNumber('id');

    Route::get('/routes/{id}/stops', [TransportManagementController::class, 'stops'])->whereNumber('id');
    Route::post('/routes/{id}/stops', [TransportManagementController::class, 'storeStop'])->whereNumber('id');
    Route::patch('/stops/{id}', [TransportManagementController::class, 'updateStop'])->whereNumber('id');
    Route::delete('/stops/{id}', [TransportManagementController::class, 'destroyStop'])->whereNumber('id');

    Route::get('/allocations', [TransportManagementController::class, 'allocations']);
    Route::post('/allocations', [TransportManagementController::class, 'storeAllocation']);
    Route::patch('/allocations/{id}', [TransportManagementController::class, 'updateAllocation'])->whereNumber('id');
    Route::post('/allocations/{id}/cancel', [TransportManagementController::class, 'cancelAllocation'])->whereNumber('id');

    Route::get('/maintenance', [TransportManagementController::class, 'maintenance']);
    Route::post('/maintenance', [TransportManagementController::class, 'storeMaintenance']);
    Route::patch('/maintenance/{id}', [TransportManagementController::class, 'updateMaintenance'])->whereNumber('id');
});
