<?php

use App\Http\Controllers\Api\SchoolAdmin\AcademicController as ApiAcademicController;
use App\Http\Controllers\Api\SchoolAdmin\AccountingController as ApiAccountingController;
use App\Http\Controllers\Api\SchoolAdmin\AdmissionController as ApiAdmissionController;
use App\Http\Controllers\Api\SchoolAdmin\AdmissionEnquiryController as ApiAdmissionEnquiryController;
use App\Http\Controllers\Api\SchoolAdmin\AttendanceController as ApiAttendanceController;
use App\Http\Controllers\Api\SchoolAdmin\FeeManagementController as ApiFeeManagementController;
use App\Http\Controllers\Api\SchoolAdmin\FinanceController as ApiFinanceController;
use App\Http\Controllers\Api\SchoolAdmin\PaymentController as ApiPaymentController;
use App\Http\Controllers\Api\SchoolAdmin\StudentController as ApiStudentController;
use App\Http\Middleware\EnsureSchoolAccess;
use Illuminate\Support\Facades\Route;

Route::prefix('/api/v1/schools/{school}')->whereNumber('school')->middleware(['auth.token', 'auth', EnsureSchoolAccess::class])->group(function (): void {
    Route::apiResource('students', ApiStudentController::class)->names('api.students')
        ->middleware('subscription.feature:students')
        ->middlewareFor(['index', 'show'], 'permission')
        ->middlewareFor('store', ['permission', 'subscription.limit:limit.students'])
        ->middlewareFor('update', 'permission')
        ->middlewareFor('destroy', 'permission');

    Route::apiResource('admission-applications', ApiAdmissionController::class)
        ->except(['destroy'])
        ->parameters(['admission-applications' => 'application'])
        ->names('api.admission-applications')
        ->middlewareFor(['index', 'show'], 'permission')
        ->middlewareFor('store', 'permission')
        ->middlewareFor('update', 'permission')
        ->middleware('subscription.feature:admissions');
    Route::post('admission-applications/{application}/decision', [ApiAdmissionController::class, 'decide'])->middleware(['permission', 'subscription.feature:admissions'])->name('api.admission-applications.decision');
    Route::post('admission-applications/{application}/payment-arrangement', [ApiAdmissionController::class, 'approvePaymentArrangement'])->middleware(['permission', 'subscription.feature:admissions'])->name('api.admission-applications.payment-arrangement');
    Route::apiResource('admission-enquiries', ApiAdmissionEnquiryController::class)
        ->parameters(['admission-enquiries' => 'enquiry'])
        ->names('api.admission-enquiries')
        ->middlewareFor(['index', 'show'], 'permission')
        ->middlewareFor('store', 'permission')
        ->middlewareFor(['update', 'destroy'], 'permission')
        ->middleware('subscription.feature:admissions');

    Route::get('academic/years', [ApiAcademicController::class, 'years'])->middleware('permission')->name('api.academic.years');
    Route::get('academic/terms', [ApiAcademicController::class, 'terms'])->middleware('permission')->name('api.academic.terms');
    Route::get('academic/classes', [ApiAcademicController::class, 'classes'])->middleware('permission')->name('api.academic.classes');
    Route::post('academic/classes', [ApiAcademicController::class, 'storeClass'])->middleware('permission')->name('api.academic.classes.store');
    Route::get('academic/sections', [ApiAcademicController::class, 'sections'])->middleware('permission')->name('api.academic.sections');
    Route::get('academic/subjects', [ApiAcademicController::class, 'subjects'])->middleware('permission')->name('api.academic.subjects');
    Route::post('academic/subjects', [ApiAcademicController::class, 'storeSubject'])->middleware('permission')->name('api.academic.subjects.store');
    Route::get('academic/allocations', [ApiAcademicController::class, 'allocations'])->middleware('permission')->name('api.academic.allocations');
    Route::post('academic/allocations', [ApiAcademicController::class, 'storeAllocation'])->middleware('permission')->name('api.academic.allocations.store');

    Route::get('attendance', [ApiAttendanceController::class, 'index'])->middleware(['permission', 'subscription.feature:attendance'])->name('api.attendance.index');
    Route::post('attendance', [ApiAttendanceController::class, 'store'])->middleware(['permission', 'subscription.feature:attendance'])->name('api.attendance.store');
    Route::post('attendance/{attendance}/submit', [ApiAttendanceController::class, 'submit'])->middleware(['permission', 'subscription.feature:attendance'])->whereNumber('attendance')->name('api.attendance.submit');
    Route::post('attendance/{attendance}/approve', [ApiAttendanceController::class, 'approve'])->middleware(['permission', 'subscription.feature:attendance'])->whereNumber('attendance')->name('api.attendance.approve');
    Route::delete('attendance/{attendance}', [ApiAttendanceController::class, 'destroy'])->middleware(['permission', 'subscription.feature:attendance'])->whereNumber('attendance')->name('api.attendance.destroy');

    Route::prefix('finance')->middleware('subscription.feature:finance')->group(function (): void {
        Route::get('account-groups', [ApiAccountingController::class, 'accountGroups'])->middleware('permission')->name('api.finance.account-groups.index');
        Route::post('account-groups', [ApiAccountingController::class, 'storeAccountGroup'])->middleware('permission')->name('api.finance.account-groups.store');
        Route::get('accounts', [ApiAccountingController::class, 'accounts'])->middleware('permission')->name('api.finance.accounts.index');
        Route::post('accounts', [ApiAccountingController::class, 'storeAccount'])->middleware('permission')->name('api.finance.accounts.store');
        Route::put('accounts/{account}', [ApiAccountingController::class, 'updateAccount'])->middleware('permission')->whereNumber('account')->name('api.finance.accounts.update');
        Route::get('income-categories', [ApiAccountingController::class, 'incomeCategories'])->middleware('permission')->name('api.finance.income-categories.index');
        Route::post('income-categories', [ApiAccountingController::class, 'storeIncomeCategory'])->middleware('permission')->name('api.finance.income-categories.store');
        Route::put('income-categories/{category}', [ApiAccountingController::class, 'updateIncomeCategory'])->middleware('permission')->whereNumber('category')->name('api.finance.income-categories.update');
        Route::get('expense-categories', [ApiAccountingController::class, 'expenseCategories'])->middleware('permission')->name('api.finance.expense-categories.index');
        Route::post('expense-categories', [ApiAccountingController::class, 'storeExpenseCategory'])->middleware('permission')->name('api.finance.expense-categories.store');
        Route::put('expense-categories/{category}', [ApiAccountingController::class, 'updateExpenseCategory'])->middleware('permission')->whereNumber('category')->name('api.finance.expense-categories.update');
        Route::get('financial-years', [ApiAccountingController::class, 'financialYears'])->middleware('permission')->name('api.finance.financial-years.index');
        Route::post('financial-years', [ApiAccountingController::class, 'storeFinancialYear'])->middleware('permission')->name('api.finance.financial-years.store');
        Route::get('periods', [ApiAccountingController::class, 'periods'])->middleware('permission')->name('api.finance.periods.index');
        Route::post('periods', [ApiAccountingController::class, 'storePeriod'])->middleware('permission')->name('api.finance.periods.store');
        Route::post('periods/{period}/close', [ApiAccountingController::class, 'closePeriod'])->whereNumber('period')->middleware('permission')->name('api.finance.periods.close');
        Route::get('budgets', [ApiAccountingController::class, 'budgets'])->middleware('permission')->name('api.finance.budgets.index');
        Route::post('budgets', [ApiAccountingController::class, 'storeBudget'])->middleware('permission')->name('api.finance.budgets.store');
        Route::get('journal-entries', [ApiAccountingController::class, 'journalEntries'])->middleware('permission')->name('api.finance.journal-entries.index');
        Route::post('journal-entries', [ApiAccountingController::class, 'storeJournalEntry'])->middleware('permission')->name('api.finance.journal-entries.store');
        Route::post('journal-entries/{entry}/post', [ApiAccountingController::class, 'postJournalEntry'])->whereNumber('entry')->middleware('permission')->name('api.finance.journal-entries.post');
        Route::post('journal-entries/{entry}/reverse', [ApiAccountingController::class, 'reverseJournalEntry'])->whereNumber('entry')->middleware('permission')->name('api.finance.journal-entries.reverse');
        Route::get('expenses', [ApiAccountingController::class, 'expenses'])->middleware('permission')->name('api.finance.expenses.index');
        Route::post('expenses', [ApiAccountingController::class, 'storeExpense'])->middleware('permission')->name('api.finance.expenses.store');
        Route::get('income', [ApiAccountingController::class, 'income'])->middleware('permission')->name('api.finance.income.index');
        Route::post('income', [ApiAccountingController::class, 'storeIncome'])->middleware('permission')->name('api.finance.income.store');
        Route::get('general-ledger', [ApiAccountingController::class, 'generalLedger'])->middleware('permission')->name('api.finance.general-ledger');
        Route::get('trial-balance', [ApiAccountingController::class, 'trialBalance'])->middleware('permission')->name('api.finance.trial-balance');
        Route::get('profit-loss', [ApiAccountingController::class, 'profitLoss'])->middleware('permission')->name('api.finance.profit-loss');
        Route::get('balance-sheet', [ApiAccountingController::class, 'balanceSheet'])->middleware('permission')->name('api.finance.balance-sheet');
        Route::get('cash-flow', [ApiAccountingController::class, 'cashFlow'])->middleware('permission')->name('api.finance.cash-flow');
        Route::get('bank-accounts', [ApiAccountingController::class, 'bankAccounts'])->middleware('permission')->name('api.finance.bank-accounts.index');
        Route::post('bank-accounts', [ApiAccountingController::class, 'storeBankAccount'])->middleware('permission')->name('api.finance.bank-accounts.store');
        Route::get('bank-transactions', [ApiAccountingController::class, 'bankTransactions'])->middleware('permission')->name('api.finance.bank-transactions.index');
        Route::post('bank-transactions', [ApiAccountingController::class, 'storeBankTransaction'])->middleware('permission')->name('api.finance.bank-transactions.store');
        Route::get('bank-reconciliations', [ApiAccountingController::class, 'reconciliations'])->middleware('permission')->name('api.finance.bank-reconciliations.index');
        Route::post('bank-reconciliations', [ApiAccountingController::class, 'storeReconciliation'])->middleware('permission')->name('api.finance.bank-reconciliations.store');
    });

    Route::get('fee-categories', [ApiFeeManagementController::class, 'categories'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-categories.index');
    Route::post('fee-categories', [ApiFeeManagementController::class, 'storeCategory'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-categories.store');
    Route::put('fee-categories/{category}', [ApiFeeManagementController::class, 'updateCategory'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('category')->name('api.fee-categories.update');
    Route::get('fee-types', [ApiFeeManagementController::class, 'types'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-types.index');
    Route::post('fee-types', [ApiFeeManagementController::class, 'storeType'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-types.store');
    Route::get('fee-structures', [ApiFeeManagementController::class, 'structures'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-structures.index');
    Route::post('fee-structures', [ApiFeeManagementController::class, 'storeStructure'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-structures.store');
    Route::put('fee-structures/{structure}', [ApiFeeManagementController::class, 'updateStructure'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('structure')->name('api.fee-structures.update');
    Route::post('fee-structures/{structure}/publish', [ApiFeeManagementController::class, 'publishStructure'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('structure')->name('api.fee-structures.publish');
    Route::post('fee-structures/{structure}/assign', [ApiFeeManagementController::class, 'assign'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('structure')->name('api.fee-structures.assign');
    Route::post('fee-invoices/generate', [ApiFeeManagementController::class, 'generateInvoice'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-invoices.generate');
    Route::get('students/{student}/fees', [ApiFeeManagementController::class, 'studentFees'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('student')->name('api.students.fees');
    Route::post('fee-discounts', [ApiFeeManagementController::class, 'storeDiscount'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-discounts.store');
    Route::post('scholarships', [ApiFeeManagementController::class, 'storeScholarship'])->middleware(['permission', 'subscription.feature:finance'])->name('api.scholarships.store');
    Route::post('scholarships/{scholarship}/review', [ApiFeeManagementController::class, 'reviewScholarship'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('scholarship')->name('api.scholarships.review');
    Route::get('fees/outstanding', [ApiFeeManagementController::class, 'outstanding'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fees.outstanding');
    Route::get('fees/collection-summary', [ApiFeeManagementController::class, 'collectionSummary'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fees.collection-summary');
    Route::get('fee-invoices', [ApiFinanceController::class, 'index'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-invoices.index');
    Route::post('fee-invoices', [ApiFinanceController::class, 'store'])->middleware(['permission', 'subscription.feature:finance'])->name('api.fee-invoices.store');
    Route::get('fee-invoices/{invoice}', [ApiFinanceController::class, 'show'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.show');
    Route::put('fee-invoices/{invoice}', [ApiFinanceController::class, 'update'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.update');
    Route::post('fee-invoices/{invoice}/payments', [ApiFinanceController::class, 'payment'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.payment');
    Route::get('payments', [ApiPaymentController::class, 'index'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payments.index');
    Route::post('payments', [ApiPaymentController::class, 'initiate'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payments.store');
    Route::post('payments/initiate', [ApiPaymentController::class, 'initiate'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payments.initiate');
    Route::post('payments/offline', [ApiPaymentController::class, 'storeOffline'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payments.offline');
    Route::post('payments/verify', [ApiPaymentController::class, 'verify'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payments.verify');
    Route::get('payments/reconciliation', [ApiPaymentController::class, 'reconciliation'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payments.reconciliation');
    Route::post('payments/reconciliation', [ApiPaymentController::class, 'storeReconciliation'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payments.reconciliation.store');
    Route::post('payments/reconciliation/auto-match', [ApiPaymentController::class, 'autoMatchReconciliation'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payments.reconciliation.auto-match');
    Route::post('payments/reconciliation/{reconciliation}/match', [ApiPaymentController::class, 'matchReconciliation'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('reconciliation')->name('api.payments.reconciliation.match');
    Route::post('finance/reminders', [ApiPaymentController::class, 'sendOutstandingReminders'])->middleware(['permission', 'subscription.feature:finance'])->name('api.finance.reminders');
    Route::get('payments/{payment}', [ApiPaymentController::class, 'show'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('payment')->name('api.payments.show');
    Route::post('payments/{payment}/retry', [ApiPaymentController::class, 'retry'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('payment')->name('api.payments.retry');
    Route::get('payments/{payment}/receipt', [ApiPaymentController::class, 'receipt'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('payment')->name('api.payments.receipt');
    Route::post('refund-requests', [ApiPaymentController::class, 'requestRefund'])->middleware(['permission', 'subscription.feature:finance'])->name('api.refund-requests.store');
    Route::get('refund-requests', [ApiPaymentController::class, 'refunds'])->middleware(['permission', 'subscription.feature:finance'])->name('api.refund-requests.index');
    Route::post('refund-requests/{refundRequest}/approve', [ApiPaymentController::class, 'approveRefund'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('refundRequest')->name('api.refund-requests.approve');
    Route::get('refunds/{refund}', [ApiPaymentController::class, 'refund'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('refund')->name('api.refunds.show');
    Route::post('refunds/{refund}/process', [ApiPaymentController::class, 'processRefund'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('refund')->name('api.refunds.process');
    Route::get('payment-gateway-accounts', [ApiPaymentController::class, 'gatewayAccounts'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payment-gateway-accounts.index');
    Route::post('payment-gateway-accounts', [ApiPaymentController::class, 'storeGatewayAccount'])->middleware(['permission', 'subscription.feature:finance'])->name('api.payment-gateway-accounts.store');
    Route::post('fee-invoices/{invoice}/adjustments', [ApiFeeManagementController::class, 'storeAdjustment'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.adjustments');
    Route::post('fee-invoices/{invoice}/penalties', [ApiFeeManagementController::class, 'storePenalty'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.penalties');
    Route::post('fee-invoices/{invoice}/cancel', [ApiFeeManagementController::class, 'cancelInvoice'])->middleware(['permission', 'subscription.feature:finance'])->whereNumber('invoice')->name('api.fee-invoices.cancel');
});
