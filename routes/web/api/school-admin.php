<?php

use App\Http\Controllers\Api\SchoolAdmin\AcademicController as ApiAcademicController;
use App\Http\Controllers\Api\SchoolAdmin\AccountingController as ApiAccountingController;
use App\Http\Controllers\Api\SchoolAdmin\AdmissionController as ApiAdmissionController;
use App\Http\Controllers\Api\SchoolAdmin\AdmissionEnquiryController as ApiAdmissionEnquiryController;
use App\Http\Controllers\Api\SchoolAdmin\AttendanceController as ApiAttendanceController;
use App\Http\Controllers\Api\SchoolAdmin\FeeManagementController as ApiFeeManagementController;
use App\Http\Controllers\Api\SchoolAdmin\FinanceController as ApiFinanceController;
use App\Http\Controllers\Api\SchoolAdmin\PaymentController as ApiPaymentController;
use App\Http\Controllers\Api\SchoolAdmin\ReportController as ApiReportController;
use App\Http\Controllers\Api\SchoolAdmin\SettingsController as ApiSettingsController;
use App\Http\Controllers\Api\SchoolAdmin\StudentController as ApiStudentController;
use App\Http\Middleware\EnsureSchoolAccess;
use App\Services\SchoolAdmin\ReportService;
use Illuminate\Support\Facades\Route;

