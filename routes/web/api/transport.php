<?php

use App\Http\Controllers\Api\V1\TransportManagementController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/transport')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/dashboard', [TransportManagementController::class, 'dashboard'])->middleware('permission:transport.view');
    Route::get('/tracking', [TransportManagementController::class, 'tracking'])->middleware('permission:transport.view');

    Route::get('/vehicles', [TransportManagementController::class, 'vehicles'])->middleware('permission:transport.view');
    Route::post('/vehicles', [TransportManagementController::class, 'storeVehicle'])->middleware('permission:transport.create');
    Route::patch('/vehicles/{id}', [TransportManagementController::class, 'updateVehicle'])->whereNumber('id')->middleware('permission:transport.update');
    Route::delete('/vehicles/{id}', [TransportManagementController::class, 'destroyVehicle'])->whereNumber('id')->middleware('permission:transport.delete');

    Route::get('/drivers', [TransportManagementController::class, 'drivers'])->middleware('permission:transport.view');
    Route::post('/drivers', [TransportManagementController::class, 'storeDriver'])->middleware('permission:transport.create');
    Route::patch('/drivers/{id}', [TransportManagementController::class, 'updateDriver'])->whereNumber('id')->middleware('permission:transport.update');
    Route::delete('/drivers/{id}', [TransportManagementController::class, 'destroyDriver'])->whereNumber('id')->middleware('permission:transport.delete');

    Route::get('/routes', [TransportManagementController::class, 'routes'])->middleware('permission:transport.view');
    Route::post('/routes', [TransportManagementController::class, 'storeRoute'])->middleware('permission:transport.create');
    Route::patch('/routes/{id}', [TransportManagementController::class, 'updateRoute'])->whereNumber('id')->middleware('permission:transport.update');
    Route::post('/routes/{id}/assign', [TransportManagementController::class, 'assignRoute'])->whereNumber('id')->middleware('permission:transport.update');
    Route::delete('/routes/{id}', [TransportManagementController::class, 'destroyRoute'])->whereNumber('id')->middleware('permission:transport.delete');

    Route::get('/routes/{id}/stops', [TransportManagementController::class, 'stops'])->whereNumber('id')->middleware('permission:transport.view');
    Route::post('/routes/{id}/stops', [TransportManagementController::class, 'storeStop'])->whereNumber('id')->middleware('permission:transport.create');
    Route::patch('/stops/{id}', [TransportManagementController::class, 'updateStop'])->whereNumber('id')->middleware('permission:transport.update');
    Route::delete('/stops/{id}', [TransportManagementController::class, 'destroyStop'])->whereNumber('id')->middleware('permission:transport.delete');

    Route::get('/allocations', [TransportManagementController::class, 'allocations'])->middleware('permission:transport.view');
    Route::post('/allocations', [TransportManagementController::class, 'storeAllocation'])->middleware('permission:transport.create');
    Route::patch('/allocations/{id}', [TransportManagementController::class, 'updateAllocation'])->whereNumber('id')->middleware('permission:transport.update');
    Route::post('/allocations/{id}/cancel', [TransportManagementController::class, 'cancelAllocation'])->whereNumber('id')->middleware('permission:transport.update');

    Route::get('/maintenance', [TransportManagementController::class, 'maintenance'])->middleware('permission:transport.view');
    Route::post('/maintenance', [TransportManagementController::class, 'storeMaintenance'])->middleware('permission:transport.create');
    Route::patch('/maintenance/{id}', [TransportManagementController::class, 'updateMaintenance'])->whereNumber('id')->middleware('permission:transport.update');
});
