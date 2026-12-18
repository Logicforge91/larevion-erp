<?php

use App\Http\Controllers\Api\V1\BackgroundTaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/v1/background-tasks')->middleware(['auth.token', 'auth', 'tenant.resolve', 'tenant.member'])->group(function (): void {
    Route::get('/', [BackgroundTaskController::class, 'index'])->name('api.v1.background-tasks.index');
    Route::get('/{task}', [BackgroundTaskController::class, 'show'])->whereUuid('task')->name('api.v1.background-tasks.show');
    Route::get('/{task}/download', [BackgroundTaskController::class, 'download'])->whereUuid('task')->name('api.v1.background-tasks.download');
});
