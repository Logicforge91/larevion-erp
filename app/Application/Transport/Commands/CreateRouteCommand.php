<?php

declare(strict_types=1);

namespace App\Application\Transport\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class CreateRouteCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $routeNumber,
        public readonly string $routeName,
        public readonly string $description,
        public readonly string $startLocation,
        public readonly string $endLocation,
        public readonly float $distanceKm,
        public readonly int $estimatedTimeMinutes,
        public readonly string $vehicleId,
        public readonly ?string $driverId,
        public readonly string $morningStartTime,
        public readonly string $eveningStartTime,
        public readonly array $stops,
        public readonly int $monthlyCharge,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            routeNumber: $dto->routeNumber ?? throw new \InvalidArgumentException('routeNumber is required'),
            routeName: $dto->routeName ?? throw new \InvalidArgumentException('routeName is required'),
            description: $dto->description ?? '',
            startLocation: $dto->startLocation ?? throw new \InvalidArgumentException('startLocation is required'),
            endLocation: $dto->endLocation ?? throw new \InvalidArgumentException('endLocation is required'),
            distanceKm: $dto->distanceKm ?? 0,
            estimatedTimeMinutes: $dto->estimatedTimeMinutes ?? 60,
            vehicleId: $dto->vehicleId ?? throw new \InvalidArgumentException('vehicleId is required'),
            driverId: $dto->driverId,
            morningStartTime: $dto->morningStartTime ?? '07:00',
            eveningStartTime: $dto->eveningStartTime ?? '14:00',
            stops: $dto->stops ?? [],
            monthlyCharge: $dto->monthlyCharge ?? 0,
        );
    }
}
