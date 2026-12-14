<?php

declare(strict_types=1);

namespace App\Domain\HR\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class EmployeePromoted extends DomainEvent
{
    public function __construct(
        public readonly string $employeeId,
        public readonly string $tenantId,
        public readonly ?string $oldDesignationId,
        public readonly string $newDesignationId,
        public readonly int $oldSalary,
        public readonly int $newSalary,
    ) {}

    public function toArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'tenant_id' => $this->tenantId,
            'old_designation_id' => $this->oldDesignationId,
            'new_designation_id' => $this->newDesignationId,
            'old_salary' => $this->oldSalary,
            'new_salary' => $this->newSalary,
        ];
    }
}
