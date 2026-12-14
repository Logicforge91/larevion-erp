<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Transport\DTOs\RouteDTO;
use App\Application\Transport\Queries\GetRouteQuery;
use App\Domain\Transport\Repositories\RouteRepository;
use App\Domain\Transport\ValueObjects\RouteId;

final class GetRouteHandler implements QueryHandler
{
    public function __construct(
        private readonly RouteRepository $repository,
    ) {}

    public function handle(GetRouteQuery $query): RouteDTO
    {
        $route = $this->repository->findByIdOrFail(new RouteId($query->routeId));

        if ($query->tenantId !== $route->tenant_id) {
            throw new \DomainException('Route not found');
        }

        return RouteDTO::fromEntity($route);
    }
}
