<?php

use App\Http\Controllers\ImportCenterController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,school_owner,librarian,transport_manager,super_admin,principal,accountant,hr'])->group(function (): void {
    Route::get('/import-center', [ImportCenterController::class, 'index'])->name('import-center.index');
    Route::post('/import-center/preview', [ImportCenterController::class, 'preview'])->name('import-center.preview');
    Route::post('/import-center/{batch}/process', [ImportCenterController::class, 'process'])->whereUuid('batch')->name('import-center.process');
    Route::delete('/import-center/{batch}', [ImportCenterController::class, 'destroy'])->whereUuid('batch')->name('import-center.destroy');
});
