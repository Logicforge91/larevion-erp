<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\AcademicSection;
use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\AccountGroup;
use App\Models\AccountingPeriod;
use App\Models\AdmissionApplication;
use App\Models\AdmissionEnquiry;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceNotificationLog;
use App\Models\AttendancePolicy;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\BankAccount;
use App\Models\BankReconciliation;
use App\Models\BankTransaction;
use App\Models\Branch;
use App\Models\Budget;
use App\Models\ChartOfAccount;
use App\Models\EmployeeAttendance;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FeeAdjustment;
use App\Models\FeeCategory;
use App\Models\FeeCreditNote;
use App\Models\FeeDiscount;
use App\Models\FeeInstallment;
use App\Models\FeeInvoice;
use App\Models\FeeInvoiceItem;
use App\Models\FeePenalty;
use App\Models\FeeStructure;
use App\Models\FeeStructureItem;
use App\Models\FeeTransaction;
use App\Models\FeeType;
use App\Models\FinancialYear;
use App\Models\IncomeCategory;
use App\Models\IncomeRecord;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\LeaveApplication;
use App\Models\MarketplaceOrder;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\PaymentAttempt;
use App\Models\PaymentGatewayAccount;
use App\Models\PaymentReceipt;
use App\Models\PaymentReconciliation;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhookEvent;
use App\Models\Refund;
use App\Models\RefundRequest;
use App\Models\Scholarship;
use App\Models\School;
use App\Models\SchoolApproval;
use App\Models\SchoolBranding;
use App\Models\SchoolContact;
use App\Models\SchoolDocument;
use App\Models\SchoolSetting;
use App\Models\Scopes\TenantScope;
use App\Models\Student;
use App\Models\StudentAttendance;
use App\Models\StudentFeeAssignment;
use App\Models\Subject;
use App\Models\SubjectAllocation;
use App\Models\Tenant;
use App\Models\TenantDomain;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TenantService
{
    public function update(Tenant $tenant, array $attributes): Tenant
    {
        $updatedTenant = DB::transaction(function () use ($tenant, $attributes): Tenant {
            $tenant->fill(Arr::only($attributes, ['name', 'limits']))->save();

            foreach ($attributes['features'] ?? [] as $feature) {
                $tenant->features()->withoutGlobalScope(TenantScope::class)->updateOrCreate(
                    ['feature' => $feature['feature']],
                    ['enabled' => (bool) $feature['enabled']],
                );
            }

            foreach ($attributes['domains'] ?? [] as $domain) {
                $domain = strtolower(rtrim(trim($domain), '.'));
                abort_if(TenantDomain::withoutGlobalScope(TenantScope::class)->where('domain', $domain)->where('tenant_id', '!=', $tenant->id)->exists(), 422, 'This domain is already assigned to another tenant.');
                $domainRecord = $tenant->domains()->withoutGlobalScope(TenantScope::class)->firstOrCreate(
                    ['domain' => $domain],
                    ['is_primary' => ! $tenant->domains()->withoutGlobalScope(TenantScope::class)->exists(), 'verified_at' => null],
                );
                if ($domainRecord->wasRecentlyCreated) {
                    $domainRecord->forceFill(['verification_token' => Str::random(48)])->save();
                }
            }

            return $tenant->refresh();
        });

        return $updatedTenant;
    }

    public function verifyDomain(Tenant $tenant, int $domainId): TenantDomain
    {
        $domain = $tenant->domains()->withoutGlobalScope(TenantScope::class)->findOrFail($domainId);
        if ($domain->verified_at) {
            return $domain;
        }

        abort_unless($domain->verification_token, 409, 'Create a new verification challenge before verifying this domain.');
        $records = @dns_get_record('_larevion-verification.'.$domain->domain, DNS_TXT);
        $isVerified = collect($records ?: [])->contains(fn (array $record): bool => isset($record['txt']) && hash_equals($domain->verification_token, (string) $record['txt']));
        abort_unless($isVerified, 422, 'The domain verification TXT record was not found.');

        $domain->forceFill(['verified_at' => now(), 'verification_token' => null])->save();

        return $domain->refresh();
    }

    public function changeStatus(Tenant $tenant, string $status, ?string $reason = null): Tenant
    {
        abort_if($tenant->status === 'terminated' && $status !== 'terminated', 409);
        $tenant->forceFill([
            'status' => $status,
            'suspension_reason' => $status === 'suspended' ? $reason : null,
            'terminated_at' => $status === 'terminated' ? ($tenant->terminated_at ?? now()) : null,
        ])->save();

        return $tenant->refresh();
    }

    public function export(Tenant $tenant): StreamedResponse
    {
        $schoolIds = School::withoutGlobalScope(TenantScope::class)->where('tenant_id', $tenant->id)->pluck('id');
        $schoolTables = [
            'users', 'departments', 'school_contacts', 'school_documents', 'school_approvals', 'school_branding', 'branches', 'academic_years', 'academic_terms', 'academic_classes', 'academic_sections', 'subjects', 'subject_allocations',
            'students', 'admission_applications', 'admission_enquiries', 'attendance_records', 'attendance_sessions', 'student_attendance',
            'employee_attendance', 'attendance_corrections', 'attendance_policies', 'leave_applications', 'attendance_notification_logs',
            'fee_categories', 'fee_types', 'fee_structures', 'fee_structure_items', 'fee_installments', 'student_fee_assignments',
            'fee_invoices', 'fee_invoice_items', 'fee_transactions', 'fee_discounts', 'scholarships', 'fee_adjustments', 'fee_penalties',
            'fee_credit_notes', 'payment_gateway_accounts', 'payments', 'payment_attempts', 'payment_transactions', 'payment_allocations',
            'payment_webhook_events', 'payment_receipts', 'refund_requests', 'refunds', 'payment_reconciliations', 'financial_years', 'account_groups',
            'chart_of_accounts', 'accounting_periods', 'journal_entries', 'journal_entry_lines', 'income_categories', 'expense_categories', 'expenses',
            'income_records', 'bank_accounts', 'bank_reconciliations', 'bank_transactions', 'budgets', 'school_settings', 'audit_logs', 'marketplace_orders',
        ];

        $modelMap = $this->backupModelMap();
        $availableTables = array_values(array_filter($schoolTables, fn (string $table): bool => Schema::hasTable($table) && isset($modelMap[$table])));

        return response()->streamDownload(function () use ($schoolIds, $availableTables, $tenant, $modelMap): void {
            $output = fopen('php://output', 'w');
            fwrite($output, '{"tenant":'.json_encode($tenant->only(['id', 'name', 'slug', 'status']), JSON_THROW_ON_ERROR).',"schools":');
            $this->writeRows($output, School::withoutGlobalScope(TenantScope::class)->whereIn('id', $schoolIds)->orderBy('id')->cursor());
            fwrite($output, ',"tenant_data":{');
            foreach (['tenant_domains', 'tenant_memberships', 'tenant_settings', 'tenant_features', 'tenant_usage'] as $index => $table) {
                if ($index > 0) {
                    fwrite($output, ',');
                }
                fwrite($output, json_encode(str_replace('tenant_', '', $table), JSON_THROW_ON_ERROR).':');
                $this->writeRows($output, $modelMap[$table]::withoutGlobalScopes()->where('tenant_id', $tenant->id)->orderBy('id')->cursor());
            }
            fwrite($output, '},"data":{');
            foreach ($availableTables as $index => $table) {
                if ($index > 0) {
                    fwrite($output, ',');
                }
                fwrite($output, json_encode($table, JSON_THROW_ON_ERROR).':');
                $this->writeRows($output, $modelMap[$table]::withoutGlobalScopes()->whereIn('school_id', $schoolIds)->orderBy('id')->cursor());
            }
            fwrite($output, '}}');
            fclose($output);
        }, $tenant->slug.'-export.json');
    }

    /**
     * @return array<string, class-string<Model>>
     */
    private function backupModelMap(): array
    {
        return [
            'schools' => School::class,
            'users' => User::class,
            'departments' => Department::class,
            'school_contacts' => SchoolContact::class,
            'school_documents' => SchoolDocument::class,
            'school_approvals' => SchoolApproval::class,
            'school_branding' => SchoolBranding::class,
            'branches' => Branch::class,
            'academic_years' => AcademicYear::class,
            'academic_terms' => AcademicTerm::class,
            'academic_classes' => AcademicClass::class,
            'academic_sections' => AcademicSection::class,
            'subjects' => Subject::class,
            'subject_allocations' => SubjectAllocation::class,
            'students' => Student::class,
            'admission_applications' => AdmissionApplication::class,
            'admission_enquiries' => AdmissionEnquiry::class,
            'attendance_records' => AttendanceRecord::class,
            'attendance_sessions' => AttendanceSession::class,
            'student_attendance' => StudentAttendance::class,
            'employee_attendance' => EmployeeAttendance::class,
            'attendance_corrections' => AttendanceCorrection::class,
            'attendance_policies' => AttendancePolicy::class,
            'leave_applications' => LeaveApplication::class,
            'attendance_notification_logs' => AttendanceNotificationLog::class,
            'fee_categories' => FeeCategory::class,
            'fee_types' => FeeType::class,
            'fee_structures' => FeeStructure::class,
            'fee_structure_items' => FeeStructureItem::class,
            'fee_installments' => FeeInstallment::class,
            'student_fee_assignments' => StudentFeeAssignment::class,
            'fee_invoices' => FeeInvoice::class,
            'fee_invoice_items' => FeeInvoiceItem::class,
            'fee_transactions' => FeeTransaction::class,
            'fee_discounts' => FeeDiscount::class,
            'scholarships' => Scholarship::class,
            'fee_adjustments' => FeeAdjustment::class,
            'fee_penalties' => FeePenalty::class,
            'fee_credit_notes' => FeeCreditNote::class,
            'payment_gateway_accounts' => PaymentGatewayAccount::class,
            'payments' => Payment::class,
            'payment_attempts' => PaymentAttempt::class,
            'payment_transactions' => PaymentTransaction::class,
            'payment_allocations' => PaymentAllocation::class,
            'payment_webhook_events' => PaymentWebhookEvent::class,
            'payment_receipts' => PaymentReceipt::class,
            'refund_requests' => RefundRequest::class,
            'refunds' => Refund::class,
            'payment_reconciliations' => PaymentReconciliation::class,
            'financial_years' => FinancialYear::class,
            'account_groups' => AccountGroup::class,
            'chart_of_accounts' => ChartOfAccount::class,
            'accounting_periods' => AccountingPeriod::class,
            'journal_entries' => JournalEntry::class,
            'journal_entry_lines' => JournalEntryLine::class,
            'income_categories' => IncomeCategory::class,
            'expense_categories' => ExpenseCategory::class,
            'expenses' => Expense::class,
            'income_records' => IncomeRecord::class,
            'bank_accounts' => BankAccount::class,
            'bank_reconciliations' => BankReconciliation::class,
            'bank_transactions' => BankTransaction::class,
            'budgets' => Budget::class,
            'school_settings' => SchoolSetting::class,
            'audit_logs' => AuditLog::class,
            'marketplace_orders' => MarketplaceOrder::class,
            'tenant_domains' => TenantDomain::class,
            'tenant_memberships' => TenantMembership::class,
            'tenant_settings' => TenantSetting::class,
            'tenant_features' => TenantFeature::class,
            'tenant_usage' => TenantUsage::class,
        ];
    }

    /** @param resource $output */
    private function writeRows(mixed $output, iterable $rows): void
    {
        fwrite($output, '[');
        $first = true;
        foreach ($rows as $row) {
            if (! $first) {
                fwrite($output, ',');
            }
            fwrite($output, json_encode($row, JSON_THROW_ON_ERROR));
            $first = false;
        }
        fwrite($output, ']');
    }

    public function storagePath(Tenant $tenant, string $path = ''): string
    {
        return 'tenants/'.$tenant->getKey().'/'.ltrim($path, '/');
    }

    public function storagePathForSchool(School $school, string $path = ''): string
    {
        abort_unless($school->tenant_id, 409, 'The school is not assigned to a tenant workspace.');
        $contextTenantId = app(TenantContext::class)->id();
        abort_unless(! $contextTenantId || (int) $contextTenantId === (int) $school->tenant_id, 403, 'The school is outside the active tenant workspace.');

        return 'tenants/'.$school->tenant_id.'/schools/'.$school->getKey().'/'.ltrim($path, '/');
    }
}
