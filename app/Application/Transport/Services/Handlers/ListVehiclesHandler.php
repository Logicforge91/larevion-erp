<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Transport\DTOs\VehicleDTO;
use App\Application\Transport\Queries\ListVehiclesQuery;
use App\Domain\Transport\Repositories\VehicleRepository;
use App\Domain\Transport\ValueObjects\VehicleStatus;
use App\Domain\Transport\ValueObjects\VehicleType;

final class ListVehiclesHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly VehicleRepository $repository,
    ) {}

    /**
     * @return VehicleDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListVehiclesQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->status) {
            $vehicles = $this->repository->findByStatus($query->tenantId, new VehicleStatus($query->status));
        } elseif ($query->type) {
            $vehicles = $this->repository->findByType($query->tenantId, new VehicleType($query->type));
        } elseif ($query->activeOnly) {
            $vehicles = $this->repository->findActiveVehicles($query->tenantId);
        } else {
            $vehicles = $this->repository->findByTenant($query->tenantId);
        }

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $vehicles = array_slice($vehicles, $offset, $query->perPage);

        return array_map(fn ($v) => VehicleDTO::fromEntity($v), $vehicles);
    }
}
