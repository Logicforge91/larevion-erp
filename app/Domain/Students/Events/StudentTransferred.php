<?php

declare(strict_types=1);

namespace App\Domain\Students\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class StudentTransferred extends DomainEvent
{
    public function __construct(
        public readonly string $studentId,
        public readonly string $fromTenantId,
        public readonly string $toTenantId,
        public readonly string $reason,
    ) {}

    public function toArray(): array
    {
        return [
            'student_id' => $this->studentId,
            'from_tenant_id' => $this->fromTenantId,
            'to_tenant_id' => $this->toTenantId,
            'reason' => $this->reason,
        ];
    }
}
