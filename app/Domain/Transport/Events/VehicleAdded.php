<?php

declare(strict_types=1);

namespace App\Domain\Transport\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class VehicleAdded extends DomainEvent
{
    public function __construct(
        public readonly string $vehicleId,
        public readonly string $tenantId,
        public readonly string $registrationNumber,
        public readonly string $model,
    ) {}

    public function toArray(): array
    {
        return [
            'vehicle_id' => $this->vehicleId,
            'tenant_id' => $this->tenantId,
            'registration_number' => $this->registrationNumber,
            'model' => $this->model,
        ];
    }
}
