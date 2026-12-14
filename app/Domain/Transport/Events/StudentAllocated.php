<?php

declare(strict_types=1);

namespace App\Domain\Transport\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class StudentAllocated extends DomainEvent
{
    public function __construct(
        public readonly string $allocationId,
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly string $routeId,
        public readonly string $pickupPoint,
    ) {}

    public function toArray(): array
    {
        return [
            'allocation_id' => $this->allocationId,
            'tenant_id' => $this->tenantId,
            'student_id' => $this->studentId,
            'route_id' => $this->routeId,
            'pickup_point' => $this->pickupPoint,
        ];
    }
}
