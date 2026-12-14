<?php

declare(strict_types=1);

namespace App\Domain\Transport\Repositories;

use App\Domain\Shared\Kernel\Repository;
use App\Domain\Transport\Entities\Route;
use App\Domain\Transport\ValueObjects\RouteId;
use App\Domain\Transport\ValueObjects\RouteStatus;

/**
 * @extends Repository<Route>
 */
interface RouteRepository extends Repository
{
    public function findById(RouteId $id): ?Route;

    public function findByIdOrFail(RouteId $id): Route;

    public function findByRouteNumber(string $tenantId, string $routeNumber): ?Route;

    /**
     * @return Route[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Route[]
     */
    public function findByStatus(string $tenantId, RouteStatus $status): array;

    /**
     * @return Route[]
     */
    public function findActiveRoutes(string $tenantId): array;

    /**
     * @return Route[]
     */
    public function findByVehicle(string $vehicleId): array;
}
