<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Transport\DTOs\RouteDTO;
use App\Application\Transport\Queries\ListRoutesQuery;
use App\Domain\Transport\Repositories\RouteRepository;
use App\Domain\Transport\ValueObjects\RouteStatus;

final class ListRoutesHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly RouteRepository $repository,
    ) {}

    /**
     * @return RouteDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListRoutesQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->status) {
            $routes = $this->repository->findByStatus($query->tenantId, new RouteStatus($query->status));
        } elseif ($query->activeOnly) {
            $routes = $this->repository->findActiveRoutes($query->tenantId);
        } else {
            $routes = $this->repository->findByTenant($query->tenantId);
        }

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $routes = array_slice($routes, $offset, $query->perPage);

        return array_map(fn ($r) => RouteDTO::fromEntity($r), $routes);
    }
}
