<?php

namespace App\Http\Controllers;

use App\Models\ChartOfAccount;
use App\Models\Expense;
use App\Models\FeeCategory;
use App\Models\FeeInvoice;
use App\Models\FeeStructure;
use App\Models\FeeTransaction;
use App\Models\IncomeRecord;
use App\Models\JournalEntry;
use App\Models\PaymentReconciliation;
use App\Models\RefundRequest;
use App\Models\Scholarship;
use App\Models\School;
use App\Support\CurrencySymbol;
use App\Support\Money;
use App\Support\SchoolWorkspace;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function index(): View
    {
        return $this->render('dashboard');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    private function render(string $screen): View
    {
        $school = $this->workspace->current();
        $invoices = $school->exists ? $school->feeInvoices()->with('student:id,admission_number,first_name,last_name,class_name,section')->latest('due_date')->get() : collect();
        $activeInvoices = $invoices->reject(fn (FeeInvoice $invoice): bool => in_array($invoice->status, ['draft', 'cancelled'], true))->values();
        $transactions = $school->exists ? FeeTransaction::query()->where('school_id', $school->getKey())->with('invoice.student:id,admission_number,first_name,last_name,class_name,section')->latest('paid_at')->get() : collect();
        $billed = $activeInvoices->sum(fn (FeeInvoice $invoice): int => Money::toMinor($invoice->total));
        $collected = $activeInvoices->sum(fn (FeeInvoice $invoice): int => Money::toMinor($invoice->amount_paid));
        $outstanding = max($billed - $collected, 0);
        $overdue = $activeInvoices->filter(fn (FeeInvoice $invoice): bool => $this->isOverdue($invoice))->sum(fn (FeeInvoice $invoice): int => max(Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid), 0));
        $collectionRate = $this->percentage($collected, $billed);
        $academicYear = $school->exists ? ($school->academicYears()->where('is_current', true)->value('name') ?: 'No academic year configured') : 'No academic year configured';
        $branches = $school->exists ? $school->branches()->orderBy('name')->pluck('name')->all() : [];
        $classOptions = $activeInvoices->map(fn (FeeInvoice $invoice): ?string => $invoice->student?->class_name)->filter()->unique()->sort()->values()->all();
        $openInvoices = $activeInvoices->filter(fn (FeeInvoice $invoice): bool => $this->hasBalance($invoice));
        $studentsWithBalance = $openInvoices->pluck('student_id')->unique()->count();
        $outstandingInvoices = $openInvoices->count();
        $overdueInvoices = $activeInvoices->filter(fn (FeeInvoice $invoice): bool => $this->isOverdue($invoice))->count();
        $financeSnapshot = $this->financeSnapshot($school, $screen);
        $refunds = $financeSnapshot['refunds'];
        $scholarships = $this->scholarships($school);
        $receipt = $this->receipt($transactions->first(), $school);

        return view('finance.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'finance',

            'feeSummary' => [
                ['label' => 'Total fees', 'value' => $this->money($billed, $school), 'hint' => 'Billed from invoices', 'tone' => 'indigo', 'icon' => 'calculator'],
                ['label' => 'Collected', 'value' => $this->money($collected, $school), 'hint' => $billed > 0 ? $collectionRate.'% collected' : 'No payments recorded', 'tone' => 'green', 'icon' => 'check'],
                ['label' => 'Outstanding', 'value' => $this->money($outstanding, $school), 'hint' => $invoices->count().' invoices', 'tone' => 'orange', 'icon' => 'report'],
                ['label' => 'Overdue', 'value' => $this->money($overdue, $school), 'hint' => 'Based on invoice status', 'tone' => 'red', 'icon' => 'warning'],
            ],
            'feeTransactions' => $this->transactions($transactions, $school),
            'collectionProgress' => ['rate' => $collectionRate, 'collected' => $this->money($collected, $school), 'outstanding' => $this->money($outstanding, $school), 'overdue' => $this->money($overdue, $school)],
            'feeCategoryBars' => $this->feeCategoryBars($activeInvoices, $school),
            'transactionCount' => $transactions->count(),
            'academicYear' => $academicYear,
            'branchOptions' => $branches,
            'classOptions' => $classOptions,
            'outstandingSummary' => ['students' => $studentsWithBalance, 'invoices' => $outstandingInvoices, 'overdueInvoices' => $overdueInvoices, 'rate' => $collectionRate],
            'accountSummary' => ['cash' => $this->money($collected, $school), 'income' => $this->money($collected + $financeSnapshot['income_total'], $school), 'expenses' => $this->money($financeSnapshot['expense_total'], $school)],
            'reconciliationSummary' => $financeSnapshot['reconciliationSummary'],
            'feeCategories' => $this->feeCategories($school), 'feeStructures' => $this->feeStructures($school),
            'collectionRows' => $this->collectionRows($activeInvoices, $school),
            'invoices' => $this->invoices($invoices, $school),
            'receipt' => $receipt,
            'receiptDateValue' => $this->receiptDateValue($receipt['date'] ?? null),
            'schoolInitials' => $this->initials($school->name),
            'outstandingRows' => $this->outstandingRows($activeInvoices, $school),
            'refunds' => $refunds, 'refundSummary' => $this->reviewSummary($refunds), 'scholarships' => $scholarships, 'scholarshipSummary' => $this->reviewSummary($scholarships), 'scholarshipDiscountTotal' => $this->scholarshipDiscountTotal($school), 'incomeRows' => $financeSnapshot['incomeRows'], 'expenseRows' => $financeSnapshot['expenseRows'],
            'accounts' => $financeSnapshot['accounts'], 'ledgerRows' => $financeSnapshot['ledgerRows'], 'reconciliationRows' => $financeSnapshot['reconciliationRows'], 'reportRows' => $financeSnapshot['reportRows'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function financeSnapshot(School $school, string $screen): array
    {
        $empty = [
            'accounts' => [], 'ledgerRows' => [], 'incomeRows' => [], 'expenseRows' => [], 'refunds' => [], 'reconciliationRows' => [],
            'reportRows' => $this->reportRows(), 'income_total' => 0, 'expense_total' => 0,
            'reconciliationSummary' => ['matched' => 0, 'unmatched' => 0, 'missing' => 0, 'rate' => 0],
        ];

        if (! $school->exists) {
            return $empty;
        }

        $accounts = $screen === 'accounts' ? $this->accountRows($school) : [];
        $ledgerRows = $screen === 'accounts' ? $this->ledgerRows($school) : [];
        $incomeRows = $screen === 'income' ? $this->incomeRows($school) : [];
        $expenseRows = $screen === 'expenses' ? $this->expenseRows($school) : [];
        $refunds = $screen === 'refunds' ? $this->refundRows($school) : [];
        $reconciliationRows = $screen === 'reconciliation' ? $this->reconciliationRows($school) : [];
        $matched = collect($reconciliationRows)->where('status_key', 'matched')->count();
        $reconciliationCount = count($reconciliationRows);
        $incomeTotal = in_array($screen, ['dashboard', 'accounts', 'reports'], true) ? $this->postedIncomeTotal($school) : (int) collect($incomeRows)->where('status_key', 'posted')->sum('amount_minor');
        $expenseTotal = in_array($screen, ['dashboard', 'accounts', 'reports'], true) ? $this->postedExpenseTotal($school) : (int) collect($expenseRows)->where('status_key', 'posted')->sum('amount_minor');

        return [
            'accounts' => $accounts,
            'ledgerRows' => $ledgerRows,
            'incomeRows' => $incomeRows,
            'expenseRows' => $expenseRows,
            'refunds' => $refunds,
            'reconciliationRows' => collect($reconciliationRows)->map(fn (array $row): array => collect($row)->except('status_key')->all())->all(),
            'reportRows' => $this->reportRows(),
            'income_total' => $incomeTotal,
            'expense_total' => $expenseTotal,
            'reconciliationSummary' => [
                'matched' => $matched,
                'unmatched' => $reconciliationCount - $matched,
                'missing' => 0,
                'rate' => $reconciliationCount > 0 ? round($matched * 100 / $reconciliationCount) : 0,
            ],
        ];
    }

    private function postedIncomeTotal(School $school): int
    {
        if (! Schema::hasTable('income_records')) {
            return 0;
        }

        return (int) IncomeRecord::query()->where('school_id', $school->getKey())->where('status', 'posted')->sum('amount_minor');
    }

    private function postedExpenseTotal(School $school): int
    {
        if (! Schema::hasTable('expenses')) {
            return 0;
        }

        return (int) Expense::query()->where('school_id', $school->getKey())->where('status', 'posted')->sum('amount_minor');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function accountRows(School $school): array
    {
        if (! Schema::hasTable('chart_of_accounts') || ! Schema::hasTable('journal_entry_lines') || ! Schema::hasTable('journal_entries')) {
            return [];
        }

        return ChartOfAccount::query()->with(['journalEntryLines.journalEntry'])->where('school_id', $school->getKey())->where('is_active', true)->orderBy('code')->get()->map(function (ChartOfAccount $account) use ($school): array {
            $postedLines = $account->journalEntryLines->filter(fn ($line): bool => $line->journalEntry?->status === 'posted');
            $debit = (int) $postedLines->sum('debit_minor');
            $credit = (int) $postedLines->sum('credit_minor');
            $balance = in_array($account->account_type, ['income', 'liability', 'equity'], true) ? $credit - $debit : $debit - $credit;

            return [
                'id' => $account->getKey(),
                'code' => $account->code,
                'name' => $account->name,
                'type' => ucfirst($account->account_type),
                'debit' => $this->money($debit, $school),
                'credit' => $this->money($credit, $school),
                'balance' => $this->money($balance, $school),
                'tone' => $account->account_type,
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ledgerRows(School $school): array
    {
        if (! Schema::hasTable('journal_entries') || ! Schema::hasTable('journal_entry_lines')) {
            return [];
        }

        return JournalEntry::query()->with('lines')->where('school_id', $school->getKey())->where('status', 'posted')->latest('entry_date')->latest('id')->limit(8)->get()->map(function (JournalEntry $entry) use ($school): array {
            $debit = (int) $entry->lines->sum('debit_minor');
            $credit = (int) $entry->lines->sum('credit_minor');

            return [
                'date' => $entry->entry_date?->format('d M Y') ?: '—',
                'description' => $entry->description,
                'reference' => $entry->entry_number,
                'debit' => $this->money($debit, $school),
                'credit' => $this->money($credit, $school),
                'direction' => $debit > 0 ? 'debit' : 'credit',
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function incomeRows(School $school): array
    {
        if (! Schema::hasTable('income_records')) {
            return [];
        }

        return IncomeRecord::query()->with(['category', 'journalEntry.lines.account'])->where('school_id', $school->getKey())->latest('income_date')->latest('id')->limit(100)->get()->map(function (IncomeRecord $income) use ($school): array {
            $account = $income->journalEntry?->lines->first(fn ($line): bool => (int) $line->credit_minor > 0)?->account?->name ?: '—';

            return [
                'category' => $income->category?->name ?: 'Uncategorised',
                'reference' => $income->income_number,
                'amount' => $this->money((int) $income->amount_minor, $school),
                'amount_minor' => (int) $income->amount_minor,
                'date' => $income->income_date?->format('d M Y') ?: '—',
                'account' => $account,
                'status' => ucfirst(str_replace('_', ' ', $income->status)),
                'status_key' => $income->status,
                'tone' => $this->tone($income->status),
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function expenseRows(School $school): array
    {
        if (! Schema::hasTable('expenses')) {
            return [];
        }

        return Expense::query()->with('category')->where('school_id', $school->getKey())->latest('expense_date')->latest('id')->limit(100)->get()->map(function (Expense $expense) use ($school): array {
            return [
                'category' => $expense->category?->name ?: 'Uncategorised',
                'vendor' => $expense->vendor_name ?: '—',
                'amount' => $this->money((int) $expense->amount_minor, $school),
                'amount_minor' => (int) $expense->amount_minor,
                'date' => $expense->expense_date?->format('d M Y') ?: '—',
                'reference' => $expense->expense_number,
                'status' => ucfirst(str_replace('_', ' ', $expense->status)),
                'status_key' => $expense->status,
                'tone' => $this->tone($expense->status),
                'attachments' => is_array($expense->attachments) ? count($expense->attachments) : 0,
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function refundRows(School $school): array
    {
        if (! Schema::hasTable('refund_requests') || ! Schema::hasTable('payments')) {
            return [];
        }

        return RefundRequest::query()->with(['payment.student', 'refund'])->where('school_id', $school->getKey())->latest()->limit(100)->get()->map(function (RefundRequest $refund) use ($school): array {
            $status = $refund->refund?->status ?: $refund->status;
            $documents = $refund->metadata['documents'] ?? [];

            return [
                'id' => $refund->getKey(),
                'refund_id' => $refund->refund?->getKey(),
                'request' => 'RR-'.$refund->getKey(),
                'student' => $refund->payment?->student?->full_name ?: '—',
                'reason' => $refund->reason,
                'amount' => $this->money((int) $refund->amount_minor, $school),
                'requested' => $refund->created_at?->format('d M Y') ?: '—',
                'documents' => is_array($documents) ? count($documents) : 0,
                'status' => ucfirst(str_replace('_', ' ', $status)),
                'tone' => in_array($status, ['approved', 'processed', 'completed'], true) ? 'approved' : ($status === 'rejected' ? 'inactive' : 'pending'),
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function reconciliationRows(School $school): array
    {
        if (! Schema::hasTable('payment_reconciliations') || ! Schema::hasTable('payments')) {
            return [];
        }

        return PaymentReconciliation::query()->with('payment')->where('school_id', $school->getKey())->latest('statement_date')->latest('id')->limit(100)->get()->map(function (PaymentReconciliation $reconciliation): array {
            $status = $reconciliation->status ?: 'unmatched';

            return [
                'date' => $reconciliation->statement_date?->format('d M Y') ?: '—',
                'bank' => $reconciliation->provider,
                'erp' => $reconciliation->payment?->payment_number ?: 'Not linked',
                'reference' => $reconciliation->external_reference,
                'status' => ucfirst(str_replace('_', ' ', $status)),
                'status_key' => $status,
                'tone' => $status === 'matched' ? 'approved' : 'pending',
            ];
        })->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function reportRows(): array
    {
        $updated = now()->format('d M Y');

        return [
            ['name' => 'Fee collection report', 'description' => 'Invoices, payments and outstanding balances.', 'updated' => $updated, 'format' => 'CSV / PDF', 'tone' => 'blue'],
            ['name' => 'Income statement', 'description' => 'Posted income and expense activity.', 'updated' => $updated, 'format' => 'PDF', 'tone' => 'green'],
            ['name' => 'General ledger', 'description' => 'Posted journal entries by account.', 'updated' => $updated, 'format' => 'CSV', 'tone' => 'orange'],
            ['name' => 'Bank reconciliation', 'description' => 'Matched and unmatched payment records.', 'updated' => $updated, 'format' => 'CSV', 'tone' => 'purple'],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{approved: int, pending: int, without_documents: int, total: int}
     */
    private function reviewSummary(array $rows): array
    {
        return [
            'approved' => collect($rows)->whereIn('tone', ['approved', 'active'])->count(),
            'pending' => collect($rows)->where('tone', 'pending')->count(),
            'without_documents' => collect($rows)->filter(fn (array $row): bool => ((int) ($row['documents'] ?? 0)) === 0)->count(),
            'total' => count($rows),
        ];
    }

    private function receiptDateValue(?string $date): string
    {
        return filled($date) && $date !== '—' ? Carbon::parse($date)->format('Y-m-d') : '';
    }

    private function transactions($transactions, School $school): array
    {
        return $transactions->map(fn (FeeTransaction $transaction): array => [
            'receipt' => $transaction->receipt_number,
            'student' => $transaction->invoice?->student?->full_name ?? '—',
            'amount' => $this->money(Money::toMinor($transaction->amount), $school),
            'method' => ucfirst(str_replace('_', ' ', $transaction->payment_method)),
            'date' => $transaction->paid_at?->format('d M Y') ?: '—',
            'status' => 'Paid', 'tone' => 'approved',
        ])->all();
    }

    private function invoices($invoices, School $school): array
    {
        return $invoices->map(function (FeeInvoice $invoice) use ($school): array {
            $status = $this->isOverdue($invoice) ? 'overdue' : $invoice->status;

            return [
                'id' => $invoice->getKey(),
                'number' => $invoice->invoice_number,
                'student' => $invoice->student?->full_name ?? '—',
                'class' => trim(($invoice->student?->class_name ?? '').($invoice->student?->section ? '-'.$invoice->student->section : '')) ?: '—',
                'issued' => $invoice->created_at?->format('d M Y') ?: '—',
                'due' => $invoice->due_date?->format('d M Y') ?: '—',
                'amount' => $this->money(Money::toMinor($invoice->total), $school),
                'balance' => $this->money(max(Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid), 0), $school),
                'status' => $this->statusLabel($status), 'tone' => $this->tone($status),
            ];
        })->all();
    }

    private function collectionRows($invoices, School $school): array
    {
        return $invoices->map(function (FeeInvoice $invoice) use ($school): array {
            $status = $this->isOverdue($invoice) ? 'overdue' : $invoice->status;

            return [
                'id' => $invoice->getKey(),
                'student_id' => $invoice->student_id,
                'student' => $invoice->student?->full_name ?? '—',
                'initials' => $this->initials($invoice->student?->full_name ?? ''),
                'admission' => $invoice->student?->admission_number ?? '—',
                'class' => trim(($invoice->student?->class_name ?? '').($invoice->student?->section ? '-'.$invoice->student->section : '')) ?: '—',
                'invoice' => $invoice->invoice_number,
                'total' => $this->money(Money::toMinor($invoice->total), $school),
                'paid' => $this->money(Money::toMinor($invoice->amount_paid), $school),
                'balance' => $this->money(max(Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid), 0), $school),
                'balance_value' => number_format(max(Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid), 0) / 100, 2, '.', ''),
                'due' => $invoice->due_date?->format('d M Y') ?: '—',
                'status' => $this->statusLabel($status), 'tone' => $this->tone($status),
            ];
        })->all();
    }

    private function outstandingRows($invoices, School $school): array
    {
        return $invoices->filter(fn (FeeInvoice $invoice): bool => $this->hasBalance($invoice))->groupBy(fn (FeeInvoice $invoice): string => $invoice->student?->class_name ?: 'Unassigned')->map(function ($classInvoices, string $class) use ($school): array {
            $due = $classInvoices->sum(fn (FeeInvoice $invoice): int => max(Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid), 0));
            $overdue = $classInvoices->filter(fn (FeeInvoice $invoice): bool => $this->isOverdue($invoice))->sum(fn (FeeInvoice $invoice): int => max(Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid), 0));

            return ['class' => $class, 'students' => (string) $classInvoices->pluck('student_id')->unique()->count(), 'invoices' => (string) $classInvoices->count(), 'due' => $this->money($due, $school), 'overdue' => $this->money($overdue, $school), 'rate' => $this->percentage(max($due - $overdue, 0), $due).'%', 'tone' => $overdue > 0 ? 'warning' : 'active'];
        })->values()->all();
    }

    private function receipt(?FeeTransaction $transaction, School $school): array
    {
        $items = collect($transaction?->invoice?->items ?? [])->map(fn ($item): array => [
            'name' => $item['name'] ?? 'Fee item',
            'amount' => $this->money(Money::toMinor($item['amount'] ?? 0), $school),
        ])->values()->all();

        return [
            'number' => $transaction?->receipt_number ?: '—', 'date' => $transaction?->paid_at?->format('d M Y') ?: '—',
            'student' => $transaction?->invoice?->student?->full_name ?: '—', 'admission' => $transaction?->invoice?->student?->admission_number ?: '—',
            'class' => $transaction?->invoice?->student?->class_name ?: '—', 'method' => $transaction?->payment_method ? ucfirst(str_replace('_', ' ', $transaction->payment_method)) : '—',
            'reference' => $transaction?->reference ?: '—', 'amount' => $this->money(Money::toMinor($transaction?->amount ?: 0), $school), 'items' => $items,
            'status' => $transaction ? 'Paid' : 'Not recorded',
        ];
    }

    private function feeCategoryBars($invoices, School $school): array
    {
        $categories = $invoices->flatMap(fn (FeeInvoice $invoice): array => collect($invoice->items ?? [])->map(fn ($item): array => [
            'name' => $item['name'] ?? 'Other', 'amount' => Money::toMinor($item['amount'] ?? 0),
        ])->all())->groupBy('name')->map(fn ($items, string $name): array => [
            'name' => $name, 'amount' => $this->money($items->sum('amount'), $school), 'rate' => 100, 'tone' => 'blue',
        ])->values();

        return $categories->all();
    }

    private function feeCategories(School $school): array
    {
        if (! $school->exists || ! Schema::hasTable('fee_categories')) {
            return [];
        }

        return FeeCategory::query()->withCount('feeTypes')->where('school_id', $school->getKey())->orderBy('name')->get()->map(fn (FeeCategory $category): array => [
            'id' => $category->getKey(),
            'name' => $category->name,
            'type' => 'Category',
            'description' => $category->description ?: 'Reusable fee category',
            'items' => (string) $category->fee_types_count,
            'status' => $category->is_active ? 'Active' : 'Inactive',
            'tone' => $category->is_active ? 'approved' : 'inactive',
        ])->all();
    }

    private function feeStructures(School $school): array
    {
        if (! $school->exists || ! Schema::hasTable('fee_structures')) {
            return [];
        }

        return FeeStructure::query()->with(['academicYear', 'academicClass', 'branch', 'items'])->where('school_id', $school->getKey())->latest()->limit(20)->get()->map(function (FeeStructure $structure) use ($school): array {
            $total = $structure->items->sum(fn ($item): int => Money::toMinor($item->amount));

            return [
                'id' => $structure->getKey(),
                'name' => $structure->name,
                'year' => $structure->academicYear?->name ?: '—',
                'classes' => $structure->academicClass?->name ?: ($structure->branch?->name ?: 'All classes'),
                'items' => (string) $structure->items->count(),
                'amount' => $this->money($total, $school),
                'billing' => ucfirst($structure->billing_cycle),
                'status' => ucfirst($structure->status),
                'tone' => $structure->status === 'published' ? 'approved' : 'pending',
            ];
        })->all();
    }

    private function scholarships(School $school): array
    {
        if (! $school->exists || ! Schema::hasTable('scholarships')) {
            return [];
        }

        return Scholarship::query()->with('student')->where('school_id', $school->getKey())->latest()->limit(20)->get()->map(function (Scholarship $scholarship) use ($school): array {
            $value = $scholarship->discount_type === 'percent'
                ? $scholarship->discount_value.'%'
                : $this->money(Money::toMinor($scholarship->discount_value), $school);

            return [
                'id' => $scholarship->getKey(),
                'student' => $scholarship->student?->full_name ?: '—',
                'initials' => $this->initials($scholarship->student?->full_name ?: ''),
                'class' => trim(($scholarship->student?->class_name ?: '').($scholarship->student?->section ? '-'.$scholarship->student->section : '')) ?: '—',
                'type' => $scholarship->name,
                'eligibility' => $scholarship->eligibility_criteria ?: 'Configured eligibility',
                'discount' => $value,
                'amount' => $value,
                'status' => ucfirst($scholarship->status),
                'tone' => $scholarship->status === 'approved' ? 'approved' : ($scholarship->status === 'pending' ? 'pending' : 'inactive'),
            ];
        })->all();
    }

    private function scholarshipDiscountTotal(School $school): string
    {
        if (! $school->exists || ! Schema::hasTable('scholarships')) {
            return $this->money(0, $school);
        }

        $total = Scholarship::query()->where('school_id', $school->getKey())->where('status', 'approved')->where('discount_type', 'fixed')->get()->sum(fn (Scholarship $scholarship): int => Money::toMinor($scholarship->discount_value));

        return $this->money($total, $school);
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))->filter()->map(fn (string $part): string => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    }

    private function tone(string $status): string
    {
        return match ($status) {
            'paid', 'approved' => 'approved', 'partially_paid', 'partial', 'pending', 'issued' => 'pending', 'overdue', 'cancelled' => 'inactive', default => 'information'
        };
    }

    private function hasBalance(FeeInvoice $invoice): bool
    {
        return Money::toMinor($invoice->total) > Money::toMinor($invoice->amount_paid);
    }

    private function isOverdue(FeeInvoice $invoice): bool
    {
        return $this->hasBalance($invoice) && $invoice->due_date?->isBefore(today()) === true;
    }

    private function statusLabel(string $status): string
    {
        return ucfirst(str_replace('_', ' ', $status));
    }

    private function percentage(int $numerator, int $denominator): string
    {
        $basis = $denominator > 0 ? intdiv($numerator * 1000, $denominator) : 0;

        return intdiv($basis, 10).'.'.($basis % 10);
    }

    private function money(int $amountMinor, School $school): string
    {
        return CurrencySymbol::forSchool($school).Money::fromMinor($amountMinor);
    }
}
