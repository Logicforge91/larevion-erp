<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class TenantActivated extends DomainEvent
{
    public function __construct(
        public readonly string $tenantId,
    ) {}

    public function toArray(): array
    {
        return [
            'tenant_id' => $this->tenantId,
        ];
    }
}
