<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Transport\DTOs\VehicleDTO;
use App\Application\Transport\Queries\GetVehicleQuery;
use App\Domain\Transport\Repositories\VehicleRepository;
use App\Domain\Transport\ValueObjects\VehicleId;

final class GetVehicleHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly VehicleRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetVehicleQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $vehicle = $this->repository->findByIdOrFail(new VehicleId($query->vehicleId));

        if ($query->tenantId !== $vehicle->tenant_id) {
            throw new \DomainException('Vehicle not found');
        }

        return VehicleDTO::fromEntity($vehicle);
    }
}
