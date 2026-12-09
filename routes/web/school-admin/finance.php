<?php

use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,accountant'])->group(function (): void {
    Route::get('/school-admin/finance', [FinanceController::class, 'index'])->name('school-admin.finance.index');
    Route::get('/school-admin/finance/{screen}', [FinanceController::class, 'show'])->whereIn('screen', [
        'dashboard', 'categories', 'structure', 'collection', 'invoice', 'receipt', 'outstanding', 'refunds', 'scholarships',
        'income', 'expenses', 'accounts', 'reconciliation', 'reports',
    ])->name('school-admin.finance.screen');
});
