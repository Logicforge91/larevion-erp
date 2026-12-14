<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\DTOs\HostelDTO;
use App\Application\Hostel\Queries\GetHostelQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Hostel\Repositories\HostelRepository;
use App\Domain\Hostel\ValueObjects\HostelId;

final class GetHostelHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly HostelRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetHostelQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $hostel = $this->repository->findByIdOrFail(new HostelId($query->hostelId));

        if ($query->tenantId !== $hostel->tenant_id) {
            throw new \DomainException('Hostel not found');
        }

        return HostelDTO::fromEntity($hostel);
    }
}
