<?php

declare(strict_types=1);

namespace App\Domain\Tenancy\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class TenantCreated extends DomainEvent
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $domain,
    ) {}

    public function toArray(): array
    {
        return [
            'tenant_id' => $this->tenantId,
            'name' => $this->name,
            'domain' => $this->domain,
        ];
    }
}
