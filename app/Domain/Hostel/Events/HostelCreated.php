<?php

declare(strict_types=1);

namespace App\Domain\Hostel\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class HostelCreated extends DomainEvent
{
    public function __construct(
        public readonly string $hostelId,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $type,
    ) {}

    public function toArray(): array
    {
        return [
            'hostel_id' => $this->hostelId,
            'tenant_id' => $this->tenantId,
            'name' => $this->name,
            'code' => $this->code,
            'type' => $this->type,
        ];
    }
}
