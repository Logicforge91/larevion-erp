<?php

declare(strict_types=1);

namespace App\Domain\Hostel\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class RoomCreated extends DomainEvent
{
    public function __construct(
        public readonly string $roomId,
        public readonly string $tenantId,
        public readonly string $hostelId,
        public readonly string $roomNumber,
        public readonly int $totalBeds,
    ) {}

    public function toArray(): array
    {
        return [
            'room_id' => $this->roomId,
            'tenant_id' => $this->tenantId,
            'hostel_id' => $this->hostelId,
            'room_number' => $this->roomNumber,
            'total_beds' => $this->totalBeds,
        ];
    }
}
