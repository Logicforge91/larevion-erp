<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Transport\DTOs\TransportAllocationDTO;
use App\Application\Transport\Queries\ListTransportAllocationsQuery;
use App\Domain\Transport\Repositories\TransportAllocationRepository;

final class ListTransportAllocationsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly TransportAllocationRepository $repository,
    ) {}

    /**
     * @return TransportAllocationDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListTransportAllocationsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->studentId) {
            $allocations = $this->repository->findByStudent($query->studentId);
            if (! $allocations) {
                return [];
            }
            $allocations = [$allocations];
        } elseif ($query->routeId) {
            $allocations = $this->repository->findByRoute($query->routeId);
        } elseif ($query->activeOnly) {
            $allocations = $this->repository->findActiveByTenant($query->tenantId);
        } else {
            $allocations = $this->repository->findByTenant($query->tenantId);
        }

        // Filter by tenant
        $allocations = array_filter($allocations, fn ($a) => $a->tenant_id === $query->tenantId);

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $allocations = array_slice($allocations, $offset, $query->perPage);

        return array_map(fn ($a) => TransportAllocationDTO::fromEntity($a), $allocations);
    }
}
