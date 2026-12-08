<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SchoolAdminNavigation;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(private readonly SchoolAdminNavigation $navigation)
    {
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
        $school = new School([
            'name' => 'Northbridge Academy',
            'branches_count' => 3,
            'students_count' => 1240,
            'staff_count' => 86,
        ]);

        return view('finance.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'finance',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'feeSummary' => [
                ['label' => 'Total fees', 'value' => '₹32.5L', 'hint' => 'Billed this academic year', 'tone' => 'indigo', 'icon' => 'calculator'],
                ['label' => 'Collected', 'value' => '₹24.5L', 'hint' => '75.4% of total fees', 'tone' => 'green', 'icon' => 'check'],
                ['label' => 'Outstanding', 'value' => '₹8L', 'hint' => 'Across 312 invoices', 'tone' => 'orange', 'icon' => 'report'],
                ['label' => 'Overdue', 'value' => '₹1.2L', 'hint' => 'Requires follow-up', 'tone' => 'red', 'icon' => 'warning'],
            ],
            'feeTransactions' => [
                ['receipt' => 'REC-1001', 'student' => 'Student A', 'amount' => '₹15,000', 'method' => 'Card', 'date' => '21 Oct 2026', 'status' => 'Paid', 'tone' => 'approved'],
                ['receipt' => 'REC-1002', 'student' => 'Student B', 'amount' => '₹8,500', 'method' => 'Bank transfer', 'date' => '20 Oct 2026', 'status' => 'Paid', 'tone' => 'approved'],
                ['receipt' => 'REC-1003', 'student' => 'Student C', 'amount' => '₹12,000', 'method' => 'Online gateway', 'date' => '20 Oct 2026', 'status' => 'Pending', 'tone' => 'pending'],
                ['receipt' => 'REC-1004', 'student' => 'Student D', 'amount' => '₹5,000', 'method' => 'Cash', 'date' => '19 Oct 2026', 'status' => 'Partial', 'tone' => 'warning'],
            ],
            'feeCategories' => [
                ['name' => 'Tuition fee', 'type' => 'Recurring', 'description' => 'Core academic instruction and class resources.', 'items' => '1,240 students', 'status' => 'Active', 'tone' => 'active'],
                ['name' => 'Transport fee', 'type' => 'Optional', 'description' => 'Route-based bus and pickup service charges.', 'items' => '486 students', 'status' => 'Active', 'tone' => 'active'],
                ['name' => 'Library fee', 'type' => 'Annual', 'description' => 'Library access, digital resources and maintenance.', 'items' => '1,240 students', 'status' => 'Active', 'tone' => 'active'],
                ['name' => 'Examination fee', 'type' => 'Term-based', 'description' => 'Assessment administration and report card processing.', 'items' => '1,198 students', 'status' => 'Active', 'tone' => 'active'],
                ['name' => 'Hostel fee', 'type' => 'Recurring', 'description' => 'Room, meals and residential support services.', 'items' => '126 students', 'status' => 'Draft', 'tone' => 'pending'],
            ],
            'feeStructures' => [
                ['name' => 'Grade 10 · Standard', 'year' => '2026 / 27', 'classes' => 'Grade 10 · A, B', 'items' => 'Tuition · Library · Exam', 'amount' => '₹84,000', 'billing' => '3 instalments', 'status' => 'Published', 'tone' => 'approved'],
                ['name' => 'Grade 9 · Standard', 'year' => '2026 / 27', 'classes' => 'Grade 9 · A, B', 'items' => 'Tuition · Library · Exam', 'amount' => '₹78,000', 'billing' => '3 instalments', 'status' => 'Published', 'tone' => 'approved'],
                ['name' => 'Grade 8 · Standard', 'year' => '2026 / 27', 'classes' => 'Grade 8 · A, B', 'items' => 'Tuition · Library · Exam', 'amount' => '₹72,000', 'billing' => '3 instalments', 'status' => 'Draft', 'tone' => 'pending'],
                ['name' => 'Grade 10 · Transport add-on', 'year' => '2026 / 27', 'classes' => 'Grade 10 · A, B', 'items' => 'Transport · Route 04', 'amount' => '₹18,000', 'billing' => 'Monthly', 'status' => 'Published', 'tone' => 'approved'],
            ],
            'collectionRows' => [
                ['student' => 'Student A', 'initials' => 'SA', 'admission' => 'ADM-001', 'class' => '10-A', 'invoice' => 'INV-2026-1041', 'total' => '₹84,000', 'paid' => '₹84,000', 'balance' => '₹0', 'due' => '—', 'status' => 'Paid', 'tone' => 'approved'],
                ['student' => 'Student B', 'initials' => 'SB', 'admission' => 'ADM-002', 'class' => '10-A', 'invoice' => 'INV-2026-1042', 'total' => '₹84,000', 'paid' => '₹55,000', 'balance' => '₹29,000', 'due' => '31 Oct 2026', 'status' => 'Partial', 'tone' => 'warning'],
                ['student' => 'Student C', 'initials' => 'SC', 'admission' => 'ADM-003', 'class' => '9-A', 'invoice' => 'INV-2026-1043', 'total' => '₹78,000', 'paid' => '₹0', 'balance' => '₹78,000', 'due' => '15 Oct 2026', 'status' => 'Overdue', 'tone' => 'inactive'],
                ['student' => 'Student D', 'initials' => 'SD', 'admission' => 'ADM-004', 'class' => '8-A', 'invoice' => 'INV-2026-1044', 'total' => '₹72,000', 'paid' => '₹24,000', 'balance' => '₹48,000', 'due' => '30 Nov 2026', 'status' => 'Partial', 'tone' => 'warning'],
                ['student' => 'Student E', 'initials' => 'SE', 'admission' => 'ADM-005', 'class' => '9-B', 'invoice' => 'INV-2026-1045', 'total' => '₹78,000', 'paid' => '₹78,000', 'balance' => '₹0', 'due' => '—', 'status' => 'Paid', 'tone' => 'approved'],
            ],
            'invoices' => [
                ['number' => 'INV-2026-1041', 'student' => 'Student A', 'class' => '10-A', 'issued' => '01 Oct 2026', 'due' => '31 Oct 2026', 'amount' => '₹28,000', 'balance' => '₹0', 'status' => 'Paid', 'tone' => 'approved'],
                ['number' => 'INV-2026-1042', 'student' => 'Student B', 'class' => '10-A', 'issued' => '01 Oct 2026', 'due' => '31 Oct 2026', 'amount' => '₹28,000', 'balance' => '₹8,000', 'status' => 'Partial', 'tone' => 'warning'],
                ['number' => 'INV-2026-1043', 'student' => 'Student C', 'class' => '9-A', 'issued' => '01 Oct 2026', 'due' => '15 Oct 2026', 'amount' => '₹26,000', 'balance' => '₹26,000', 'status' => 'Overdue', 'tone' => 'inactive'],
                ['number' => 'INV-2026-1044', 'student' => 'Student D', 'class' => '8-A', 'issued' => '01 Oct 2026', 'due' => '30 Nov 2026', 'amount' => '₹24,000', 'balance' => '₹24,000', 'status' => 'Pending', 'tone' => 'pending'],
            ],
            'receipt' => [
                'number' => 'REC-1001', 'date' => '21 Oct 2026', 'student' => 'Student A', 'admission' => 'ADM-001', 'class' => '10-A', 'method' => 'Card · **** 8421', 'reference' => 'PAY-8B41C2', 'amount' => '₹15,000',
                'items' => [['name' => 'Term 3 tuition fee', 'amount' => '₹12,000'], ['name' => 'Library fee', 'amount' => '₹2,000'], ['name' => 'Examination fee', 'amount' => '₹1,000']],
            ],
            'outstandingRows' => [
                ['class' => '10-A', 'students' => '18', 'invoices' => '22', 'due' => '₹86,000', 'overdue' => '₹18,000', 'rate' => '82%', 'tone' => 'warning'],
                ['class' => '9-A', 'students' => '24', 'invoices' => '31', 'due' => '₹1,24,000', 'overdue' => '₹32,000', 'rate' => '76%', 'tone' => 'warning'],
                ['class' => '8-B', 'students' => '12', 'invoices' => '16', 'due' => '₹58,000', 'overdue' => '₹8,500', 'rate' => '88%', 'tone' => 'active'],
                ['class' => '11-A', 'students' => '9', 'invoices' => '11', 'due' => '₹42,000', 'overdue' => '₹0', 'rate' => '94%', 'tone' => 'active'],
            ],
            'refunds' => [
                ['request' => 'REF-0081', 'student' => 'Student F', 'reason' => 'Transport route cancellation', 'amount' => '₹6,000', 'requested' => '20 Oct 2026', 'documents' => '2 files', 'status' => 'Pending approval', 'tone' => 'pending'],
                ['request' => 'REF-0080', 'student' => 'Student C', 'reason' => 'Duplicate payment', 'amount' => '₹12,000', 'requested' => '18 Oct 2026', 'documents' => '1 file', 'status' => 'Approved', 'tone' => 'approved'],
                ['request' => 'REF-0079', 'student' => 'Student H', 'reason' => 'Admission withdrawal', 'amount' => '₹18,500', 'requested' => '15 Oct 2026', 'documents' => '3 files', 'status' => 'Rejected', 'tone' => 'inactive'],
            ],
            'scholarships' => [
                ['student' => 'Student G', 'initials' => 'SG', 'class' => '11-A', 'type' => 'Merit scholarship', 'eligibility' => '94% average', 'discount' => '25%', 'amount' => '₹21,000', 'status' => 'Approved', 'tone' => 'approved'],
                ['student' => 'Student H', 'initials' => 'SH', 'class' => '8-B', 'type' => 'Need-based support', 'eligibility' => 'Household review', 'discount' => '50%', 'amount' => '₹36,000', 'status' => 'Pending review', 'tone' => 'pending'],
                ['student' => 'Student I', 'initials' => 'SI', 'class' => '10-A', 'type' => 'Sibling discount', 'eligibility' => '2 enrolled siblings', 'discount' => '10%', 'amount' => '₹8,400', 'status' => 'Approved', 'tone' => 'approved'],
            ],
            'incomeRows' => [
                ['category' => 'Tuition fees', 'reference' => 'INC-2026-108', 'amount' => '₹12,40,000', 'date' => '21 Oct 2026', 'account' => 'School operating account', 'status' => 'Posted', 'tone' => 'approved'],
                ['category' => 'Transport fees', 'reference' => 'INC-2026-107', 'amount' => '₹1,84,000', 'date' => '20 Oct 2026', 'account' => 'School operating account', 'status' => 'Posted', 'tone' => 'approved'],
                ['category' => 'Application fees', 'reference' => 'INC-2026-106', 'amount' => '₹42,500', 'date' => '19 Oct 2026', 'account' => 'Admissions account', 'status' => 'Posted', 'tone' => 'approved'],
                ['category' => 'Library fines', 'reference' => 'INC-2026-105', 'amount' => '₹8,200', 'date' => '18 Oct 2026', 'account' => 'School operating account', 'status' => 'Draft', 'tone' => 'pending'],
            ],
            'expenseRows' => [
                ['category' => 'Learning resources', 'vendor' => 'EduCore Supplies', 'amount' => '₹68,500', 'date' => '20 Oct 2026', 'reference' => 'EXP-2026-044', 'status' => 'Approved', 'tone' => 'approved'],
                ['category' => 'Transport maintenance', 'vendor' => 'Metro Fleet Services', 'amount' => '₹42,000', 'date' => '19 Oct 2026', 'reference' => 'EXP-2026-043', 'status' => 'Pending approval', 'tone' => 'pending'],
                ['category' => 'Utilities', 'vendor' => 'City Power & Water', 'amount' => '₹38,400', 'date' => '17 Oct 2026', 'reference' => 'EXP-2026-042', 'status' => 'Approved', 'tone' => 'approved'],
                ['category' => 'Staff welfare', 'vendor' => 'Northbridge Cafeteria', 'amount' => '₹14,800', 'date' => '15 Oct 2026', 'reference' => 'EXP-2026-041', 'status' => 'Draft', 'tone' => 'pending'],
            ],
            'accounts' => [
                ['code' => '1000', 'name' => 'Cash on hand', 'type' => 'Asset', 'debit' => '₹3,84,000', 'credit' => '₹0', 'balance' => '₹3,84,000', 'tone' => 'blue'],
                ['code' => '1010', 'name' => 'School operating account', 'type' => 'Asset', 'debit' => '₹28,40,000', 'credit' => '₹12,84,000', 'balance' => '₹15,56,000', 'tone' => 'green'],
                ['code' => '4000', 'name' => 'Tuition fee income', 'type' => 'Income', 'debit' => '₹0', 'credit' => '₹21,30,000', 'balance' => '₹21,30,000', 'tone' => 'purple'],
                ['code' => '5000', 'name' => 'Operating expenses', 'type' => 'Expense', 'debit' => '₹8,42,000', 'credit' => '₹0', 'balance' => '₹8,42,000', 'tone' => 'orange'],
            ],
            'ledgerRows' => [
                ['date' => '21 Oct 2026', 'reference' => 'REC-1001', 'description' => 'Fee payment · Student A', 'debit' => '₹0', 'credit' => '₹15,000', 'balance' => '₹15,000'],
                ['date' => '20 Oct 2026', 'reference' => 'EXP-2026-044', 'description' => 'Learning resources purchase', 'debit' => '₹68,500', 'credit' => '₹0', 'balance' => '₹(53,500)'],
                ['date' => '19 Oct 2026', 'reference' => 'REC-0998', 'description' => 'Fee payment · Student M', 'debit' => '₹0', 'credit' => '₹22,000', 'balance' => '₹22,000'],
            ],
            'reconciliationRows' => [
                ['date' => '21 Oct 2026', 'bank' => '₹15,000', 'erp' => '₹15,000', 'reference' => 'REC-1001', 'status' => 'Matched', 'tone' => 'approved'],
                ['date' => '20 Oct 2026', 'bank' => '₹8,500', 'erp' => '₹8,500', 'reference' => 'REC-1002', 'status' => 'Matched', 'tone' => 'approved'],
                ['date' => '20 Oct 2026', 'bank' => '₹12,000', 'erp' => '—', 'reference' => 'BANK-7741', 'status' => 'Unmatched', 'tone' => 'pending'],
                ['date' => '19 Oct 2026', 'bank' => '—', 'erp' => '₹5,000', 'reference' => 'REC-1004', 'status' => 'Missing in bank', 'tone' => 'inactive'],
            ],
            'reportRows' => [
                ['name' => 'Fee collection summary', 'description' => 'Collected, outstanding and overdue fees by class.', 'updated' => 'Today · 10:20', 'format' => 'PDF / XLSX', 'tone' => 'blue'],
                ['name' => 'Income and expense statement', 'description' => 'Operating income, expenses and net position.', 'updated' => 'Yesterday · 17:40', 'format' => 'PDF / XLSX', 'tone' => 'green'],
                ['name' => 'Outstanding fee ageing', 'description' => 'Balances grouped by current, 30, 60 and 90+ days.', 'updated' => 'Yesterday · 16:05', 'format' => 'PDF / XLSX', 'tone' => 'orange'],
                ['name' => 'Branch comparison', 'description' => 'Collection performance across all school branches.', 'updated' => '18 Oct 2026', 'format' => 'PDF / XLSX', 'tone' => 'purple'],
            ],
        ]);
    }
}
