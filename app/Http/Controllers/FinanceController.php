<?php

namespace App\Http\Controllers;

use App\Models\FeeInvoice;
use App\Models\FeeTransaction;
use App\Models\School;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly SchoolWorkspace $workspace,
    ) {
    }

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
        $transactions = $school->exists ? FeeTransaction::query()->where('school_id', $school->getKey())->with('invoice.student:id,admission_number,first_name,last_name,class_name,section')->latest('paid_at')->get() : collect();
        $billed = (float) $invoices->sum('total');
        $collected = (float) $invoices->sum('amount_paid');
        $outstanding = max($billed - $collected, 0);
        $overdue = (float) $invoices->where('status', 'overdue')->sum(fn (FeeInvoice $invoice): float => max((float) $invoice->total - (float) $invoice->amount_paid, 0));
        $academicYear = $school->exists ? ($school->academicYears()->where('is_current', true)->value('name') ?: 'No academic year configured') : 'No academic year configured';
        $branches = $school->exists ? $school->branches()->orderBy('name')->pluck('name')->all() : [];
        $classOptions = $invoices->map(fn (FeeInvoice $invoice): ?string => $invoice->student?->class_name)->filter()->unique()->sort()->values()->all();
        $studentsWithBalance = $invoices->filter(fn (FeeInvoice $invoice): bool => (float) $invoice->total > (float) $invoice->amount_paid)->pluck('student_id')->unique()->count();
        $outstandingInvoices = $invoices->filter(fn (FeeInvoice $invoice): bool => (float) $invoice->total > (float) $invoice->amount_paid)->count();
        $overdueInvoices = $invoices->where('status', 'overdue')->count();

        return view('finance.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'finance',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'feeSummary' => [
                ['label' => 'Total fees', 'value' => $this->money($billed, $school), 'hint' => 'Billed from invoices', 'tone' => 'indigo', 'icon' => 'calculator'],
                ['label' => 'Collected', 'value' => $this->money($collected, $school), 'hint' => $billed > 0 ? round(($collected / $billed) * 100, 1).'% collected' : 'No payments recorded', 'tone' => 'green', 'icon' => 'check'],
                ['label' => 'Outstanding', 'value' => $this->money($outstanding, $school), 'hint' => $invoices->count().' invoices', 'tone' => 'orange', 'icon' => 'report'],
                ['label' => 'Overdue', 'value' => $this->money($overdue, $school), 'hint' => 'Based on invoice status', 'tone' => 'red', 'icon' => 'warning'],
            ],
            'feeTransactions' => $this->transactions($transactions, $school),
            'collectionProgress' => ['rate' => $billed > 0 ? round(($collected / $billed) * 100, 1) : 0, 'collected' => $this->money($collected, $school), 'outstanding' => $this->money($outstanding, $school), 'overdue' => $this->money($overdue, $school)],
            'feeCategoryBars' => $this->feeCategoryBars($invoices, $school),
            'transactionCount' => $transactions->count(),
            'academicYear' => $academicYear,
            'branchOptions' => $branches,
            'classOptions' => $classOptions,
            'outstandingSummary' => ['students' => $studentsWithBalance, 'invoices' => $outstandingInvoices, 'overdueInvoices' => $overdueInvoices, 'rate' => $billed > 0 ? round(($collected / $billed) * 100, 1) : 0],
            'accountSummary' => ['cash' => $this->money($collected, $school), 'income' => $this->money($collected, $school), 'expenses' => $this->money(0, $school)],
            'reconciliationSummary' => ['matched' => 0, 'unmatched' => 0, 'missing' => 0, 'rate' => 0],
            'feeCategories' => [], 'feeStructures' => [],
            'collectionRows' => $this->collectionRows($invoices, $school),
            'invoices' => $this->invoices($invoices, $school),
            'receipt' => $this->receipt($transactions->first(), $school),
            'outstandingRows' => $this->outstandingRows($invoices, $school),
            'refunds' => [], 'scholarships' => [], 'incomeRows' => [], 'expenseRows' => [],
            'accounts' => [], 'ledgerRows' => [], 'reconciliationRows' => [], 'reportRows' => [],
        ]);
    }

    private function transactions($transactions, School $school): array
    {
        return $transactions->map(fn (FeeTransaction $transaction): array => [
            'receipt' => $transaction->receipt_number,
            'student' => $transaction->invoice?->student?->full_name ?? '—',
            'amount' => $this->money($transaction->amount, $school),
            'method' => ucfirst(str_replace('_', ' ', $transaction->payment_method)),
            'date' => $transaction->paid_at?->format('d M Y') ?: '—',
            'status' => 'Paid', 'tone' => 'approved',
        ])->all();
    }

    private function invoices($invoices, School $school): array
    {
        return $invoices->map(fn (FeeInvoice $invoice): array => [
            'number' => $invoice->invoice_number,
            'student' => $invoice->student?->full_name ?? '—',
            'class' => trim(($invoice->student?->class_name ?? '').($invoice->student?->section ? '-'.$invoice->student->section : '')) ?: '—',
            'issued' => $invoice->created_at?->format('d M Y') ?: '—',
            'due' => $invoice->due_date?->format('d M Y') ?: '—',
            'amount' => $this->money($invoice->total, $school),
            'balance' => $this->money(max((float) $invoice->total - (float) $invoice->amount_paid, 0), $school),
            'status' => ucfirst($invoice->status), 'tone' => $this->tone($invoice->status),
        ])->all();
    }

    private function collectionRows($invoices, School $school): array
    {
        return $invoices->map(fn (FeeInvoice $invoice): array => [
            'student' => $invoice->student?->full_name ?? '—',
            'initials' => $this->initials($invoice->student?->full_name ?? ''),
            'admission' => $invoice->student?->admission_number ?? '—',
            'class' => trim(($invoice->student?->class_name ?? '').($invoice->student?->section ? '-'.$invoice->student->section : '')) ?: '—',
            'invoice' => $invoice->invoice_number,
            'total' => $this->money($invoice->total, $school),
            'paid' => $this->money($invoice->amount_paid, $school),
            'balance' => $this->money(max((float) $invoice->total - (float) $invoice->amount_paid, 0), $school),
            'due' => $invoice->due_date?->format('d M Y') ?: '—',
            'status' => ucfirst($invoice->status), 'tone' => $this->tone($invoice->status),
        ])->all();
    }

    private function outstandingRows($invoices, School $school): array
    {
        return $invoices->groupBy(fn (FeeInvoice $invoice): string => $invoice->student?->class_name ?: 'Unassigned')->map(function ($classInvoices, string $class) use ($school): array {
            $due = $classInvoices->sum(fn (FeeInvoice $invoice): float => max((float) $invoice->total - (float) $invoice->amount_paid, 0));
            $overdue = $classInvoices->where('status', 'overdue')->sum(fn (FeeInvoice $invoice): float => max((float) $invoice->total - (float) $invoice->amount_paid, 0));

            return ['class' => $class, 'students' => (string) $classInvoices->pluck('student_id')->unique()->count(), 'invoices' => (string) $classInvoices->count(), 'due' => $this->money($due, $school), 'overdue' => $this->money($overdue, $school), 'rate' => $due > 0 ? round((1 - ($overdue / $due)) * 100).'%' : '100%', 'tone' => $overdue > 0 ? 'warning' : 'active'];
        })->values()->all();
    }

    private function receipt(?FeeTransaction $transaction, School $school): array
    {
        $items = collect($transaction?->invoice?->items ?? [])->map(fn ($item): array => [
            'name' => $item['name'] ?? 'Fee item',
            'amount' => $this->money($item['amount'] ?? 0, $school),
        ])->values()->all();

        return [
            'number' => $transaction?->receipt_number ?: '—', 'date' => $transaction?->paid_at?->format('d M Y') ?: '—',
            'student' => $transaction?->invoice?->student?->full_name ?: '—', 'admission' => $transaction?->invoice?->student?->admission_number ?: '—',
            'class' => $transaction?->invoice?->student?->class_name ?: '—', 'method' => $transaction?->payment_method ? ucfirst(str_replace('_', ' ', $transaction->payment_method)) : '—',
            'reference' => $transaction?->reference ?: '—', 'amount' => $this->money($transaction?->amount ?: 0, $school), 'items' => $items,
            'status' => $transaction ? 'Paid' : 'Not recorded',
        ];
    }

    private function feeCategoryBars($invoices, School $school): array
    {
        $categories = $invoices->flatMap(fn (FeeInvoice $invoice): array => collect($invoice->items ?? [])->map(fn ($item): array => [
            'name' => $item['name'] ?? 'Other', 'amount' => (float) ($item['amount'] ?? 0),
        ])->all())->groupBy('name')->map(fn ($items, string $name): array => [
            'name' => $name, 'amount' => $this->money($items->sum('amount'), $school), 'rate' => 100, 'tone' => 'blue',
        ])->values();

        return $categories->all();
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))->filter()->map(fn (string $part): string => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    }

    private function tone(string $status): string
    {
        return match ($status) { 'paid', 'approved' => 'approved', 'partial', 'pending' => 'pending', 'overdue', 'cancelled' => 'inactive', default => 'information' };
    }

    private function money(float|int|string|null $amount, School $school): string
    {
        return ($school->currency === 'INR' || ! $school->currency ? '₹' : $school->currency.' ').number_format((float) $amount, 2);
    }
}
