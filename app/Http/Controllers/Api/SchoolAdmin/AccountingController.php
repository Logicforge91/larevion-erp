<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\AccountGroupRequest;
use App\Http\Requests\Api\SchoolAdmin\AccountingPeriodRequest;
use App\Http\Requests\Api\SchoolAdmin\BankAccountRequest;
use App\Http\Requests\Api\SchoolAdmin\BankReconciliationRequest;
use App\Http\Requests\Api\SchoolAdmin\BankTransactionRequest;
use App\Http\Requests\Api\SchoolAdmin\BudgetRequest;
use App\Http\Requests\Api\SchoolAdmin\ExpenseCategoryRequest;
use App\Http\Requests\Api\SchoolAdmin\ExpenseRequest;
use App\Http\Requests\Api\SchoolAdmin\FinanceAccountRequest;
use App\Http\Requests\Api\SchoolAdmin\FinancialYearRequest;
use App\Http\Requests\Api\SchoolAdmin\IncomeCategoryRequest;
use App\Http\Requests\Api\SchoolAdmin\IncomeRequest;
use App\Http\Requests\Api\SchoolAdmin\JournalEntryRequest;
use App\Models\AccountGroup;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Models\BankTransaction;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialYear;
use App\Models\IncomeCategory;
use App\Models\IncomeRecord;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\School;
use App\Services\FinanceManagementService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

class AccountingController extends ApiController
{
    public function accounts(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json($this->page($finance->accounts($school, $request->only(['account_type', 'is_active', 'search', 'per_page'])), fn (ChartOfAccount $account): array => $this->accountData($account)));
    }

    public function storeAccount(FinanceAccountRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $account = $finance->storeAccount($school, $request->validated());
        $audit->record($school, 'finance.account_created', ChartOfAccount::class, $account->getKey(), ['code' => $account->code]);

        return response()->json(['data' => $this->accountData($account)], 201);
    }

