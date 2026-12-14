<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\EmployeeSalaryStructureDTO;
use App\Application\Payroll\Queries\GetEmployeeSalaryStructureQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\EmployeeSalaryStructureRepository;

final class GetEmployeeSalaryStructureHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly EmployeeSalaryStructureRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetEmployeeSalaryStructureQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $structure = $this->repository->findByIdOrFail($query->structureId);

        if ($query->tenantId !== $structure->tenant_id) {
            throw new \DomainException('Salary structure not found');
        }

        return EmployeeSalaryStructureDTO::fromEntity($structure);
    }
}
