<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\EmployeeSalaryStructureDTO;
use App\Application\Payroll\Queries\GetEmployeeSalaryStructureQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\EmployeeSalaryStructureRepository;

final class GetEmployeeSalaryStructureHandler implements QueryHandler
{
    public function __construct(
        private readonly EmployeeSalaryStructureRepository $repository,
    ) {}

    public function handle(GetEmployeeSalaryStructureQuery $query): EmployeeSalaryStructureDTO
    {
        $structure = $this->repository->findByIdOrFail($query->structureId);

        if ($query->tenantId !== $structure->tenant_id) {
            throw new \DomainException('Salary structure not found');
        }

        return EmployeeSalaryStructureDTO::fromEntity($structure);
    }
}
