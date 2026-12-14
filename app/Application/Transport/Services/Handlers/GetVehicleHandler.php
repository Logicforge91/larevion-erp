<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Transport\DTOs\VehicleDTO;
use App\Application\Transport\Queries\GetVehicleQuery;
use App\Domain\Transport\Repositories\VehicleRepository;
use App\Domain\Transport\ValueObjects\VehicleId;

final class GetVehicleHandler implements QueryHandler
{
    public function __construct(
        private readonly VehicleRepository $repository,
    ) {}

    public function handle(GetVehicleQuery $query): VehicleDTO
    {
        $vehicle = $this->repository->findByIdOrFail(new VehicleId($query->vehicleId));

        if ($query->tenantId !== $vehicle->tenant_id) {
            throw new \DomainException('Vehicle not found');
        }

        return VehicleDTO::fromEntity($vehicle);
    }
}
