<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class PayslipGenerated extends DomainEvent
{
    public function __construct(
        public readonly string $payslipId,
        public readonly string $tenantId,
        public readonly string $payrollRunId,
        public readonly string $employeeId,
        public readonly int $grossEarnings,
        public readonly int $totalDeductions,
        public readonly int $netPay,
    ) {}

    public function toArray(): array
    {
        return [
            'payslip_id' => $this->payslipId,
            'tenant_id' => $this->tenantId,
            'payroll_run_id' => $this->payrollRunId,
            'employee_id' => $this->employeeId,
            'gross_earnings' => $this->grossEarnings,
            'total_deductions' => $this->totalDeductions,
            'net_pay' => $this->netPay,
        ];
    }
}
