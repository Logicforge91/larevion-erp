<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\EmployeeSalaryStructureDTO;
use App\Application\Payroll\Queries\ListEmployeeSalaryStructuresQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\EmployeeSalaryStructureRepository;

final class ListEmployeeSalaryStructuresHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly EmployeeSalaryStructureRepository $repository,
    ) {}

    /**
     * @return EmployeeSalaryStructureDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListEmployeeSalaryStructuresQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->employeeId) {
            $structures = $this->repository->findByEmployee($query->employeeId);
        } elseif ($query->activeOnly) {
            $structures = $this->repository->findActiveByTenant($query->tenantId);
        } else {
            $structures = $this->repository->findByTenant($query->tenantId);
        }

        // Filter by tenant if needed
        $structures = array_filter($structures, fn ($s) => $s->tenant_id === $query->tenantId);

        return array_map(fn ($s) => EmployeeSalaryStructureDTO::fromEntity($s), $structures);
    }
}
