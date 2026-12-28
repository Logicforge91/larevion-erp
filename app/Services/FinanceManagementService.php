<?php

namespace App\Services;

use App\Models\AccountGroup;
use App\Models\AccountingPeriod;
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
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinanceManagementService
{
    public function accounts(School $school, array $filters): LengthAwarePaginator
    {
        $query = $school->chartOfAccounts()->with(['group:id,name,code', 'parent:id,name,code']);

        if (! empty($filters['account_type'])) {
            $query->where('account_type', $filters['account_type']);
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null && $filters['is_active'] !== '') {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOL));
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $accountQuery): Builder => $accountQuery
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%"));
        }

        return $query->orderBy('code')->orderBy('id')->paginate($this->perPage($filters));
    }

    public function storeAccount(School $school, array $data): ChartOfAccount
    {
        $group = $school->accountGroups()->findOrFail($data['account_group_id']);
        $parent = ! empty($data['parent_id']) ? $school->chartOfAccounts()->findOrFail($data['parent_id']) : null;

        abort_if($parent && $parent->account_type !== $group->account_type, 422, 'The parent account type must match the account group.');

        return $school->chartOfAccounts()->create([
            'account_group_id' => $group->getKey(),
            'parent_id' => $parent?->getKey(),
            'name' => $data['name'],
            'code' => $data['code'],
            'account_type' => $group->account_type,
            'normal_balance' => $group->normal_balance,
            'is_system' => false,
            'is_active' => $data['is_active'] ?? true,
            'description' => $data['description'] ?? null,
        ])->load(['group', 'parent']);
    }

    public function updateAccount(School $school, int $accountId, array $data): ChartOfAccount
    {
        $account = $school->chartOfAccounts()->findOrFail($accountId);
        abort_if($account->is_system, 422, 'System accounts cannot be edited.');

        $group = $school->accountGroups()->findOrFail($data['account_group_id']);
        $parent = ! empty($data['parent_id']) ? $school->chartOfAccounts()->findOrFail($data['parent_id']) : null;
        abort_if($parent && $parent->account_type !== $group->account_type, 422, 'The parent account type must match the account group.');
        abort_if($parent && $parent->is($account), 422, 'An account cannot be its own parent.');

        $account->update([
            'account_group_id' => $group->getKey(),
            'parent_id' => $parent?->getKey(),
            'name' => $data['name'],
            'code' => $data['code'],
            'account_type' => $group->account_type,
            'normal_balance' => $group->normal_balance,
            'is_active' => $data['is_active'] ?? $account->is_active,
            'description' => $data['description'] ?? null,
        ]);

        return $account->refresh()->load(['group', 'parent']);
    }

    public function accountGroups(School $school): Collection
    {
        return $school->accountGroups()->withCount('accounts')->orderBy('code')->get();
    }

    public function storeAccountGroup(School $school, array $data): AccountGroup
    {
        $expectedNormalBalance = in_array($data['account_type'], ['asset', 'expense'], true) ? 'debit' : 'credit';
        abort_if($data['normal_balance'] !== $expectedNormalBalance, 422, 'The normal balance does not match the account type.');

        return $school->accountGroups()->create([
            'name' => $data['name'],
            'code' => $data['code'],
            'account_type' => $data['account_type'],
            'normal_balance' => $data['normal_balance'],
            'description' => $data['description'] ?? null,
            'is_system' => false,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function incomeCategories(School $school): Collection
    {
        return $school->incomeCategories()->with('account:id,name,code')->where('is_active', true)->orderBy('name')->get();
    }

    public function storeIncomeCategory(School $school, array $data): IncomeCategory
    {
        if (! empty($data['chart_of_account_id'])) {
            $school->chartOfAccounts()->whereKey($data['chart_of_account_id'])->where('account_type', 'income')->firstOrFail();
        }

        return $school->incomeCategories()->create($data + ['is_active' => true]);
    }

    public function updateIncomeCategory(School $school, int $categoryId, array $data): IncomeCategory
    {
        $category = $school->incomeCategories()->findOrFail($categoryId);
        if (! empty($data['chart_of_account_id'])) {
            $school->chartOfAccounts()->whereKey($data['chart_of_account_id'])->where('account_type', 'income')->firstOrFail();
        }

        $category->update($data);

        return $category->refresh()->load('account:id,name,code');
    }

    public function expenseCategories(School $school): Collection
    {
        return $school->expenseCategories()->with('account:id,name,code')->where('is_active', true)->orderBy('name')->get();
    }

    public function storeExpenseCategory(School $school, array $data): ExpenseCategory
    {
        if (! empty($data['chart_of_account_id'])) {
            $school->chartOfAccounts()->whereKey($data['chart_of_account_id'])->where('account_type', 'expense')->firstOrFail();
        }

        return $school->expenseCategories()->create($data + ['is_active' => true]);
    }

    public function updateExpenseCategory(School $school, int $categoryId, array $data): ExpenseCategory
    {
        $category = $school->expenseCategories()->findOrFail($categoryId);
        if (! empty($data['chart_of_account_id'])) {
            $school->chartOfAccounts()->whereKey($data['chart_of_account_id'])->where('account_type', 'expense')->firstOrFail();
        }

        $category->update($data);

        return $category->refresh()->load('account:id,name,code');
    }

    public function financialYears(School $school, array $filters): Collection
    {
        return $school->financialYears()->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))->orderByDesc('starts_on')->get();
    }

    public function storeFinancialYear(School $school, array $data, ?int $actorId = null): FinancialYear
    {
        return DB::transaction(function () use ($school, $data): FinancialYear {
            abort_if($school->financialYears()->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->exists(), 422, 'The financial year overlaps an existing financial year.');
            if ($data['is_current'] ?? false) {
                $school->financialYears()->where('is_current', true)->update(['is_current' => false]);
            }

            return $school->financialYears()->create([
                'name' => $data['name'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'status' => 'open',
                'is_current' => $data['is_current'] ?? false,
                'closed_by' => null,
                'closed_at' => null,
            ]);
        });
    }

    public function accountingPeriods(School $school, array $filters): Collection
    {
        return $school->accountingPeriods()->with('financialYear:id,name')->when($filters['financial_year_id'] ?? null, fn (Builder $query, $yearId): Builder => $query->where('financial_year_id', $yearId))->orderBy('starts_on')->get();
    }

    public function storeAccountingPeriod(School $school, array $data): AccountingPeriod
    {
        $year = $school->financialYears()->findOrFail($data['financial_year_id']);
        $startsOn = Carbon::parse($data['starts_on']);
        $endsOn = Carbon::parse($data['ends_on']);
        abort_if($startsOn->lt($year->starts_on) || $endsOn->gt($year->ends_on), 422, 'The accounting period must be within the financial year.');
        abort_if($year->periods()->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->exists(), 422, 'The accounting period overlaps an existing period.');

        return $school->accountingPeriods()->create([
            'financial_year_id' => $year->getKey(),
            'name' => $data['name'],
            'starts_on' => $data['starts_on'],
            'ends_on' => $data['ends_on'],
            'status' => 'open',
        ])->load('financialYear:id,name');
    }

    public function journalEntries(School $school, array $filters): LengthAwarePaginator
    {
        $query = $school->journalEntries()->with([
            'lines.account:id,name,code,account_type',
            'financialYear:id,name',
            'accountingPeriod:id,name',
        ]);

        foreach (['status', 'financial_year_id', 'accounting_period_id'] as $filter) {
            if (! empty($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate('entry_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('entry_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(fn (Builder $entryQuery): Builder => $entryQuery
                ->where('entry_number', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%"));
        }

        return $query->orderByDesc('entry_date')->orderByDesc('id')->paginate($this->perPage($filters));
    }

    public function createJournalEntry(School $school, array $data, ?int $actorId = null): JournalEntry
    {
        return DB::transaction(function () use ($school, $data, $actorId): JournalEntry {
            $period = $school->accountingPeriods()->with('financialYear')->findOrFail($data['accounting_period_id']);
            $year = $school->financialYears()->lockForUpdate()->findOrFail($data['financial_year_id']);
            $entryDate = Carbon::parse($data['entry_date']);
            abort_if($period->financial_year_id !== $year->getKey(), 422, 'The accounting period does not belong to the financial year.');
            abort_if($period->status !== 'open' || $year->status !== 'open', 422, 'The accounting period is closed.');
            abort_if($entryDate->lt($period->starts_on) || $entryDate->gt($period->ends_on), 422, 'The entry date must be within the accounting period.');

            $lines = $this->normalizeLines($school, $data['lines']);
            $this->assertBalanced($lines);
            $sequence = ((int) $year->journalEntries()->max('sequence')) + 1;
            $entryNumber = 'JE-'.Str::upper(Str::slug($year->name, '-')).'-'.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
            $entry = $school->journalEntries()->create([
                'financial_year_id' => $year->getKey(),
                'accounting_period_id' => $period->getKey(),
                'sequence' => $sequence,
                'entry_number' => $entryNumber,
                'entry_date' => $data['entry_date'],
                'description' => $data['description'],
                'reference_type' => $data['reference_type'] ?? null,
                'reference_id' => $data['reference_id'] ?? null,
                'status' => 'draft',
                'created_by' => $actorId,
            ]);
            $entry->lines()->createMany($lines);

            return $entry->load(['lines.account', 'financialYear', 'accountingPeriod']);
        });
    }

    public function postJournalEntry(School $school, int $entryId, ?int $actorId = null): JournalEntry
    {
        return DB::transaction(function () use ($school, $entryId, $actorId): JournalEntry {
            $entry = $school->journalEntries()->with(['lines', 'accountingPeriod', 'financialYear'])->lockForUpdate()->findOrFail($entryId);
            if ($entry->status === 'posted') {
                return $entry->load(['lines.account', 'financialYear', 'accountingPeriod']);
            }
            abort_if($entry->status !== 'draft', 409, 'Only draft journal entries can be posted.');
            abort_if($entry->accountingPeriod->status !== 'open' || $entry->financialYear->status !== 'open', 409, 'The accounting period is closed.');
            $this->assertBalanced($entry->lines->map(fn ($line): array => $line->toArray())->all());
            $entry->update(['status' => 'posted', 'posted_by' => $actorId, 'posted_at' => now()]);
            $this->markSourceAsPosted($entry);

            return $entry->refresh()->load(['lines.account', 'financialYear', 'accountingPeriod']);
        });
    }

    public function reverseJournalEntry(School $school, int $entryId, ?int $actorId = null): JournalEntry
    {
        return DB::transaction(function () use ($school, $entryId, $actorId): JournalEntry {
            $entry = $school->journalEntries()->with(['lines', 'financialYear', 'accountingPeriod'])->lockForUpdate()->findOrFail($entryId);
            abort_if($entry->status !== 'posted', 409, 'Only posted journal entries can be reversed.');
            abort_if($entry->reversals()->exists(), 409, 'This journal entry has already been reversed.');
            abort_if($entry->accountingPeriod->status !== 'open' || $entry->financialYear->status !== 'open', 409, 'The accounting period is closed.');

            $reversal = $this->createJournalEntry($school, [
                'financial_year_id' => $entry->financial_year_id,
                'accounting_period_id' => $entry->accounting_period_id,
                'entry_date' => $entry->entry_date->toDateString(),
                'description' => 'Reversal of '.$entry->entry_number.': '.$entry->description,
                'reference_type' => 'journal_reversal',
                'reference_id' => $entry->getKey(),
                'lines' => $entry->lines->map(fn ($line): array => [
                    'chart_of_account_id' => $line->chart_of_account_id,
                    'debit' => Money::fromMinor((int) $line->credit_minor),
                    'credit' => Money::fromMinor((int) $line->debit_minor),
                    'description' => 'Reversal of '.$entry->entry_number,
                ])->all(),
            ], $actorId);
            $reversal = $this->postJournalEntry($school, $reversal->getKey(), $actorId);
            $entry->update(['status' => 'reversed', 'reversed_by' => $actorId, 'reversed_at' => now()]);

            return $reversal;
        });
    }

    public function expenses(School $school, array $filters): LengthAwarePaginator
    {
        $query = $school->expenses()->with(['category:id,name,code', 'branch:id,name', 'journalEntry:id,entry_number,status']);

        return $this->filterDated($query, $filters, 'expense_date')->orderByDesc('expense_date')->orderByDesc('id')->paginate($this->perPage($filters));
    }

    public function createExpense(School $school, array $data, ?int $actorId = null): Expense
    {
        return DB::transaction(function () use ($school, $data, $actorId): Expense {
            $category = $school->expenseCategories()->with('account')->findOrFail($data['expense_category_id']);
            $debitAccountId = $data['expense_account_id'] ?? $category->chart_of_account_id;
            abort_unless($debitAccountId, 422, 'The expense category must have a chart-of-account mapping.');
            $this->activeAccounts($school, [$debitAccountId, $data['credit_account_id']]);
            $amount = Money::toMinor($data['amount']);
            $expense = $school->expenses()->create([
                'branch_id' => $data['branch_id'] ?? null,
                'expense_category_id' => $category->getKey(),
                'expense_number' => $data['expense_number'],
                'vendor_name' => $data['vendor_name'] ?? null,
                'description' => $data['description'],
                'amount_minor' => $amount,
                'currency' => strtoupper($data['currency'] ?? $school->currency ?? 'INR'),
                'expense_date' => $data['expense_date'],
                'status' => $data['status'] ?? 'draft',
                'attachments' => $data['attachments'] ?? null,
                'created_by' => $actorId,
                'approved_by' => in_array($data['status'] ?? 'draft', ['approved', 'posted'], true) ? $actorId : null,
                'approved_at' => in_array($data['status'] ?? 'draft', ['approved', 'posted'], true) ? now() : null,
            ]);
            $entry = $this->createJournalEntry($school, [
                'financial_year_id' => $data['financial_year_id'],
                'accounting_period_id' => $data['accounting_period_id'],
                'entry_date' => $data['expense_date'],
                'description' => $data['description'],
                'reference_type' => Expense::class,
                'reference_id' => $expense->getKey(),
                'lines' => [
                    ['chart_of_account_id' => $debitAccountId, 'debit' => Money::fromMinor($amount), 'credit' => '0.00'],
                    ['chart_of_account_id' => $data['credit_account_id'], 'debit' => '0.00', 'credit' => Money::fromMinor($amount)],
                ],
            ], $actorId);
            $expense->update(['journal_entry_id' => $entry->getKey()]);
            if (($data['status'] ?? 'draft') === 'posted') {
                $this->postJournalEntry($school, $entry->getKey(), $actorId);
            }

            return $expense->refresh()->load(['category', 'branch', 'journalEntry']);
        });
    }

    public function income(School $school, array $filters): LengthAwarePaginator
    {
        $query = $school->incomeRecords()->with(['category:id,name,code', 'branch:id,name', 'journalEntry:id,entry_number,status']);

        return $this->filterDated($query, $filters, 'income_date')->orderByDesc('income_date')->orderByDesc('id')->paginate($this->perPage($filters));
    }

    public function createIncome(School $school, array $data, ?int $actorId = null): IncomeRecord
    {
        return DB::transaction(function () use ($school, $data, $actorId): IncomeRecord {
            $category = $school->incomeCategories()->with('account')->findOrFail($data['income_category_id']);
            $creditAccountId = $data['income_account_id'] ?? $category->chart_of_account_id;
            abort_unless($creditAccountId, 422, 'The income category must have a chart-of-account mapping.');
            $this->activeAccounts($school, [$creditAccountId, $data['debit_account_id']]);
            $amount = Money::toMinor($data['amount']);
            $income = $school->incomeRecords()->create([
                'branch_id' => $data['branch_id'] ?? null,
                'income_category_id' => $category->getKey(),
                'income_number' => $data['income_number'],
                'source' => $data['source'] ?? null,
                'description' => $data['description'],
                'amount_minor' => $amount,
                'currency' => strtoupper($data['currency'] ?? $school->currency ?? 'INR'),
                'income_date' => $data['income_date'],
                'status' => $data['status'] ?? 'draft',
                'created_by' => $actorId,
                'received_by' => in_array($data['status'] ?? 'draft', ['approved', 'posted'], true) ? $actorId : null,
            ]);
            $entry = $this->createJournalEntry($school, [
                'financial_year_id' => $data['financial_year_id'],
                'accounting_period_id' => $data['accounting_period_id'],
                'entry_date' => $data['income_date'],
                'description' => $data['description'],
                'reference_type' => IncomeRecord::class,
                'reference_id' => $income->getKey(),
                'lines' => [
                    ['chart_of_account_id' => $data['debit_account_id'], 'debit' => Money::fromMinor($amount), 'credit' => '0.00'],
                    ['chart_of_account_id' => $creditAccountId, 'debit' => '0.00', 'credit' => Money::fromMinor($amount)],
                ],
            ], $actorId);
            $income->update(['journal_entry_id' => $entry->getKey()]);
            if (($data['status'] ?? 'draft') === 'posted') {
                $this->postJournalEntry($school, $entry->getKey(), $actorId);
            }

            return $income->refresh()->load(['category', 'branch', 'journalEntry']);
        });
    }

    public function generalLedger(School $school, array $filters): LengthAwarePaginator
    {
        return JournalEntryLine::query()->with(['account:id,name,code,account_type', 'journalEntry:id,entry_number,entry_date,description,status'])->where('school_id', $school->getKey())->whereHas('journalEntry', function (Builder $entryQuery) use ($filters): void {
            $entryQuery->where('status', 'posted');
            if (! empty($filters['financial_year_id'])) {
                $entryQuery->where('financial_year_id', $filters['financial_year_id']);
            }
            if (! empty($filters['accounting_period_id'])) {
                $entryQuery->where('accounting_period_id', $filters['accounting_period_id']);
            }
            if (! empty($filters['date_from'])) {
                $entryQuery->whereDate('entry_date', '>=', $filters['date_from']);
            }
            if (! empty($filters['date_to'])) {
                $entryQuery->whereDate('entry_date', '<=', $filters['date_to']);
            }
        })->orderByDesc('id')->paginate($this->perPage($filters));
    }

    /** @return array<string, mixed> */
    public function trialBalance(School $school, array $filters): array
    {
        $rows = $this->accountBalances($school, $filters);
        $totalDebits = $rows->sum('debit_minor');
        $totalCredits = $rows->sum('credit_minor');

        return ['accounts' => $this->formatBalances($rows), 'total_debit' => Money::fromMinor($totalDebits), 'total_credit' => Money::fromMinor($totalCredits), 'balanced' => $totalDebits === $totalCredits];
    }

    /** @return array<string, mixed> */
    public function profitLoss(School $school, array $filters): array
    {
        $rows = $this->accountBalances($school, $filters, ['income', 'expense']);
        $income = $rows->where('account_type', 'income')->sum(fn ($row): int => (int) $row->credit_minor - (int) $row->debit_minor);
        $expenses = $rows->where('account_type', 'expense')->sum(fn ($row): int => (int) $row->debit_minor - (int) $row->credit_minor);

        return ['income' => Money::fromMinor($income), 'expenses' => Money::fromMinor($expenses), 'net_profit' => Money::fromMinor($income - $expenses), 'accounts' => $this->formatBalances($rows, true)];
    }

    /** @return array<string, mixed> */
    public function balanceSheet(School $school, array $filters): array
    {
        $rows = $this->accountBalances($school, $filters, ['asset', 'liability', 'equity']);
        $assets = $rows->where('account_type', 'asset')->sum(fn ($row): int => (int) $row->debit_minor - (int) $row->credit_minor);
        $liabilities = $rows->where('account_type', 'liability')->sum(fn ($row): int => (int) $row->credit_minor - (int) $row->debit_minor);
        $equity = $rows->where('account_type', 'equity')->sum(fn ($row): int => (int) $row->credit_minor - (int) $row->debit_minor);

        return ['assets' => Money::fromMinor($assets), 'liabilities' => Money::fromMinor($liabilities), 'equity' => Money::fromMinor($equity), 'accounts' => $this->formatBalances($rows, true)];
    }

    /** @return array<string, mixed> */
    public function cashFlow(School $school, array $filters): array
    {
        $query = $school->bankTransactions();
        if (! empty($filters['date_from'])) {
            $query->whereDate('transaction_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('transaction_date', '<=', $filters['date_to']);
        }
        $inflow = (int) (clone $query)->where('direction', 'inflow')->sum('amount_minor');
        $outflow = (int) (clone $query)->where('direction', 'outflow')->sum('amount_minor');

        return ['inflow' => Money::fromMinor($inflow), 'outflow' => Money::fromMinor($outflow), 'net_cash_flow' => Money::fromMinor($inflow - $outflow), 'transactions' => $query->with('bankAccount:id,name')->latest('transaction_date')->latest('id')->limit(100)->get()];
    }

    public function closePeriod(School $school, int $periodId, ?int $actorId = null): AccountingPeriod
    {
        return DB::transaction(function () use ($school, $periodId, $actorId): AccountingPeriod {
            $period = $school->accountingPeriods()->with('financialYear')->lockForUpdate()->findOrFail($periodId);
            abort_if($period->status === 'closed', 409, 'The accounting period is already closed.');
            abort_if($period->journalEntries()->where('status', 'draft')->exists(), 409, 'Draft journal entries must be posted or removed before closing the period.');
            $period->update(['status' => 'closed', 'closed_by' => $actorId, 'closed_at' => now()]);
            $year = $period->financialYear;
            if ($year->periods()->where('status', '!=', 'closed')->doesntExist()) {
                $year->update(['status' => 'closed', 'is_current' => false, 'closed_by' => $actorId, 'closed_at' => now()]);
            }

            return $period->refresh()->load('financialYear');
        });
    }

    public function budgets(School $school, array $filters): LengthAwarePaginator
    {
        $query = $school->budgets()->with(['account:id,name,code,account_type', 'financialYear:id,name', 'accountingPeriod:id,name']);
        foreach (['financial_year_id', 'accounting_period_id', 'chart_of_account_id', 'status'] as $filter) {
            if (! empty($filters[$filter])) {
                $query->where($filter, $filters[$filter]);
            }
        }

        return $query->orderByDesc('id')->paginate($this->perPage($filters));
    }

    public function storeBudget(School $school, array $data): Budget
    {
        $year = $school->financialYears()->findOrFail($data['financial_year_id']);
        $account = $school->chartOfAccounts()->whereKey($data['chart_of_account_id'])->where('is_active', true)->firstOrFail();
        if (! empty($data['accounting_period_id'])) {
            $period = $school->accountingPeriods()->findOrFail($data['accounting_period_id']);
            abort_if($period->financial_year_id !== $year->getKey(), 422, 'The accounting period does not belong to the financial year.');
        }

        return $school->budgets()->create([
            'financial_year_id' => $year->getKey(),
            'accounting_period_id' => $data['accounting_period_id'] ?? null,
            'chart_of_account_id' => $account->getKey(),
            'allocated_amount_minor' => Money::toMinor($data['allocated_amount']),
            'spent_amount_minor' => 0,
            'currency' => strtoupper($data['currency'] ?? $school->currency ?? 'INR'),
            'status' => $data['status'] ?? 'draft',
            'notes' => $data['notes'] ?? null,
        ])->load(['account', 'financialYear', 'accountingPeriod']);
    }

    public function bankAccounts(School $school): Collection
    {
        return $school->bankAccounts()->with('account:id,name,code')->where('is_active', true)->orderBy('name')->get();
    }

    public function createBankAccount(School $school, array $data): BankAccount
    {
        $account = $school->chartOfAccounts()->whereKey($data['chart_of_account_id'])->where('account_type', 'asset')->firstOrFail();

        return $school->bankAccounts()->create([
            'chart_of_account_id' => $account->getKey(),
            'name' => $data['name'],
            'bank_name' => $data['bank_name'],
            'account_number' => $data['account_number'],
            'currency' => strtoupper($data['currency'] ?? $school->currency ?? 'INR'),
            'opening_balance_minor' => Money::toMinor($data['opening_balance'] ?? 0),
            'is_active' => $data['is_active'] ?? true,
        ])->load('account');
    }

    public function createBankReconciliation(School $school, array $data, ?int $actorId = null): BankReconciliation
    {
        $bankAccount = $school->bankAccounts()->findOrFail($data['bank_account_id']);

        return $school->bankReconciliations()->create([
            'bank_account_id' => $bankAccount->getKey(),
            'statement_starts_on' => $data['statement_starts_on'],
            'statement_ends_on' => $data['statement_ends_on'],
            'opening_balance_minor' => Money::toMinor($data['opening_balance']),
            'closing_balance_minor' => Money::toMinor($data['closing_balance']),
            'status' => 'draft',
            'created_by' => $actorId,
        ])->load('bankAccount');
    }

    public function bankReconciliations(School $school, array $filters): LengthAwarePaginator
    {
        $query = $school->bankReconciliations()->with('bankAccount:id,name,bank_name,currency')->when($filters['status'] ?? null, fn (Builder $builder, string $status): Builder => $builder->where('status', $status));

        return $query->orderByDesc('statement_ends_on')->orderByDesc('id')->paginate($this->perPage($filters));
    }

    public function bankTransactions(School $school, array $filters): LengthAwarePaginator
    {
        $query = $school->bankTransactions()->with('bankAccount:id,name')->when($filters['bank_account_id'] ?? null, fn (Builder $builder, $accountId): Builder => $builder->where('bank_account_id', $accountId))->when($filters['status'] ?? null, fn (Builder $builder, string $status): Builder => $builder->where('status', $status));
        if (! empty($filters['date_from'])) {
            $query->whereDate('transaction_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('transaction_date', '<=', $filters['date_to']);
        }

        return $query->orderByDesc('transaction_date')->orderByDesc('id')->paginate($this->perPage($filters));
    }

    public function recordBankTransaction(School $school, array $data): BankTransaction
    {
        $bankAccount = $school->bankAccounts()->findOrFail($data['bank_account_id']);
        $reconciliation = ! empty($data['bank_reconciliation_id']) ? $school->bankReconciliations()->findOrFail($data['bank_reconciliation_id']) : null;
        abort_if($reconciliation && $reconciliation->bank_account_id !== $bankAccount->getKey(), 422, 'The reconciliation must belong to the selected bank account.');

        return $school->bankTransactions()->create([
            'bank_account_id' => $bankAccount->getKey(),
            'bank_reconciliation_id' => $reconciliation?->getKey(),
            'journal_entry_line_id' => $data['journal_entry_line_id'] ?? null,
            'transaction_date' => $data['transaction_date'],
            'external_id' => $data['external_id'] ?? null,
            'reference' => $data['reference'] ?? null,
            'description' => $data['description'] ?? null,
            'amount_minor' => Money::toMinor($data['amount']),
            'direction' => $data['direction'],
            'status' => $reconciliation ? 'matched' : 'unmatched',
            'source' => $data['source'] ?? 'statement',
            'raw_payload' => $data['raw_payload'] ?? null,
        ])->load('bankAccount');
    }

    private function normalizeLines(School $school, array $lines): array
    {
        $accountIds = collect($lines)->pluck('chart_of_account_id')->map(fn ($id): int => (int) $id)->unique();
        $accounts = $school->chartOfAccounts()->whereIn('id', $accountIds)->where('is_active', true)->pluck('id');
        abort_if($accounts->count() !== $accountIds->count(), 422, 'Every journal line must use an active account from this school.');

        return collect($lines)->map(function (array $line) use ($school): array {
            $debitMinor = Money::toMinor($line['debit'] ?? $line['debit_amount'] ?? 0);
            $creditMinor = Money::toMinor($line['credit'] ?? $line['credit_amount'] ?? 0);
            abort_if(($debitMinor > 0) === ($creditMinor > 0), 422, 'Each journal line must contain either a debit or a credit amount.');

            return ['school_id' => $school->getKey(), 'chart_of_account_id' => (int) $line['chart_of_account_id'], 'description' => $line['description'] ?? null, 'debit_minor' => $debitMinor, 'credit_minor' => $creditMinor];
        })->all();
    }

    private function assertBalanced(array $lines): void
    {
        $debits = array_sum(array_map(fn (array $line): int => (int) ($line['debit_minor'] ?? 0), $lines));
        $credits = array_sum(array_map(fn (array $line): int => (int) ($line['credit_minor'] ?? 0), $lines));
        abort_if($debits <= 0 || $debits !== $credits, 422, 'Journal entry debits and credits must be equal and greater than zero.');
    }

    private function activeAccounts(School $school, array $accountIds): void
    {
        $ids = collect($accountIds)->map(fn ($id): int => (int) $id)->unique();
        abort_if($ids->contains(0) || $school->chartOfAccounts()->whereIn('id', $ids)->where('is_active', true)->count() !== $ids->count(), 422, 'Every finance transaction account must be active and belong to this school.');
    }

    private function markSourceAsPosted(JournalEntry $entry): void
    {
        if ($entry->reference_type === Expense::class) {
            Expense::query()->where('school_id', $entry->school_id)->where('journal_entry_id', $entry->getKey())->update(['status' => 'posted']);
        }
        if ($entry->reference_type === IncomeRecord::class) {
            IncomeRecord::query()->where('school_id', $entry->school_id)->where('journal_entry_id', $entry->getKey())->update(['status' => 'posted']);
        }
    }

    private function filterDated(Builder $query, array $filters, string $column): Builder
    {
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['date_from'])) {
            $query->whereDate($column, '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate($column, '<=', $filters['date_to']);
        }

        return $query;
    }

    private function accountBalances(School $school, array $filters, array $types = []): Collection
    {
        return ChartOfAccount::query()->where('chart_of_accounts.school_id', $school->getKey())->when($types !== [], fn (Builder $query): Builder => $query->whereIn('account_type', $types))->withSum(['journalEntryLines as debit_minor' => function (Builder $query) use ($filters): void {
            $query->whereHas('journalEntry', function (Builder $entryQuery) use ($filters): void {
                $entryQuery->where('status', 'posted');
                if (! empty($filters['financial_year_id'])) {
                    $entryQuery->where('financial_year_id', $filters['financial_year_id']);
                }
                if (! empty($filters['accounting_period_id'])) {
                    $entryQuery->where('accounting_period_id', $filters['accounting_period_id']);
                }
                if (! empty($filters['date_from'])) {
                    $entryQuery->whereDate('entry_date', '>=', $filters['date_from']);
                }
                if (! empty($filters['date_to'])) {
                    $entryQuery->whereDate('entry_date', '<=', $filters['date_to']);
                }
            });
        }], 'debit_minor')->withSum(['journalEntryLines as credit_minor' => function (Builder $query) use ($filters): void {
            $query->whereHas('journalEntry', function (Builder $entryQuery) use ($filters): void {
                $entryQuery->where('status', 'posted');
                if (! empty($filters['financial_year_id'])) {
                    $entryQuery->where('financial_year_id', $filters['financial_year_id']);
                }
                if (! empty($filters['accounting_period_id'])) {
                    $entryQuery->where('accounting_period_id', $filters['accounting_period_id']);
                }
                if (! empty($filters['date_from'])) {
                    $entryQuery->whereDate('entry_date', '>=', $filters['date_from']);
                }
                if (! empty($filters['date_to'])) {
                    $entryQuery->whereDate('entry_date', '<=', $filters['date_to']);
                }
            });
        }], 'credit_minor')->orderBy('code')->get();
    }

    /** @return array<int, array<string, mixed>> */
    private function formatBalances(Collection $rows, bool $includeZero = false): array
    {
        return $rows->filter(fn ($row): bool => $includeZero || (int) $row->debit_minor !== 0 || (int) $row->credit_minor !== 0)->map(fn ($row): array => [
            'account_id' => $row->getKey(),
            'code' => $row->code,
            'name' => $row->name,
            'account_type' => $row->account_type,
            'debit' => Money::fromMinor((int) $row->debit_minor),
            'credit' => Money::fromMinor((int) $row->credit_minor),
            'balance' => Money::fromMinor($this->accountBalance($row)),
        ])->values()->all();
    }

    private function accountBalance(ChartOfAccount $account): int
    {
        return in_array($account->account_type, ['income', 'liability', 'equity'], true)
            ? (int) $account->credit_minor - (int) $account->debit_minor
            : (int) $account->debit_minor - (int) $account->credit_minor;
    }

    private function perPage(array $filters): int
    {
        return min(max((int) ($filters['per_page'] ?? 25), 10), 100);
    }
}
