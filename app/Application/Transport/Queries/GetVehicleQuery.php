<?php

declare(strict_types=1);

namespace App\Application\Transport\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class GetVehicleQuery implements Query
{
    public function __construct(
        public readonly string $vehicleId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            vehicleId: $dto->vehicleId ?? throw new \InvalidArgumentException('vehicleId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}
