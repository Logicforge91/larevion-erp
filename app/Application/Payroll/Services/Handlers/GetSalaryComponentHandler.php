<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\SalaryComponentDTO;
use App\Application\Payroll\Queries\GetSalaryComponentQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\SalaryComponentRepository;

final class GetSalaryComponentHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly SalaryComponentRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetSalaryComponentQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $component = $this->repository->findByIdOrFail($query->componentId);

        if ($query->tenantId !== $component->tenant_id) {
            throw new \DomainException('Salary component not found');
        }

        return SalaryComponentDTO::fromEntity($component);
    }
}
