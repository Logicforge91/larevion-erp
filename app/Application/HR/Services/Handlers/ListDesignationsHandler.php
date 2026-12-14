<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\DTOs\DesignationDTO;
use App\Application\HR\Queries\ListDesignationsQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\HR\Repositories\DesignationRepository;

final class ListDesignationsHandler implements QueryHandler
{
    public function __construct(
        private readonly DesignationRepository $designationRepository,
    ) {}

    /**
     * @return DesignationDTO[]
     */
    public function handle(ListDesignationsQuery $query): array
    {
        if ($query->activeOnly) {
            $designations = $this->designationRepository->findActiveByTenant($query->tenantId);
        } else {
            $designations = $this->designationRepository->findByTenant($query->tenantId);
        }

        return array_map(fn ($d) => DesignationDTO::fromEntity($d), $designations);
    }
}
