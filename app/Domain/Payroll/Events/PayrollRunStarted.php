<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class PayrollRunStarted extends DomainEvent
{
    public function __construct(
        public readonly string $payrollRunId,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $periodStart,
        public readonly string $periodEnd,
    ) {}

    public function toArray(): array
    {
        return [
            'payroll_run_id' => $this->payrollRunId,
            'tenant_id' => $this->tenantId,
            'name' => $this->name,
            'period_start' => $this->periodStart,
            'period_end' => $this->periodEnd,
        ];
    }
}