    public function updateAccount(Request $request, School $school, int $account, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'account_group_id' => ['required', 'integer', Rule::exists('account_groups', 'id')->where('school_id', $school->getKey())],
            'parent_id' => ['nullable', 'integer', Rule::exists('chart_of_accounts', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('chart_of_accounts', 'code')->where('school_id', $school->getKey())->ignore($account)],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $record = $finance->updateAccount($school, $account, $data);
        $audit->record($school, 'finance.account_updated', ChartOfAccount::class, $record->getKey(), ['code' => $record->code]);

        return response()->json(['data' => $this->accountData($record)]);
    }

    public function accountGroups(School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->accountGroups($school)->map(fn (AccountGroup $group): array => ['id' => $group->id, 'name' => $group->name, 'code' => $group->code, 'account_type' => $group->account_type, 'normal_balance' => $group->normal_balance, 'accounts_count' => $group->accounts_count])->all()]);
    }

    public function storeAccountGroup(AccountGroupRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $group = $finance->storeAccountGroup($school, $request->validated());
        $audit->record($school, 'finance.account_group_created', AccountGroup::class, $group->getKey(), ['code' => $group->code]);

        return response()->json(['data' => $group], 201);
    }

    public function incomeCategories(School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->incomeCategories($school)->map(fn (IncomeCategory $category): array => ['id' => $category->id, 'name' => $category->name, 'code' => $category->code, 'account' => $category->account?->only(['id', 'name', 'code'])])->all()]);
    }

    public function storeIncomeCategory(IncomeCategoryRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $category = $finance->storeIncomeCategory($school, $request->validated());
        $audit->record($school, 'finance.income_category_created', IncomeCategory::class, $category->getKey(), ['code' => $category->code]);

        return response()->json(['data' => $category], 201);
    }

    public function updateIncomeCategory(Request $request, School $school, int $category, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'chart_of_account_id' => ['nullable', 'integer', Rule::exists('chart_of_accounts', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', Rule::unique('income_categories', 'code')->where('school_id', $school->getKey())->ignore($category)],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $record = $finance->updateIncomeCategory($school, $category, $data);
        $audit->record($school, 'finance.income_category_updated', IncomeCategory::class, $record->getKey(), ['code' => $record->code]);

        return response()->json(['data' => $record]);
    }

    public function expenseCategories(School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->expenseCategories($school)->map(fn (ExpenseCategory $category): array => ['id' => $category->id, 'name' => $category->name, 'code' => $category->code, 'account' => $category->account?->only(['id', 'name', 'code'])])->all()]);
    }

    public function storeExpenseCategory(ExpenseCategoryRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $category = $finance->storeExpenseCategory($school, $request->validated());
        $audit->record($school, 'finance.expense_category_created', ExpenseCategory::class, $category->getKey(), ['code' => $category->code]);

        return response()->json(['data' => $category], 201);
    }

    public function updateExpenseCategory(Request $request, School $school, int $category, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'chart_of_account_id' => ['nullable', 'integer', Rule::exists('chart_of_accounts', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:30', Rule::unique('expense_categories', 'code')->where('school_id', $school->getKey())->ignore($category)],
            'description' => ['nullable', 'string', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);
        $record = $finance->updateExpenseCategory($school, $category, $data);
        $audit->record($school, 'finance.expense_category_updated', ExpenseCategory::class, $record->getKey(), ['code' => $record->code]);

        return response()->json(['data' => $record]);
    }

    public function financialYears(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->financialYears($school, $request->only(['status']))->map(fn (FinancialYear $year): array => $this->financialYearData($year))->all()]);
    }

    public function storeFinancialYear(FinancialYearRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $year = $finance->storeFinancialYear($school, $request->validated(), $request->user()?->getAuthIdentifier());
        $audit->record($school, 'finance.financial_year_created', FinancialYear::class, $year->getKey(), ['name' => $year->name]);

        return response()->json(['data' => $this->financialYearData($year)], 201);
    }

    public function periods(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->accountingPeriods($school, $request->only(['financial_year_id']))->map(fn ($period): array => $period->toArray())->all()]);
    }

    public function storePeriod(AccountingPeriodRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $period = $finance->storeAccountingPeriod($school, $request->validated());
        $audit->record($school, 'finance.accounting_period_created', $period::class, $period->getKey(), ['name' => $period->name]);

        return response()->json(['data' => $period], 201);
    }

    public function journalEntries(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json($this->page($finance->journalEntries($school, $request->only(['status', 'financial_year_id', 'accounting_period_id', 'date_from', 'date_to', 'search', 'per_page'])), fn (JournalEntry $entry): array => $this->journalEntryData($entry)));
    }

    public function storeJournalEntry(JournalEntryRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $entry = $finance->createJournalEntry($school, $request->validated(), $request->user()?->getAuthIdentifier());
        $audit->record($school, 'finance.journal_entry_created', JournalEntry::class, $entry->getKey(), ['entry_number' => $entry->entry_number]);

        return response()->json(['data' => $this->journalEntryData($entry)], 201);
    }

    public function postJournalEntry(School $school, int $entry, FinanceManagementService $finance, AuditService $audit, Request $request): JsonResponse
    {
        $record = $finance->postJournalEntry($school, $entry, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'finance.journal_entry_posted', JournalEntry::class, $record->getKey(), ['entry_number' => $record->entry_number]);

        return response()->json(['data' => $this->journalEntryData($record)]);
    }

    public function reverseJournalEntry(School $school, int $entry, FinanceManagementService $finance, AuditService $audit, Request $request): JsonResponse
    {
        $record = $finance->reverseJournalEntry($school, $entry, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'finance.journal_entry_reversed', JournalEntry::class, $record->getKey(), ['entry_number' => $record->entry_number]);

        return response()->json(['data' => $this->journalEntryData($record)], 201);
    }

    public function expenses(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json($this->page($finance->expenses($school, $request->only(['status', 'date_from', 'date_to', 'per_page'])), fn (Expense $expense): array => $this->expenseData($expense)));
    }

    public function storeExpense(ExpenseRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $expense = $finance->createExpense($school, $request->validated(), $request->user()?->getAuthIdentifier());
        $audit->record($school, 'finance.expense_created', Expense::class, $expense->getKey(), ['expense_number' => $expense->expense_number]);

        return response()->json(['data' => $this->expenseData($expense)], 201);
    }

    public function income(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json($this->page($finance->income($school, $request->only(['status', 'date_from', 'date_to', 'per_page'])), fn (IncomeRecord $income): array => $this->incomeData($income)));
    }

    public function storeIncome(IncomeRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $income = $finance->createIncome($school, $request->validated(), $request->user()?->getAuthIdentifier());
        $audit->record($school, 'finance.income_created', IncomeRecord::class, $income->getKey(), ['income_number' => $income->income_number]);

        return response()->json(['data' => $this->incomeData($income)], 201);
    }

    public function generalLedger(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json($this->page($finance->generalLedger($school, $request->only(['financial_year_id', 'accounting_period_id', 'date_from', 'date_to', 'per_page'])), fn (JournalEntryLine $line): array => ['id' => $line->id, 'entry' => $line->journalEntry?->only(['id', 'entry_number', 'entry_date', 'description']), 'account' => $line->account?->only(['id', 'name', 'code', 'account_type']), 'description' => $line->description, 'debit' => Money::fromMinor((int) $line->debit_minor), 'credit' => Money::fromMinor((int) $line->credit_minor)]));
    }

    public function trialBalance(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->trialBalance($school, $request->only(['financial_year_id', 'accounting_period_id', 'date_from', 'date_to']))]);
    }

    public function profitLoss(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->profitLoss($school, $request->only(['financial_year_id', 'accounting_period_id', 'date_from', 'date_to']))]);
    }

    public function balanceSheet(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->balanceSheet($school, $request->only(['financial_year_id', 'accounting_period_id', 'date_from', 'date_to']))]);
    }

    public function cashFlow(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->cashFlow($school, $request->only(['date_from', 'date_to']))]);
    }

    public function closePeriod(School $school, int $period, FinanceManagementService $finance, AuditService $audit, Request $request): JsonResponse
    {
        $record = $finance->closePeriod($school, $period, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'finance.accounting_period_closed', $record::class, $record->getKey(), ['name' => $record->name]);

        return response()->json(['data' => $record]);
    }

    public function budgets(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json($this->page($finance->budgets($school, $request->only(['financial_year_id', 'accounting_period_id', 'chart_of_account_id', 'status', 'per_page'])), fn (Budget $budget): array => $this->budgetData($budget)));
    }

    public function storeBudget(BudgetRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $budget = $finance->storeBudget($school, $request->validated());
        $audit->record($school, 'finance.budget_created', Budget::class, $budget->getKey(), ['chart_of_account_id' => $budget->chart_of_account_id]);

        return response()->json(['data' => $this->budgetData($budget)], 201);
    }

    public function bankAccounts(School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json(['data' => $finance->bankAccounts($school)->map(fn (BankAccount $account): array => $this->bankAccountData($account))->all()]);
    }

    public function storeBankAccount(BankAccountRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $account = $finance->createBankAccount($school, $request->validated());
        $audit->record($school, 'finance.bank_account_created', BankAccount::class, $account->getKey(), ['name' => $account->name]);

        return response()->json(['data' => $this->bankAccountData($account)], 201);
    }

    public function storeReconciliation(BankReconciliationRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $reconciliation = $finance->createBankReconciliation($school, $request->validated(), $request->user()?->getAuthIdentifier());
        $audit->record($school, 'finance.bank_reconciliation_created', BankReconciliation::class, $reconciliation->getKey(), ['bank_account_id' => $reconciliation->bank_account_id]);

        return response()->json(['data' => $reconciliation], 201);
    }

    public function reconciliations(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json($this->page($finance->bankReconciliations($school, $request->only(['status', 'per_page'])), fn (BankReconciliation $reconciliation): array => ['id' => $reconciliation->id, 'bank_account' => $reconciliation->bankAccount?->only(['id', 'name', 'bank_name', 'currency']), 'statement_starts_on' => $reconciliation->statement_starts_on?->toDateString(), 'statement_ends_on' => $reconciliation->statement_ends_on?->toDateString(), 'opening_balance' => Money::fromMinor((int) $reconciliation->opening_balance_minor), 'closing_balance' => Money::fromMinor((int) $reconciliation->closing_balance_minor), 'status' => $reconciliation->status]));
    }

    public function bankTransactions(Request $request, School $school, FinanceManagementService $finance): JsonResponse
    {
        return response()->json($this->page($finance->bankTransactions($school, $request->only(['bank_account_id', 'status', 'date_from', 'date_to', 'per_page'])), fn (BankTransaction $transaction): array => $this->bankTransactionData($transaction)));
    }

    public function storeBankTransaction(BankTransactionRequest $request, School $school, FinanceManagementService $finance, AuditService $audit): JsonResponse
    {
        $transaction = $finance->recordBankTransaction($school, $request->validated());
        $audit->record($school, 'finance.bank_transaction_imported', BankTransaction::class, $transaction->getKey(), ['external_id' => $transaction->external_id]);

        return response()->json(['data' => $this->bankTransactionData($transaction)], 201);
    }

    private function accountData(ChartOfAccount $account): array
    {
        return ['id' => $account->id, 'code' => $account->code, 'name' => $account->name, 'description' => $account->description, 'account_type' => $account->account_type, 'normal_balance' => $account->normal_balance, 'is_active' => $account->is_active, 'group' => $account->group?->only(['id', 'name', 'code']), 'parent' => $account->parent?->only(['id', 'name', 'code'])];
    }

    private function financialYearData(FinancialYear $year): array
    {
        return ['id' => $year->id, 'name' => $year->name, 'starts_on' => $year->starts_on?->toDateString(), 'ends_on' => $year->ends_on?->toDateString(), 'status' => $year->status, 'is_current' => $year->is_current];
    }

    private function journalEntryData(JournalEntry $entry): array
    {
        return ['id' => $entry->id, 'entry_number' => $entry->entry_number, 'entry_date' => $entry->entry_date?->toDateString(), 'description' => $entry->description, 'status' => $entry->status, 'financial_year' => $entry->financialYear?->only(['id', 'name']), 'accounting_period' => $entry->accountingPeriod?->only(['id', 'name']), 'lines' => $entry->lines->map(fn ($line): array => ['id' => $line->id, 'account' => $line->account?->only(['id', 'name', 'code', 'account_type']), 'description' => $line->description, 'debit' => Money::fromMinor((int) $line->debit_minor), 'credit' => Money::fromMinor((int) $line->credit_minor)])->all()];
    }

    private function expenseData(Expense $expense): array
    {
        return ['id' => $expense->id, 'expense_number' => $expense->expense_number, 'description' => $expense->description, 'vendor_name' => $expense->vendor_name, 'amount' => Money::fromMinor((int) $expense->amount_minor), 'amount_minor' => (int) $expense->amount_minor, 'currency' => $expense->currency, 'expense_date' => $expense->expense_date?->toDateString(), 'status' => $expense->status, 'category' => $expense->category?->only(['id', 'name', 'code']), 'journal_entry' => $expense->journalEntry?->only(['id', 'entry_number', 'status'])];
    }

    private function incomeData(IncomeRecord $income): array
    {
        return ['id' => $income->id, 'income_number' => $income->income_number, 'description' => $income->description, 'source' => $income->source, 'amount' => Money::fromMinor((int) $income->amount_minor), 'amount_minor' => (int) $income->amount_minor, 'currency' => $income->currency, 'income_date' => $income->income_date?->toDateString(), 'status' => $income->status, 'category' => $income->category?->only(['id', 'name', 'code']), 'journal_entry' => $income->journalEntry?->only(['id', 'entry_number', 'status'])];
    }

    private function bankAccountData(BankAccount $account): array
    {
        return ['id' => $account->id, 'name' => $account->name, 'bank_name' => $account->bank_name, 'account_number_last4' => substr($account->account_number, -4), 'currency' => $account->currency, 'opening_balance' => Money::fromMinor((int) $account->opening_balance_minor), 'chart_of_account' => $account->account?->only(['id', 'name', 'code'])];
    }

    private function budgetData(Budget $budget): array
    {
        return ['id' => $budget->id, 'allocated_amount' => Money::fromMinor((int) $budget->allocated_amount_minor), 'spent_amount' => Money::fromMinor((int) $budget->spent_amount_minor), 'currency' => $budget->currency, 'status' => $budget->status, 'account' => $budget->account?->only(['id', 'name', 'code']), 'financial_year' => $budget->financialYear?->only(['id', 'name']), 'accounting_period' => $budget->accountingPeriod?->only(['id', 'name'])];
    }

    private function bankTransactionData(BankTransaction $transaction): array
    {
        return ['id' => $transaction->id, 'transaction_date' => $transaction->transaction_date?->toDateString(), 'external_id' => $transaction->external_id, 'reference' => $transaction->reference, 'description' => $transaction->description, 'amount' => Money::fromMinor((int) $transaction->amount_minor), 'direction' => $transaction->direction, 'status' => $transaction->status, 'bank_account' => $transaction->bankAccount?->only(['id', 'name'])];
    }

    /** @return array{data: array<int, mixed>, meta: array<string, int>} */
    private function page(LengthAwarePaginator $paginator, callable $transform): array
    {
        return ['data' => array_map($transform, $paginator->items()), 'meta' => ['current_page' => $paginator->currentPage(), 'per_page' => $paginator->perPage(), 'from' => $paginator->firstItem() ?? 0, 'to' => $paginator->lastItem() ?? 0, 'total' => $paginator->total(), 'last_page' => $paginator->lastPage()]];
    }
}
