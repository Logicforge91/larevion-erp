<?php

declare(strict_types=1);

namespace App\Domain\HR\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class EmployeeTerminated extends DomainEvent
{
    public function __construct(
        public readonly string $employeeId,
        public readonly string $tenantId,
        public readonly string $employeeNumber,
        public readonly string $reason,
    ) {}

    public function toArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'tenant_id' => $this->tenantId,
            'employee_number' => $this->employeeNumber,
            'reason' => $this->reason,
        ];
    }
}
