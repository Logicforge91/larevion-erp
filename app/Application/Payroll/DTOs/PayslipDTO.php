<?php

declare(strict_types=1);

namespace App\Application\Payroll\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Payroll\Entities\Payslip;

final class PayslipDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $payrollRunId,
        public readonly string $employeeId,
        public readonly string $employeeName,
        public readonly string $employeeNumber,
        public readonly string $department,
        public readonly string $designation,
        public readonly string $panNumber,
        public readonly string $bankAccount,
        public readonly string $payPeriodStart,
        public readonly string $payPeriodEnd,
        public readonly int $workingDays,
        public readonly int $paidDays,
        public readonly int $lopDays,
        public readonly string $basicSalary,
        public readonly array $earnings,
        public readonly array $deductions,
        public readonly string $grossEarnings,
        public readonly string $totalDeductions,
        public readonly string $netPay,
        public readonly string $status,
        public readonly ?string $approvedBy,
        public readonly ?string $approvedAt,
        public readonly ?string $paidAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            payrollRunId: $data['payroll_run_id'],
            employeeId: $data['employee_id'],
            employeeName: $data['employee_name'],
            employeeNumber: $data['employee_number'],
            department: $data['department'],
            designation: $data['designation'],
            panNumber: $data['pan_number'],
            bankAccount: $data['bank_account'],
            payPeriodStart: $data['pay_period_start'],
            payPeriodEnd: $data['pay_period_end'],
            workingDays: $data['working_days'],
            paidDays: $data['paid_days'],
            lopDays: $data['lop_days'],
            basicSalary: $data['basic_salary'],
            earnings: $data['earnings'] ?? [],
            deductions: $data['deductions'] ?? [],
            grossEarnings: $data['gross_earnings'],
            totalDeductions: $data['total_deductions'],
            netPay: $data['net_pay'],
            status: $data['status'],
            approvedBy: $data['approved_by'] ?? null,
            approvedAt: $data['approved_at'] ?? null,
            paidAt: $data['paid_at'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Payslip $payslip): self
    {
        return new self(
            id: $payslip->id->value,
            tenantId: $payslip->tenant_id,
            payrollRunId: $payslip->payroll_run_id,
            employeeId: $payslip->employee_id,
            employeeName: $payslip->employee_name,
            employeeNumber: $payslip->employee_number,
            department: $payslip->department,
            designation: $payslip->designation,
            panNumber: $payslip->pan_number,
            bankAccount: $payslip->bank_account,
            payPeriodStart: $payslip->pay_period_start,
            payPeriodEnd: $payslip->pay_period_end,
            workingDays: $payslip->working_days,
            paidDays: $payslip->paid_days,
            lopDays: $payslip->lop_days,
            basicSalary: $payslip->basic_salary->format(),
            earnings: $payslip->earnings,
            deductions: $payslip->deductions,
            grossEarnings: $payslip->gross_earnings->format(),
            totalDeductions: $payslip->total_deductions->format(),
            netPay: $payslip->net_pay->format(),
            status: $payslip->status->value,
            approvedBy: $payslip->approved_by,
            approvedAt: $payslip->approved_at,
            paidAt: $payslip->paid_at,
            createdAt: $payslip->created_at?->toISOString(),
            updatedAt: $payslip->updated_at?->toISOString(),
        );
    }
}
