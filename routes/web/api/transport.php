<?php

use App\Http\Controllers\Api\V1\Transport\AllocationController;
use App\Http\Controllers\Api\V1\Transport\MaintenanceController;
use App\Http\Controllers\Api\V1\Transport\OverviewController;
use App\Http\Controllers\Api\V1\Transport\RouteController;
use App\Http\Controllers\Api\V1\Transport\VehicleController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/transport')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member', 'permission'])->group(function (): void {
    Route::get('/dashboard', [OverviewController::class, 'dashboard']);
    Route::get('/tracking', [OverviewController::class, 'tracking']);

    Route::get('/vehicles', [VehicleController::class, 'index']);
    Route::post('/vehicles', [VehicleController::class, 'store']);
    Route::patch('/vehicles/{id}', [VehicleController::class, 'update'])->whereNumber('id');
    Route::delete('/vehicles/{id}', [VehicleController::class, 'destroy'])->whereNumber('id');

    Route::get('/drivers', [VehicleController::class, 'drivers']);
    Route::post('/drivers', [VehicleController::class, 'storeDriver']);
    Route::patch('/drivers/{id}', [VehicleController::class, 'updateDriver'])->whereNumber('id');
    Route::delete('/drivers/{id}', [VehicleController::class, 'destroyDriver'])->whereNumber('id');

    Route::get('/routes', [RouteController::class, 'index']);
    Route::post('/routes', [RouteController::class, 'store']);
    Route::patch('/routes/{id}', [RouteController::class, 'update'])->whereNumber('id');
    Route::post('/routes/{id}/assign', [RouteController::class, 'assign'])->whereNumber('id');
    Route::delete('/routes/{id}', [RouteController::class, 'destroy'])->whereNumber('id');

    Route::get('/routes/{id}/stops', [RouteController::class, 'stops'])->whereNumber('id');
    Route::post('/routes/{id}/stops', [RouteController::class, 'storeStop'])->whereNumber('id');
    Route::patch('/stops/{id}', [RouteController::class, 'updateStop'])->whereNumber('id');
    Route::delete('/stops/{id}', [RouteController::class, 'destroyStop'])->whereNumber('id');

    Route::get('/allocations', [AllocationController::class, 'index']);
    Route::post('/allocations', [AllocationController::class, 'store']);
    Route::patch('/allocations/{id}', [AllocationController::class, 'update'])->whereNumber('id');
    Route::post('/allocations/{id}/cancel', [AllocationController::class, 'cancel'])->whereNumber('id');

    Route::get('/maintenance', [MaintenanceController::class, 'index']);
    Route::post('/maintenance', [MaintenanceController::class, 'store']);
    Route::patch('/maintenance/{id}', [MaintenanceController::class, 'update'])->whereNumber('id');
});
