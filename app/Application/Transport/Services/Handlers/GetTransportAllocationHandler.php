<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Transport\DTOs\TransportAllocationDTO;
use App\Application\Transport\Queries\GetTransportAllocationQuery;
use App\Domain\Transport\Repositories\TransportAllocationRepository;

final class GetTransportAllocationHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly TransportAllocationRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetTransportAllocationQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $allocation = $this->repository->findByIdOrFail($query->allocationId);

        if ($query->tenantId !== $allocation->tenant_id) {
            throw new \DomainException('Transport allocation not found');
        }

        return TransportAllocationDTO::fromEntity($allocation);
    }
}
