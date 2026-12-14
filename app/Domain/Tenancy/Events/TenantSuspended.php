<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class TenantSuspended extends DomainEvent
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $reason,
    ) {}

    public function toArray(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'reason' => $this->reason,
        ];
    }
}
