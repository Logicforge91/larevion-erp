<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Entities;

use App\Domain\Payroll\ValueObjects\Money;
use App\Domain\Payroll\ValueObjects\PayslipId;
use App\Domain\Payroll\ValueObjects\PayslipStatus;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

final class Payslip extends Entity
{
    public function __construct(
        public PayslipId $id,
        public string $tenant_id,
        public string $payroll_run_id,
        public string $employee_id,
        public string $employee_name,
        public string $employee_number,
        public string $department,
        public string $designation,
        public string $pan_number,
        public string $bank_account,
        public string $pay_period_start,
        public string $pay_period_end,
        public int $working_days,
        public int $paid_days,
        public int $lop_days,
        public Money $basic_salary,
        public array $earnings,
        public array $deductions,
        public Money $gross_earnings,
        public Money $total_deductions,
        public Money $net_pay,
        public PayslipStatus $status,
        public ?string $approved_by,
        public ?string $approved_at,
        public ?string $paid_at,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? PayslipId::generate(),
            tenant_id: $data['tenant_id'],
            payroll_run_id: $data['payroll_run_id'],
            employee_id: $data['employee_id'],
            employee_name: $data['employee_name'],
            employee_number: $data['employee_number'],
            department: $data['department'],
            designation: $data['designation'],
            pan_number: $data['pan_number'],
            bank_account: $data['bank_account'],
            pay_period_start: $data['pay_period_start'],
            pay_period_end: $data['pay_period_end'],
            working_days: $data['working_days'],
            paid_days: $data['paid_days'],
            lop_days: $data['lop_days'],
            basic_salary: $data['basic_salary'] instanceof Money ? $data['basic_salary'] : Money::fromDecimal((string) $data['basic_salary']),
            earnings: $data['earnings'] ?? [],
            deductions: $data['deductions'] ?? [],
            gross_earnings: $data['gross_earnings'] instanceof Money ? $data['gross_earnings'] : Money::fromDecimal((string) $data['gross_earnings']),
            total_deductions: $data['total_deductions'] instanceof Money ? $data['total_deductions'] : Money::fromDecimal((string) $data['total_deductions']),
            net_pay: $data['net_pay'] instanceof Money ? $data['net_pay'] : Money::fromDecimal((string) $data['net_pay']),
            status: new PayslipStatus(PayslipStatus::GENERATED),
            approved_by: null,
            approved_at: null,
            paid_at: null,
        );
    }

    public function approve(string $approvedBy): void
    {
        if (! $this->status->equals(new PayslipStatus(PayslipStatus::GENERATED))) {
            throw new \DomainException('Only generated payslips can be approved');
        }
        $this->status = new PayslipStatus(PayslipStatus::APPROVED);
        $this->approved_by = $approvedBy;
        $this->approved_at = Carbon::now()->toISOString();
    }

    public function markPaid(): void
    {
        if (! $this->status->equals(new PayslipStatus(PayslipStatus::APPROVED))) {
            throw new \DomainException('Only approved payslips can be marked as paid');
        }
        $this->status = new PayslipStatus(PayslipStatus::PAID);
        $this->paid_at = Carbon::now()->toISOString();
    }

    public function cancel(): void
    {
        if ($this->status->equals(new PayslipStatus(PayslipStatus::PAID))) {
            throw new \DomainException('Paid payslips cannot be cancelled');
        }
        $this->status = new PayslipStatus(PayslipStatus::CANCELLED);
    }

    public function getEarningsTotal(): Money
    {
        return $this->gross_earnings;
    }

    public function getDeductionsTotal(): Money
    {
        return $this->total_deductions;
    }
}
