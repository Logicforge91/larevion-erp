<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class PayrollRunCompleted extends DomainEvent
{
    public function __construct(
        public readonly string $payrollRunId,
        public readonly string $tenantId,
        public readonly int $totalGross,
        public readonly int $totalDeductions,
        public readonly int $totalNet,
        public readonly int $employeeCount,
    ) {}

    public function toArray(): array
    {
        return [
            'payroll_run_id' => $this->payrollRunId,
            'tenant_id' => $this->tenantId,
            'total_gross' => $this->totalGross,
            'total_deductions' => $this->totalDeductions,
            'total_net' => $this->totalNet,
            'employee_count' => $this->employeeCount,
        ];
    }
}
