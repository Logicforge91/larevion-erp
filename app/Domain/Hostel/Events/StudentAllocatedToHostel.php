<?php

declare(strict_types=1);

namespace App\Domain\Hostel\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class StudentAllocatedToHostel extends DomainEvent
{
    public function __construct(
        public readonly string $allocationId,
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly string $hostelId,
        public readonly string $roomId,
        public readonly string $bedNumber,
    ) {}

    public function toArray(): array
    {
        return [
            'allocation_id' => $this->allocationId,
            'tenant_id' => $this->tenantId,
            'student_id' => $this->studentId,
            'hostel_id' => $this->hostelId,
            'room_id' => $this->roomId,
            'bed_number' => $this->bedNumber,
        ];
    }
}
