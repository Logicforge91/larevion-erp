<?php

declare(strict_types=1);

namespace App\Application\Transport\Services\Handlers;

use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Transport\DTOs\TransportAllocationDTO;
use App\Application\Transport\Queries\GetTransportAllocationQuery;
use App\Domain\Transport\Repositories\TransportAllocationRepository;

final class GetTransportAllocationHandler implements QueryHandler
{
    public function __construct(
        private readonly TransportAllocationRepository $repository,
    ) {}

    public function handle(GetTransportAllocationQuery $query): TransportAllocationDTO
    {
        $allocation = $this->repository->findByIdOrFail($query->allocationId);

        if ($query->tenantId !== $allocation->tenant_id) {
            throw new \DomainException('Transport allocation not found');
        }

        return TransportAllocationDTO::fromEntity($allocation);
    }
}