Route::prefix('/api/v1/schools/{school}')->whereNumber('school')->middleware(['auth.token', 'auth', EnsureSchoolAccess::class])->group(function (): void {
    Route::apiResource('students', ApiStudentController::class)->names('api.students')
        ->middleware('subscription.feature:students')
        ->middlewareFor(['index', 'show'], 'permission:students.view')
        ->middlewareFor('store', ['permission:students.create', 'subscription.limit:limit.students'])
        ->middlewareFor('update', 'permission:students.update')
        ->middlewareFor('destroy', 'permission:students.archive');

    Route::apiResource('admission-applications', ApiAdmissionController::class)
        ->except(['destroy'])
        ->parameters(['admission-applications' => 'application'])
        ->names('api.admission-applications')
        ->middlewareFor(['index', 'show'], 'permission:admissions.view')
        ->middlewareFor('store', 'permission:admissions.create')
        ->middlewareFor('update', 'permission:admissions.approve')
        ->middleware('subscription.feature:admissions');
    Route::post('admission-applications/{application}/decision', [ApiAdmissionController::class, 'decide'])->middleware(['permission:admissions.approve', 'subscription.feature:admissions'])->name('api.admission-applications.decision');
    Route::post('admission-applications/{application}/payment-arrangement', [ApiAdmissionController::class, 'approvePaymentArrangement'])->middleware(['permission:admissions.approve', 'subscription.feature:admissions'])->name('api.admission-applications.payment-arrangement');
    Route::apiResource('admission-enquiries', ApiAdmissionEnquiryController::class)
        ->parameters(['admission-enquiries' => 'enquiry'])
        ->names('api.admission-enquiries')
        ->middlewareFor(['index', 'show'], 'permission:admissions.view')
        ->middlewareFor('store', 'permission:admissions.create')
        ->middlewareFor(['update', 'destroy'], 'permission:admissions.approve')
        ->middleware('subscription.feature:admissions');

    Route::get('academic/years', [ApiAcademicController::class, 'years'])->middleware('permission:academics.view')->name('api.academic.years');
    Route::get('academic/terms', [ApiAcademicController::class, 'terms'])->middleware('permission:academics.view')->name('api.academic.terms');
    Route::get('academic/classes', [ApiAcademicController::class, 'classes'])->middleware('permission:academics.view')->name('api.academic.classes');
    Route::post('academic/classes', [ApiAcademicController::class, 'storeClass'])->middleware('permission:academics.create')->name('api.academic.classes.store');
    Route::get('academic/sections', [ApiAcademicController::class, 'sections'])->middleware('permission:academics.view')->name('api.academic.sections');
    Route::get('academic/subjects', [ApiAcademicController::class, 'subjects'])->middleware('permission:academics.view')->name('api.academic.subjects');
    Route::post('academic/subjects', [ApiAcademicController::class, 'storeSubject'])->middleware('permission:academics.create')->name('api.academic.subjects.store');
    Route::get('academic/allocations', [ApiAcademicController::class, 'allocations'])->middleware('permission:academics.view')->name('api.academic.allocations');
    Route::post('academic/allocations', [ApiAcademicController::class, 'storeAllocation'])->middleware('permission:academics.create')->name('api.academic.allocations.store');

    Route::get('attendance', [ApiAttendanceController::class, 'index'])->middleware(['permission:attendance.view', 'subscription.feature:attendance'])->name('api.attendance.index');
    Route::post('attendance', [ApiAttendanceController::class, 'store'])->middleware(['permission:attendance.create', 'subscription.feature:attendance'])->name('api.attendance.store');
    Route::post('attendance/{attendance}/submit', [ApiAttendanceController::class, 'submit'])->middleware(['permission:attendance.correct', 'subscription.feature:attendance'])->whereNumber('attendance')->name('api.attendance.submit');
    Route::post('attendance/{attendance}/approve', [ApiAttendanceController::class, 'approve'])->middleware(['permission:attendance.approve', 'subscription.feature:attendance'])->whereNumber('attendance')->name('api.attendance.approve');
    Route::delete('attendance/{attendance}', [ApiAttendanceController::class, 'destroy'])->middleware(['permission:attendance.correct', 'subscription.feature:attendance'])->whereNumber('attendance')->name('api.attendance.destroy');

    Route::prefix('finance')->middleware('subscription.feature:finance')->group(function (): void {
        Route::get('account-groups', [ApiAccountingController::class, 'accountGroups'])->middleware('permission:finance.view')->name('api.finance.account-groups.index');
        Route::post('account-groups', [ApiAccountingController::class, 'storeAccountGroup'])->middleware('permission:finance.create')->name('api.finance.account-groups.store');
        Route::get('accounts', [ApiAccountingController::class, 'accounts'])->middleware('permission:finance.view')->name('api.finance.accounts.index');
        Route::post('accounts', [ApiAccountingController::class, 'storeAccount'])->middleware('permission:finance.create')->name('api.finance.accounts.store');
        Route::get('income-categories', [ApiAccountingController::class, 'incomeCategories'])->middleware('permission:finance.view')->name('api.finance.income-categories.index');
        Route::post('income-categories', [ApiAccountingController::class, 'storeIncomeCategory'])->middleware('permission:finance.create')->name('api.finance.income-categories.store');
        Route::get('expense-categories', [ApiAccountingController::class, 'expenseCategories'])->middleware('permission:finance.view')->name('api.finance.expense-categories.index');
        Route::post('expense-categories', [ApiAccountingController::class, 'storeExpenseCategory'])->middleware('permission:finance.create')->name('api.finance.expense-categories.store');
        Route::get('financial-years', [ApiAccountingController::class, 'financialYears'])->middleware('permission:finance.view')->name('api.finance.financial-years.index');
        Route::post('financial-years', [ApiAccountingController::class, 'storeFinancialYear'])->middleware('permission:finance.create')->name('api.finance.financial-years.store');
        Route::get('periods', [ApiAccountingController::class, 'periods'])->middleware('permission:finance.view')->name('api.finance.periods.index');
        Route::post('periods', [ApiAccountingController::class, 'storePeriod'])->middleware('permission:finance.create')->name('api.finance.periods.store');
        Route::post('periods/{period}/close', [ApiAccountingController::class, 'closePeriod'])->whereNumber('period')->middleware('permission:finance.close')->name('api.finance.periods.close');
        Route::get('budgets', [ApiAccountingController::class, 'budgets'])->middleware('permission:finance.view')->name('api.finance.budgets.index');
        Route::post('budgets', [ApiAccountingController::class, 'storeBudget'])->middleware('permission:finance.create')->name('api.finance.budgets.store');
        Route::get('journal-entries', [ApiAccountingController::class, 'journalEntries'])->middleware('permission:finance.view')->name('api.finance.journal-entries.index');
        Route::post('journal-entries', [ApiAccountingController::class, 'storeJournalEntry'])->middleware('permission:finance.create')->name('api.finance.journal-entries.store');
        Route::post('journal-entries/{entry}/post', [ApiAccountingController::class, 'postJournalEntry'])->whereNumber('entry')->middleware('permission:finance.post')->name('api.finance.journal-entries.post');
        Route::post('journal-entries/{entry}/reverse', [ApiAccountingController::class, 'reverseJournalEntry'])->whereNumber('entry')->middleware('permission:finance.reverse')->name('api.finance.journal-entries.reverse');
        Route::get('expenses', [ApiAccountingController::class, 'expenses'])->middleware('permission:finance.view')->name('api.finance.expenses.index');
        Route::post('expenses', [ApiAccountingController::class, 'storeExpense'])->middleware('permission:finance.create')->name('api.finance.expenses.store');
        Route::get('income', [ApiAccountingController::class, 'income'])->middleware('permission:finance.view')->name('api.finance.income.index');
        Route::post('income', [ApiAccountingController::class, 'storeIncome'])->middleware('permission:finance.create')->name('api.finance.income.store');
        Route::get('general-ledger', [ApiAccountingController::class, 'generalLedger'])->middleware('permission:finance.view')->name('api.finance.general-ledger');
        Route::get('trial-balance', [ApiAccountingController::class, 'trialBalance'])->middleware('permission:finance.view')->name('api.finance.trial-balance');
        Route::get('profit-loss', [ApiAccountingController::class, 'profitLoss'])->middleware('permission:finance.view')->name('api.finance.profit-loss');
        Route::get('balance-sheet', [ApiAccountingController::class, 'balanceSheet'])->middleware('permission:finance.view')->name('api.finance.balance-sheet');
        Route::get('cash-flow', [ApiAccountingController::class, 'cashFlow'])->middleware('permission:finance.view')->name('api.finance.cash-flow');
        Route::get('bank-accounts', [ApiAccountingController::class, 'bankAccounts'])->middleware('permission:finance.view')->name('api.finance.bank-accounts.index');
        Route::post('bank-accounts', [ApiAccountingController::class, 'storeBankAccount'])->middleware('permission:finance.reconcile')->name('api.finance.bank-accounts.store');
        Route::get('bank-transactions', [ApiAccountingController::class, 'bankTransactions'])->middleware('permission:finance.reconcile')->name('api.finance.bank-transactions.index');
        Route::post('bank-transactions', [ApiAccountingController::class, 'storeBankTransaction'])->middleware('permission:finance.reconcile')->name('api.finance.bank-transactions.store');
        Route::get('bank-reconciliations', [ApiAccountingController::class, 'reconciliations'])->middleware('permission:finance.reconcile')->name('api.finance.bank-reconciliations.index');
        Route::post('bank-reconciliations', [ApiAccountingController::class, 'storeReconciliation'])->middleware('permission:finance.reconcile')->name('api.finance.bank-reconciliations.store');
    });

    Route::get('fee-categories', [ApiFeeManagementController::class, 'categories'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fee-categories.index');
    Route::post('fee-categories', [ApiFeeManagementController::class, 'storeCategory'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-categories.store');
    Route::get('fee-types', [ApiFeeManagementController::class, 'types'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fee-types.index');
    Route::post('fee-types', [ApiFeeManagementController::class, 'storeType'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-types.store');
    Route::get('fee-structures', [ApiFeeManagementController::class, 'structures'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fee-structures.index');
    Route::post('fee-structures', [ApiFeeManagementController::class, 'storeStructure'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-structures.store');
    Route::post('fee-structures/{structure}/assign', [ApiFeeManagementController::class, 'assign'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('structure')->name('api.fee-structures.assign');
    Route::post('fee-invoices/generate', [ApiFeeManagementController::class, 'generateInvoice'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-invoices.generate');
    Route::get('students/{student}/fees', [ApiFeeManagementController::class, 'studentFees'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('student')->name('api.students.fees');
    Route::post('fee-discounts', [ApiFeeManagementController::class, 'storeDiscount'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-discounts.store');
    Route::post('scholarships', [ApiFeeManagementController::class, 'storeScholarship'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.scholarships.store');
    Route::get('fees/outstanding', [ApiFeeManagementController::class, 'outstanding'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fees.outstanding');
    Route::get('fees/collection-summary', [ApiFeeManagementController::class, 'collectionSummary'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fees.collection-summary');
    Route::get('fee-invoices', [ApiFinanceController::class, 'index'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.fee-invoices.index');
    Route::post('fee-invoices', [ApiFinanceController::class, 'store'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.fee-invoices.store');
    Route::get('fee-invoices/{invoice}', [ApiFinanceController::class, 'show'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.show');
    Route::put('fee-invoices/{invoice}', [ApiFinanceController::class, 'update'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.update');
    Route::post('fee-invoices/{invoice}/payments', [ApiFinanceController::class, 'payment'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.payment');
    Route::get('payments', [ApiPaymentController::class, 'index'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.payments.index');
    Route::post('payments', [ApiPaymentController::class, 'initiate'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.store');
    Route::post('payments/initiate', [ApiPaymentController::class, 'initiate'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.initiate');
    Route::post('payments/offline', [ApiPaymentController::class, 'storeOffline'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.offline');
    Route::post('payments/verify', [ApiPaymentController::class, 'verify'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.verify');
    Route::get('payments/reconciliation', [ApiPaymentController::class, 'reconciliation'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.payments.reconciliation');
    Route::post('payments/reconciliation', [ApiPaymentController::class, 'storeReconciliation'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->name('api.payments.reconciliation.store');
    Route::post('payments/reconciliation/{reconciliation}/match', [ApiPaymentController::class, 'matchReconciliation'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('reconciliation')->name('api.payments.reconciliation.match');
    Route::get('payments/{payment}', [ApiPaymentController::class, 'show'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('payment')->name('api.payments.show');
    Route::post('payments/{payment}/retry', [ApiPaymentController::class, 'retry'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('payment')->name('api.payments.retry');
    Route::get('payments/{payment}/receipt', [ApiPaymentController::class, 'receipt'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('payment')->name('api.payments.receipt');
    Route::post('refund-requests', [ApiPaymentController::class, 'requestRefund'])->middleware(['permission:fees.refund', 'subscription.feature:finance'])->name('api.refund-requests.store');
    Route::get('refund-requests', [ApiPaymentController::class, 'refunds'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->name('api.refund-requests.index');
    Route::post('refund-requests/{refundRequest}/approve', [ApiPaymentController::class, 'approveRefund'])->middleware(['permission:fees.approve_refund', 'subscription.feature:finance'])->whereNumber('refundRequest')->name('api.refund-requests.approve');
    Route::get('refunds/{refund}', [ApiPaymentController::class, 'refund'])->middleware(['permission:fees.view', 'subscription.feature:finance'])->whereNumber('refund')->name('api.refunds.show');
    Route::post('refunds/{refund}/process', [ApiPaymentController::class, 'processRefund'])->middleware(['permission:fees.approve_refund', 'subscription.feature:finance'])->whereNumber('refund')->name('api.refunds.process');
    Route::get('payment-gateway-accounts', [ApiPaymentController::class, 'gatewayAccounts'])->middleware(['permission:settings.view', 'subscription.feature:finance'])->name('api.payment-gateway-accounts.index');
    Route::post('payment-gateway-accounts', [ApiPaymentController::class, 'storeGatewayAccount'])->middleware(['permission:settings.update', 'subscription.feature:finance'])->name('api.payment-gateway-accounts.store');
    Route::post('fee-invoices/{invoice}/adjustments', [ApiFeeManagementController::class, 'storeAdjustment'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.adjustments');
    Route::post('fee-invoices/{invoice}/penalties', [ApiFeeManagementController::class, 'storePenalty'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.penalties');
    Route::post('fee-invoices/{invoice}/cancel', [ApiFeeManagementController::class, 'cancelInvoice'])->middleware(['permission:fees.collect', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.cancel');

    Route::get('reports', [ApiReportController::class, 'index'])->middleware('permission:reports.view')->name('api.reports.index');
    Route::get('reports/{category}', [ApiReportController::class, 'show'])->middleware('permission:reports.view')->whereIn('category', ReportService::CATEGORIES)->name('api.reports.show');
    Route::get('settings', [ApiSettingsController::class, 'index'])->middleware('permission:settings.view')->name('api.settings.index');
    Route::put('settings', [ApiSettingsController::class, 'update'])->middleware('permission:settings.update')->name('api.settings.update');
});
