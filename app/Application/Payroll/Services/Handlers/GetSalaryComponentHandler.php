<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\SalaryComponentDTO;
use App\Application\Payroll\Queries\GetSalaryComponentQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\SalaryComponentRepository;

final class GetSalaryComponentHandler implements QueryHandler
{
    public function __construct(
        private readonly SalaryComponentRepository $repository,
    ) {}

    public function handle(GetSalaryComponentQuery $query): SalaryComponentDTO
    {
        $component = $this->repository->findByIdOrFail($query->componentId);

        if ($query->tenantId !== $component->tenant_id) {
            throw new \DomainException('Salary component not found');
        }

        return SalaryComponentDTO::fromEntity($component);
    }
}
