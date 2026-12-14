<?php

declare(strict_types=1);

namespace App\Domain\Admissions\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class AdmissionApplicationRejected extends DomainEvent
{
    public function __construct(
        public readonly string $applicationId,
        public readonly string $tenantId,
        public readonly string $reviewedBy,
        public readonly string $reason,
    ) {}

    public function toArray(): array
    {
        return [
            'application_id' => $this->applicationId,
            'tenant_id' => $this->tenantId,
            'reviewed_by' => $this->reviewedBy,
            'reason' => $this->reason,
        ];
    }
}
