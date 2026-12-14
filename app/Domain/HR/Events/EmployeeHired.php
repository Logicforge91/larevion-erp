<?php

declare(strict_types=1);

namespace App\Domain\HR\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class EmployeeHired extends DomainEvent
{
    public function __construct(
        public readonly string $employeeId,
        public readonly string $tenantId,
        public readonly string $employeeNumber,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
    ) {}

    public function toArray(): array
    {
        return [
            'employee_id' => $this->employeeId,
            'tenant_id' => $this->tenantId,
            'employee_number' => $this->employeeNumber,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'email' => $this->email,
        ];
    }
}
