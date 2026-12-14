<?php

namespace App\Services;

use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\SalaryStructure;
use App\Models\School;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    /** Roles treated as employees for payroll. */
    public const EMPLOYEE_ROLES = ['teacher', 'principal', 'accountant', 'hr', 'librarian', 'transport_manager', 'school_admin', 'school_owner'];

    public function __construct(private readonly AuditService $audit) {}

    /**
     * @param  array{basic_salary: mixed, allowances?: mixed, deductions?: mixed, effective_from: mixed, effective_to?: mixed, notes?: mixed}  $data
     */
    public function assignStructure(School $school, User $employee, array $data): SalaryStructure
    {
        $this->assertEmployee($school, $employee);

        return DB::transaction(function () use ($school, $employee, $data): SalaryStructure {
            $now = now()->toDateString();
            SalaryStructure::query()
                ->where('school_id', $school->getKey())
                ->where('user_id', $employee->getKey())
                ->where('status', SalaryStructure::STATUS_ACTIVE)
                ->update(['status' => SalaryStructure::STATUS_SUPERSEDED, 'effective_to' => $now]);

            $structure = SalaryStructure::create([
                'school_id' => $school->getKey(),
                'user_id' => $employee->getKey(),
                'basic_salary' => round((float) $data['basic_salary'], 2),
                'allowances' => $this->normalizeLines($data['allowances'] ?? []),
                'deductions' => $this->normalizeLines($data['deductions'] ?? []),
                'effective_from' => $data['effective_from'],
                'effective_to' => $data['effective_to'] ?? null,
                'status' => SalaryStructure::STATUS_ACTIVE,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->audit->record($school, 'payroll.structure.assigned', SalaryStructure::class, $structure->getKey(), ['user_id' => $employee->getKey()]);

            return $structure;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStructure(School $school, SalaryStructure $structure, array $data): SalaryStructure
    {
        $this->assertSchool($school, $structure);

        if (isset($data['allowances'])) {
            $data['allowances'] = $this->normalizeLines($data['allowances']);
        }
        if (isset($data['deductions'])) {
            $data['deductions'] = $this->normalizeLines($data['deductions']);
        }
        if (isset($data['basic_salary'])) {
            $data['basic_salary'] = round((float) $data['basic_salary'], 2);
        }

        $structure->update($data);
        $this->audit->record($school, 'payroll.structure.updated', SalaryStructure::class, $structure->getKey());

        return $structure->refresh();
    }

    public function createRun(School $school, int $year, int $month, ?User $createdBy = null, ?string $notes = null): PayrollRun
    {
        abort_unless($month >= 1 && $month <= 12, 422, 'Period month must be between 1 and 12.');
        $existing = PayrollRun::query()->where('school_id', $school->getKey())
            ->where('period_year', $year)->where('period_month', $month)->first();
        abort_if($existing && $existing->status !== PayrollRun::STATUS_CANCELLED, 422, 'A payroll run already exists for this period.');

        if ($existing) {
            // Reuse the cancelled run row (unique per period) as a fresh draft.
            $existing->payslips()->delete();
            $existing->update([
                'status' => PayrollRun::STATUS_DRAFT,
                'employee_count' => 0,
                'gross_total' => 0,
                'deductions_total' => 0,
                'net_total' => 0,
                'created_by' => $createdBy?->getKey(),
                'approved_by' => null,
                'generated_at' => null,
                'approved_at' => null,
                'paid_at' => null,
                'notes' => $notes,
            ]);
            $this->audit->record($school, 'payroll.run.recreated', PayrollRun::class, $existing->getKey(), ['period' => $existing->period_label]);

            return $existing->refresh();
        }

        $run = PayrollRun::create([
            'school_id' => $school->getKey(),
            'period_year' => $year,
            'period_month' => $month,
            'status' => PayrollRun::STATUS_DRAFT,
            'created_by' => $createdBy?->getKey(),
            'notes' => $notes,
        ]);
        $this->audit->record($school, 'payroll.run.created', PayrollRun::class, $run->getKey(), ['period' => $run->period_label]);

        return $run;
    }

    /**
     * Generate payslips for every active employee with an active salary
     * structure effective in the run period. Fails if any net salary would
     * be negative or if no employee has a structure.
     */
    public function generatePayslips(School $school, PayrollRun $run): PayrollRun
    {
        $this->assertSchool($school, $run);
        abort_unless($run->status === PayrollRun::STATUS_DRAFT, 422, 'Payslips can only be generated for a draft run.');
        abort_if($run->payslips()->exists(), 422, 'This run already has payslips.');

        $periodStart = Carbon::create((int) $run->period_year, (int) $run->period_month, 1)->startOfDay();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $structures = SalaryStructure::query()
            ->where('school_id', $school->getKey())
            ->where('status', SalaryStructure::STATUS_ACTIVE)
            ->whereDate('effective_from', '<=', $periodEnd)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $periodStart))
            ->with('user')
            ->get()
            ->filter(fn (SalaryStructure $structure): bool => $structure->user && $structure->user->is_active
                && in_array($structure->user->role, self::EMPLOYEE_ROLES, true));

        abort_if($structures->isEmpty(), 422, 'No employees have an active salary structure for this period.');

        foreach ($structures as $structure) {
            abort_if($structure->netSalary() < 0, 422, 'Deductions exceed gross salary for '.$structure->user->name.'.');
        }

        return DB::transaction(function () use ($school, $run, $structures): PayrollRun {
            $gross = 0.0;
            $deductions = 0.0;
            $net = 0.0;

            foreach ($structures as $structure) {
                $lines = [
                    ['type' => 'basic', 'name' => 'Basic salary', 'amount' => (float) $structure->basic_salary],
                ];
                foreach ($structure->allowanceLines() as $line) {
                    $lines[] = ['type' => 'allowance', 'name' => $line['name'], 'amount' => $line['amount']];
                }
                foreach ($structure->deductionLines() as $line) {
                    $lines[] = ['type' => 'deduction', 'name' => $line['name'], 'amount' => $line['amount']];
                }

                $payslip = Payslip::create([
                    'school_id' => $school->getKey(),
                    'payroll_run_id' => $run->getKey(),
                    'user_id' => $structure->user_id,
                    'salary_structure_id' => $structure->getKey(),
                    'employee_name' => $structure->user->name,
                    'employee_role' => $structure->user->role,
                    'basic_salary' => (float) $structure->basic_salary,
                    'allowances_total' => $structure->allowancesTotal(),
                    'gross_salary' => $structure->grossSalary(),
                    'deductions_total' => $structure->deductionsTotal(),
                    'net_salary' => $structure->netSalary(),
                    'lines' => $lines,
                    'status' => Payslip::STATUS_PROCESSED,
                ]);

                $gross += (float) $payslip->gross_salary;
                $deductions += (float) $payslip->deductions_total;
                $net += (float) $payslip->net_salary;
            }

            $run->update([
                'status' => PayrollRun::STATUS_GENERATED,
                'employee_count' => $structures->count(),
                'gross_total' => round($gross, 2),
                'deductions_total' => round($deductions, 2),
                'net_total' => round($net, 2),
                'generated_at' => now(),
            ]);

            $this->audit->record($school, 'payroll.run.generated', PayrollRun::class, $run->getKey(), ['employees' => $structures->count(), 'net_total' => round($net, 2)]);

            return $run->refresh();
        });
    }

    public function approveRun(School $school, PayrollRun $run, ?User $approver = null): PayrollRun
    {
        $this->assertSchool($school, $run);
        abort_unless($run->status === PayrollRun::STATUS_GENERATED, 422, 'Only a generated run can be approved.');

        $run->update([
            'status' => PayrollRun::STATUS_APPROVED,
            'approved_by' => $approver?->getKey(),
            'approved_at' => now(),
        ]);
        $this->audit->record($school, 'payroll.run.approved', PayrollRun::class, $run->getKey(), ['approver_id' => $approver?->getKey()]);

        return $run->refresh();
    }

    public function markRunPaid(School $school, PayrollRun $run, ?string $paymentReference = null): PayrollRun
    {
        $this->assertSchool($school, $run);
        abort_unless($run->status === PayrollRun::STATUS_APPROVED, 422, 'Only an approved run can be marked paid.');

        return DB::transaction(function () use ($school, $run, $paymentReference): PayrollRun {
            $run->payslips()->update([
                'status' => Payslip::STATUS_PAID,
                'payment_date' => now()->toDateString(),
                'payment_reference' => $paymentReference,
            ]);
            $run->update(['status' => PayrollRun::STATUS_PAID, 'paid_at' => now()]);
            $this->audit->record($school, 'payroll.run.paid', PayrollRun::class, $run->getKey(), ['payment_reference' => $paymentReference]);

            return $run->refresh();
        });
    }

    public function cancelRun(School $school, PayrollRun $run): PayrollRun
    {
        $this->assertSchool($school, $run);
        abort_if(in_array($run->status, [PayrollRun::STATUS_APPROVED, PayrollRun::STATUS_PAID], true), 422, 'An approved or paid run cannot be cancelled.');

        $run->update(['status' => PayrollRun::STATUS_CANCELLED]);
        $this->audit->record($school, 'payroll.run.cancelled', PayrollRun::class, $run->getKey());

        return $run->refresh();
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboardStats(School $school): array
    {
        return [
            'structures_active' => SalaryStructure::query()->where('school_id', $school->getKey())->where('status', SalaryStructure::STATUS_ACTIVE)->count(),
            'employees_with_structure' => SalaryStructure::query()->where('school_id', $school->getKey())->where('status', SalaryStructure::STATUS_ACTIVE)->distinct('user_id')->count('user_id'),
            'runs_total' => PayrollRun::query()->where('school_id', $school->getKey())->where('status', '!=', PayrollRun::STATUS_CANCELLED)->count(),
            'latest_net_total' => PayrollRun::query()->where('school_id', $school->getKey())->where('status', '!=', PayrollRun::STATUS_CANCELLED)->latest('period_year')->latest('period_month')->value('net_total') ?? 0,
            'payslips_paid' => Payslip::query()->where('school_id', $school->getKey())->where('status', Payslip::STATUS_PAID)->count(),
            'pending_approvals' => PayrollRun::query()->where('school_id', $school->getKey())->where('status', PayrollRun::STATUS_GENERATED)->count(),
        ];
    }

    /**
     * @return Collection<int, User>
     */
    public function employees(School $school): Collection
    {
        return User::query()
            ->where('school_id', $school->getKey())
            ->where('is_active', true)
            ->whereIn('role', self::EMPLOYEE_ROLES)
            ->orderBy('name')
            ->get();
    }

    public function activeStructureFor(School $school, User $employee): ?SalaryStructure
    {
        return SalaryStructure::query()
            ->where('school_id', $school->getKey())
            ->where('user_id', $employee->getKey())
            ->where('status', SalaryStructure::STATUS_ACTIVE)
            ->latest('effective_from')
            ->first();
    }

    private function assertEmployee(School $school, User $employee): void
    {
        abort_unless((int) $employee->school_id === (int) $school->getKey(), 422, 'The employee does not belong to this school.');
        abort_unless(in_array($employee->role, self::EMPLOYEE_ROLES, true), 422, 'Salary structures can only be assigned to staff employees.');
    }

    private function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }

    /**
     * @param  mixed  $lines
     * @return list<array{name: string, amount: float}>
     */
    private function normalizeLines(mixed $lines): array
    {
        if (! is_array($lines)) {
            return [];
        }

        $normalized = [];
        foreach ($lines as $line) {
            if (! is_array($line) || ! isset($line['name'], $line['amount']) || ! is_numeric($line['amount'])) {
                continue;
            }
            abort_if((float) $line['amount'] < 0, 422, 'Allowance and deduction amounts cannot be negative.');
            $normalized[] = ['name' => trim((string) $line['name']), 'amount' => round((float) $line['amount'], 2)];
        }

        return $normalized;
    }
}
