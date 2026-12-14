<?php

declare(strict_types=1);

namespace App\Domain\Transport\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class RouteCreated extends DomainEvent
{
    public function __construct(
        public readonly string $routeId,
        public readonly string $tenantId,
        public readonly string $routeNumber,
        public readonly string $routeName,
        public readonly string $vehicleId,
    ) {}

    public function toArray(): array
    {
        return [
            'route_id' => $this->routeId,
            'tenant_id' => $this->tenantId,
            'route_number' => $this->routeNumber,
            'route_name' => $this->routeName,
            'vehicle_id' => $this->vehicleId,
        ];
    }
}
