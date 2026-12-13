<?php

use App\Http\Controllers\TransportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,transport_manager,super_admin,principal,accountant,hr', 'subscription.module', 'module.permission:transport'])->group(function (): void {
    Route::post('/workspace/modules/transport/vehicles', [TransportController::class, 'storeVehicle'])
        ->middleware('permission:transport.create')->name('school-admin.transport.vehicles.store');
    Route::patch('/workspace/modules/transport/vehicles/{vehicle}', [TransportController::class, 'updateVehicle'])
        ->whereNumber('vehicle')->middleware('permission:transport.update')->name('school-admin.transport.vehicles.update');
    Route::delete('/workspace/modules/transport/vehicles/{vehicle}', [TransportController::class, 'destroyVehicle'])
        ->whereNumber('vehicle')->middleware('permission:transport.delete')->name('school-admin.transport.vehicles.destroy');

    Route::post('/workspace/modules/transport/drivers', [TransportController::class, 'storeDriver'])
        ->middleware('permission:transport.create')->name('school-admin.transport.drivers.store');
    Route::patch('/workspace/modules/transport/drivers/{driver}', [TransportController::class, 'updateDriver'])
        ->whereNumber('driver')->middleware('permission:transport.update')->name('school-admin.transport.drivers.update');
    Route::delete('/workspace/modules/transport/drivers/{driver}', [TransportController::class, 'destroyDriver'])
        ->whereNumber('driver')->middleware('permission:transport.delete')->name('school-admin.transport.drivers.destroy');

    Route::post('/workspace/modules/transport/routes', [TransportController::class, 'storeRoute'])
        ->middleware('permission:transport.create')->name('school-admin.transport.routes.store');
    Route::patch('/workspace/modules/transport/routes/{route}', [TransportController::class, 'updateRoute'])
        ->whereNumber('route')->middleware('permission:transport.update')->name('school-admin.transport.routes.update');
    Route::post('/workspace/modules/transport/routes/{route}/assign', [TransportController::class, 'assignRoute'])
        ->whereNumber('route')->middleware('permission:transport.update')->name('school-admin.transport.routes.assign');
    Route::delete('/workspace/modules/transport/routes/{route}', [TransportController::class, 'destroyRoute'])
        ->whereNumber('route')->middleware('permission:transport.delete')->name('school-admin.transport.routes.destroy');

    Route::post('/workspace/modules/transport/routes/{route}/stops', [TransportController::class, 'storeStop'])
        ->whereNumber('route')->middleware('permission:transport.create')->name('school-admin.transport.stops.store');
    Route::patch('/workspace/modules/transport/stops/{stop}', [TransportController::class, 'updateStop'])
        ->whereNumber('stop')->middleware('permission:transport.update')->name('school-admin.transport.stops.update');
    Route::delete('/workspace/modules/transport/stops/{stop}', [TransportController::class, 'destroyStop'])
        ->whereNumber('stop')->middleware('permission:transport.delete')->name('school-admin.transport.stops.destroy');

    Route::post('/workspace/modules/transport/allocations', [TransportController::class, 'storeAllocation'])
        ->middleware('permission:transport.create')->name('school-admin.transport.allocations.store');
    Route::patch('/workspace/modules/transport/allocations/{allocation}', [TransportController::class, 'updateAllocation'])
        ->whereNumber('allocation')->middleware('permission:transport.update')->name('school-admin.transport.allocations.update');
    Route::post('/workspace/modules/transport/allocations/{allocation}/cancel', [TransportController::class, 'cancelAllocation'])
        ->whereNumber('allocation')->middleware('permission:transport.update')->name('school-admin.transport.allocations.cancel');

    Route::post('/workspace/modules/transport/maintenance', [TransportController::class, 'storeMaintenance'])
        ->middleware('permission:transport.create')->name('school-admin.transport.maintenance.store');
    Route::patch('/workspace/modules/transport/maintenance/{maintenance}', [TransportController::class, 'updateMaintenance'])
        ->whereNumber('maintenance')->middleware('permission:transport.update')->name('school-admin.transport.maintenance.update');
});
