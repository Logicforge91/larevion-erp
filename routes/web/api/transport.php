<?php

use App\Http\Controllers\Api\V1\TransportManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/transport')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [TransportManagementController::class, 'dashboard'])->middleware('permission');
    Route::get('/tracking', [TransportManagementController::class, 'tracking'])->middleware('permission');

    Route::get('/vehicles', [TransportManagementController::class, 'vehicles'])->middleware('permission');
    Route::post('/vehicles', [TransportManagementController::class, 'storeVehicle'])->middleware('permission');
    Route::patch('/vehicles/{id}', [TransportManagementController::class, 'updateVehicle'])->whereNumber('id')->middleware('permission');
    Route::delete('/vehicles/{id}', [TransportManagementController::class, 'destroyVehicle'])->whereNumber('id')->middleware('permission');

    Route::get('/drivers', [TransportManagementController::class, 'drivers'])->middleware('permission');
    Route::post('/drivers', [TransportManagementController::class, 'storeDriver'])->middleware('permission');
    Route::patch('/drivers/{id}', [TransportManagementController::class, 'updateDriver'])->whereNumber('id')->middleware('permission');
    Route::delete('/drivers/{id}', [TransportManagementController::class, 'destroyDriver'])->whereNumber('id')->middleware('permission');

    Route::get('/routes', [TransportManagementController::class, 'routes'])->middleware('permission');
    Route::post('/routes', [TransportManagementController::class, 'storeRoute'])->middleware('permission');
    Route::patch('/routes/{id}', [TransportManagementController::class, 'updateRoute'])->whereNumber('id')->middleware('permission');
    Route::post('/routes/{id}/assign', [TransportManagementController::class, 'assignRoute'])->whereNumber('id')->middleware('permission');
    Route::delete('/routes/{id}', [TransportManagementController::class, 'destroyRoute'])->whereNumber('id')->middleware('permission');

    Route::get('/routes/{id}/stops', [TransportManagementController::class, 'stops'])->whereNumber('id')->middleware('permission');
    Route::post('/routes/{id}/stops', [TransportManagementController::class, 'storeStop'])->whereNumber('id')->middleware('permission');
    Route::patch('/stops/{id}', [TransportManagementController::class, 'updateStop'])->whereNumber('id')->middleware('permission');
    Route::delete('/stops/{id}', [TransportManagementController::class, 'destroyStop'])->whereNumber('id')->middleware('permission');

    Route::get('/allocations', [TransportManagementController::class, 'allocations'])->middleware('permission');
    Route::post('/allocations', [TransportManagementController::class, 'storeAllocation'])->middleware('permission');
    Route::patch('/allocations/{id}', [TransportManagementController::class, 'updateAllocation'])->whereNumber('id')->middleware('permission');
    Route::post('/allocations/{id}/cancel', [TransportManagementController::class, 'cancelAllocation'])->whereNumber('id')->middleware('permission');

    Route::get('/maintenance', [TransportManagementController::class, 'maintenance'])->middleware('permission');
    Route::post('/maintenance', [TransportManagementController::class, 'storeMaintenance'])->middleware('permission');
    Route::patch('/maintenance/{id}', [TransportManagementController::class, 'updateMaintenance'])->whereNumber('id')->middleware('permission');
});
