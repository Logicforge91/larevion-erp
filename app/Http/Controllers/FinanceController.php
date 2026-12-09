<?php

namespace App\Http\Controllers;

use App\Models\FeeCategory;
use App\Models\FeeInvoice;
use App\Models\FeeStructure;
use App\Models\FeeTransaction;
use App\Models\Scholarship;
use App\Models\School;
use App\Support\Money;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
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

        return view('finance.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'finance',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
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
            'accountSummary' => ['cash' => $this->money($collected, $school), 'income' => $this->money($collected, $school), 'expenses' => $this->money(0, $school)],
            'reconciliationSummary' => ['matched' => 0, 'unmatched' => 0, 'missing' => 0, 'rate' => 0],
            'feeCategories' => $this->feeCategories($school), 'feeStructures' => $this->feeStructures($school),
            'collectionRows' => $this->collectionRows($activeInvoices, $school),
            'invoices' => $this->invoices($invoices, $school),
            'receipt' => $this->receipt($transactions->first(), $school),
            'outstandingRows' => $this->outstandingRows($activeInvoices, $school),
            'refunds' => [], 'scholarships' => $this->scholarships($school), 'scholarshipDiscountTotal' => $this->scholarshipDiscountTotal($school), 'incomeRows' => [], 'expenseRows' => [],
            'accounts' => [], 'ledgerRows' => [], 'reconciliationRows' => [], 'reportRows' => [],
        ]);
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
                'student' => $invoice->student?->full_name ?? '—',
                'initials' => $this->initials($invoice->student?->full_name ?? ''),
                'admission' => $invoice->student?->admission_number ?? '—',
                'class' => trim(($invoice->student?->class_name ?? '').($invoice->student?->section ? '-'.$invoice->student->section : '')) ?: '—',
                'invoice' => $invoice->invoice_number,
                'total' => $this->money(Money::toMinor($invoice->total), $school),
                'paid' => $this->money(Money::toMinor($invoice->amount_paid), $school),
                'balance' => $this->money(max(Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid), 0), $school),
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

        return FeeStructure::query()->with(['academicYear', 'academicClass', 'branch', 'items'])->where('school_id', $school->getKey())->latest()->get()->map(function (FeeStructure $structure) use ($school): array {
            $total = $structure->items->sum(fn ($item): int => Money::toMinor($item->amount));

            return [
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

        return Scholarship::query()->with('student')->where('school_id', $school->getKey())->latest()->get()->map(function (Scholarship $scholarship) use ($school): array {
            $value = $scholarship->discount_type === 'percent'
                ? $scholarship->discount_value.'%'
                : $this->money(Money::toMinor($scholarship->discount_value), $school);

            return [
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
        return ($school->currency === 'INR' || ! $school->currency ? '₹' : $school->currency.' ').Money::fromMinor($amountMinor);
    }
}
