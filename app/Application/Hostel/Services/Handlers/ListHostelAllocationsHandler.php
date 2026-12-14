<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\DTOs\HostelAllocationDTO;
use App\Application\Hostel\Queries\ListHostelAllocationsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Hostel\Repositories\HostelAllocationRepository;
use App\Domain\Hostel\ValueObjects\AllocationStatus;

final class ListHostelAllocationsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly HostelAllocationRepository $repository,
    ) {}

    /**
     * @return HostelAllocationDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListHostelAllocationsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->studentId) {
            $allocation = $this->repository->findByStudent($query->studentId);
            if (! $allocation) {
                return [];
            }
            $allocations = [$allocation];
        } elseif ($query->hostelId) {
            $allocations = $this->repository->findByHostel($query->hostelId);
        } elseif ($query->roomId) {
            $allocations = $this->repository->findByRoom($query->roomId);
        } elseif ($query->status) {
            $allocations = $this->repository->findByStatus($query->tenantId, new AllocationStatus($query->status));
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

        return array_map(fn ($a) => HostelAllocationDTO::fromEntity($a), $allocations);
    }
}
