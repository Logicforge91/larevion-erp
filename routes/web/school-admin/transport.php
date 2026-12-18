<?php

use App\Http\Controllers\Transport\AllocationController;
use App\Http\Controllers\Transport\MaintenanceController;
use App\Http\Controllers\Transport\RouteController;
use App\Http\Controllers\Transport\VehicleController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,transport_manager,super_admin,principal,accountant,hr', 'subscription.module', 'module.permission:transport'])->group(function (): void {
    Route::post('/transport/vehicles', [VehicleController::class, 'store'])
        ->middleware('permission')->name('school-admin.transport.vehicles.store');
    Route::patch('/transport/vehicles/{vehicle}', [VehicleController::class, 'update'])
        ->whereNumber('vehicle')->middleware('permission')->name('school-admin.transport.vehicles.update');
    Route::delete('/transport/vehicles/{vehicle}', [VehicleController::class, 'destroy'])
        ->whereNumber('vehicle')->middleware('permission')->name('school-admin.transport.vehicles.destroy');

    Route::post('/transport/drivers', [VehicleController::class, 'storeDriver'])
        ->middleware('permission')->name('school-admin.transport.drivers.store');
    Route::patch('/transport/drivers/{driver}', [VehicleController::class, 'updateDriver'])
        ->whereNumber('driver')->middleware('permission')->name('school-admin.transport.drivers.update');
    Route::delete('/transport/drivers/{driver}', [VehicleController::class, 'destroyDriver'])
        ->whereNumber('driver')->middleware('permission')->name('school-admin.transport.drivers.destroy');

    Route::post('/transport/routes', [RouteController::class, 'store'])
        ->middleware('permission')->name('school-admin.transport.routes.store');
    Route::patch('/transport/routes/{route}', [RouteController::class, 'update'])
        ->whereNumber('route')->middleware('permission')->name('school-admin.transport.routes.update');
    Route::post('/transport/routes/{route}/assign', [RouteController::class, 'assign'])
        ->whereNumber('route')->middleware('permission')->name('school-admin.transport.routes.assign');
    Route::delete('/transport/routes/{route}', [RouteController::class, 'destroy'])
        ->whereNumber('route')->middleware('permission')->name('school-admin.transport.routes.destroy');

    Route::post('/transport/routes/{route}/stops', [RouteController::class, 'storeStop'])
        ->whereNumber('route')->middleware('permission')->name('school-admin.transport.stops.store');
    Route::patch('/transport/stops/{stop}', [RouteController::class, 'updateStop'])
        ->whereNumber('stop')->middleware('permission')->name('school-admin.transport.stops.update');
    Route::delete('/transport/stops/{stop}', [RouteController::class, 'destroyStop'])
        ->whereNumber('stop')->middleware('permission')->name('school-admin.transport.stops.destroy');

    Route::post('/transport/allocations', [AllocationController::class, 'store'])
        ->middleware('permission')->name('school-admin.transport.allocations.store');
    Route::patch('/transport/allocations/{allocation}', [AllocationController::class, 'update'])
        ->whereNumber('allocation')->middleware('permission')->name('school-admin.transport.allocations.update');
    Route::post('/transport/allocations/{allocation}/cancel', [AllocationController::class, 'cancel'])
        ->whereNumber('allocation')->middleware('permission')->name('school-admin.transport.allocations.cancel');

    Route::post('/transport/maintenance', [MaintenanceController::class, 'store'])
        ->middleware('permission')->name('school-admin.transport.maintenance.store');
    Route::patch('/transport/maintenance/{maintenance}', [MaintenanceController::class, 'update'])
        ->whereNumber('maintenance')->middleware('permission')->name('school-admin.transport.maintenance.update');
});
