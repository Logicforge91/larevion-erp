<?php

declare(strict_types=1);

namespace App\Application\Hostel\Services\Handlers;

use App\Application\Hostel\DTOs\HostelDTO;
use App\Application\Hostel\Queries\ListHostelsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Hostel\Repositories\HostelRepository;
use App\Domain\Hostel\ValueObjects\HostelType;

final class ListHostelsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly HostelRepository $repository,
    ) {}

    /**
     * @return HostelDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListHostelsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->type) {
            $hostels = $this->repository->findByType($query->tenantId, new HostelType($query->type));
        } elseif ($query->activeOnly) {
            $hostels = $this->repository->findActiveHostels($query->tenantId);
        } else {
            $hostels = $this->repository->findByTenant($query->tenantId);
        }

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $hostels = array_slice($hostels, $offset, $query->perPage);

        return array_map(fn ($h) => HostelDTO::fromEntity($h), $hostels);
    }
}
