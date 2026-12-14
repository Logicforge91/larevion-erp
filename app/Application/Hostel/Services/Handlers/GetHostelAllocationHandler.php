<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\DTOs\HostelAllocationDTO;
use App\Application\Hostel\Queries\GetHostelAllocationQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Hostel\Repositories\HostelAllocationRepository;

final class GetHostelAllocationHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly HostelAllocationRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetHostelAllocationQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $allocation = $this->repository->findByIdOrFail($query->allocationId);

        if ($query->tenantId !== $allocation->tenant_id) {
            throw new \DomainException('Hostel allocation not found');
        }

        return HostelAllocationDTO::fromEntity($allocation);
    }
}
