<?php

declare(strict_types=1);

namespace App\Application\HR\Services\Handlers;

use App\Application\HR\DTOs\DepartmentDTO;
use App\Application\HR\Queries\ListDepartmentsQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\HR\Repositories\DepartmentRepository;

final class ListDepartmentsHandler implements QueryHandler
{
    public function __construct(
        private readonly DepartmentRepository $departmentRepository,
    ) {}

    /**
     * @return DepartmentDTO[]
     */
    public function handle(ListDepartmentsQuery $query): array
    {
        if ($query->activeOnly) {
            $departments = $this->departmentRepository->findActiveByTenant($query->tenantId);
        } else {
            $departments = $this->departmentRepository->findByTenant($query->tenantId);
        }

        return array_map(fn ($d) => DepartmentDTO::fromEntity($d), $departments);
    }
}
