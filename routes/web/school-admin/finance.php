<?php

use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'tenant.resolve', 'tenant.member', 'role:school_admin,super_admin,accountant', 'permission:finance.view', 'module.permission:finance', 'subscription.feature:finance'])->group(function (): void {
    Route::get('/workspace/modules/finance', [FinanceController::class, 'index'])->name('school-admin.finance.index');
    Route::get('/workspace/modules/finance/{screen}', [FinanceController::class, 'show'])->whereIn('screen', [
        'dashboard', 'categories', 'structure', 'collection', 'invoice', 'receipt', 'outstanding', 'refunds', 'scholarships',
        'income', 'expenses', 'accounts', 'reconciliation', 'reports',
    ])->name('school-admin.finance.screen');
});
