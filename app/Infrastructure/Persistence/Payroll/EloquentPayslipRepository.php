<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Payroll;

use App\Domain\Payroll\Entities\Payslip;
use App\Domain\Payroll\Repositories\PayslipRepository;
use App\Domain\Payroll\ValueObjects\Money;
use App\Domain\Payroll\ValueObjects\PayslipId;
use App\Domain\Payroll\ValueObjects\PayslipStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentPayslipRepository extends EloquentRepository implements PayslipRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Payslip::class);
    }

    public function findById(PayslipId $id): ?Payslip
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(PayslipId $id): Payslip
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(Payslip::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return Payslip[]
     */
    public function findByPayrollRun(string $payrollRunId): array
    {
        return $this->modelClass::where('payroll_run_id', $payrollRunId)
            ->orderBy('employee_number')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Payslip[]
     */
    public function findByEmployee(string $employeeId): array
    {
        return $this->modelClass::where('employee_id', $employeeId)
            ->orderBy('pay_period_start', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Payslip[]
     */
    public function findByStatus(string $tenantId, PayslipStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderBy('pay_period_start', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Payslip[]
     */
    public function findByDateRange(string $tenantId, string $startDate, string $endDate): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->whereBetween('pay_period_start', [$startDate, $endDate])
            ->orderBy('pay_period_start', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Payslip $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->payroll_run_id = $entity->payroll_run_id;
        $model->employee_id = $entity->employee_id;
        $model->employee_name = $entity->employee_name;
        $model->employee_number = $entity->employee_number;
        $model->department = $entity->department;
        $model->designation = $entity->designation;
        $model->pan_number = $entity->pan_number;
        $model->bank_account = $entity->bank_account;
        $model->pay_period_start = $entity->pay_period_start;
        $model->pay_period_end = $entity->pay_period_end;
        $model->working_days = $entity->working_days;
        $model->paid_days = $entity->paid_days;
        $model->lop_days = $entity->lop_days;
        $model->basic_salary = $entity->basic_salary->amount;
        $model->earnings = $entity->earnings;
        $model->deductions = $entity->deductions;
        $model->gross_earnings = $entity->gross_earnings->amount;
        $model->total_deductions = $entity->total_deductions->amount;
        $model->net_pay = $entity->net_pay->amount;
        $model->status = $entity->status->value;
        $model->approved_by = $entity->approved_by;
        $model->approved_at = $entity->approved_at;
        $model->paid_at = $entity->paid_at;

        return $model;
    }

    protected function toEntity(Model $model): Payslip
    {
        $payslip = new Payslip([
            'id' => new PayslipId($model->id),
            'tenant_id' => $model->tenant_id,
            'payroll_run_id' => $model->payroll_run_id,
            'employee_id' => $model->employee_id,
            'employee_name' => $model->employee_name,
            'employee_number' => $model->employee_number,
            'department' => $model->department,
            'designation' => $model->designation,
            'pan_number' => $model->pan_number,
            'bank_account' => $model->bank_account,
            'pay_period_start' => $model->pay_period_start,
            'pay_period_end' => $model->pay_period_end,
            'working_days' => $model->working_days,
            'paid_days' => $model->paid_days,
            'lop_days' => $model->lop_days,
            'basic_salary' => new Money($model->basic_salary),
            'earnings' => $model->earnings ?? [],
            'deductions' => $model->deductions ?? [],
            'gross_earnings' => new Money($model->gross_earnings),
            'total_deductions' => new Money($model->total_deductions),
            'net_pay' => new Money($model->net_pay),
            'status' => new PayslipStatus($model->status),
            'approved_by' => $model->approved_by,
            'approved_at' => $model->approved_at,
            'paid_at' => $model->paid_at,
        ]);
        $payslip->setRawAttributes($model->getAttributes(), true);

        return $payslip;
    }
}
