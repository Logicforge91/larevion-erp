<?php

declare(strict_types=1);

namespace App\Application\Transport\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateRouteCommand implements Command
{
    public function __construct(
        public readonly string $routeId,
        public readonly string $tenantId,
        public readonly ?string $routeName,
        public readonly ?string $description,
        public readonly ?string $startLocation,
        public readonly ?string $endLocation,
        public readonly ?float $distanceKm,
        public readonly ?int $estimatedTimeMinutes,
        public readonly ?string $vehicleId,
        public readonly ?string $driverId,
        public readonly ?string $status,
        public readonly ?string $morningStartTime,
        public readonly ?string $eveningStartTime,
        public readonly ?array $stops,
        public readonly ?int $monthlyCharge,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            routeId: $dto->routeId ?? throw new \InvalidArgumentException('routeId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            routeName: $dto->routeName,
            description: $dto->description,
            startLocation: $dto->startLocation,
            endLocation: $dto->endLocation,
            distanceKm: $dto->distanceKm,
            estimatedTimeMinutes: $dto->estimatedTimeMinutes,
            vehicleId: $dto->vehicleId,
            driverId: $dto->driverId,
            status: $dto->status,
            morningStartTime: $dto->morningStartTime,
            eveningStartTime: $dto->eveningStartTime,
            stops: $dto->stops,
            monthlyCharge: $dto->monthlyCharge,
        );
    }
}
