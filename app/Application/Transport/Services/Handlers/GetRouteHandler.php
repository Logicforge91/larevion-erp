<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Transport\DTOs\RouteDTO;
use App\Application\Transport\Queries\GetRouteQuery;
use App\Domain\Transport\Repositories\RouteRepository;
use App\Domain\Transport\ValueObjects\RouteId;

final class GetRouteHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly RouteRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetRouteQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $route = $this->repository->findByIdOrFail(new RouteId($query->routeId));

        if ($query->tenantId !== $route->tenant_id) {
            throw new \DomainException('Route not found');
        }

        return RouteDTO::fromEntity($route);
    }
}
