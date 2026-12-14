<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\SalaryComponentDTO;
use App\Application\Payroll\Queries\ListSalaryComponentsQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\SalaryComponentRepository;
use App\Domain\Payroll\ValueObjects\SalaryComponentType;

final class ListSalaryComponentsHandler implements QueryHandler
{
    public function __construct(
        private readonly SalaryComponentRepository $repository,
    ) {}

    /**
     * @return SalaryComponentDTO[]
     */
    public function handle(ListSalaryComponentsQuery $query): array
    {
        if ($query->type) {
            $components = $this->repository->findByType($query->tenantId, new SalaryComponentType($query->type));
        } elseif ($query->activeOnly) {
            $components = $this->repository->findActiveByTenant($query->tenantId);
        } else {
            $components = $this->repository->findByTenant($query->tenantId);
        }

        return array_map(fn ($c) => SalaryComponentDTO::fromEntity($c), $components);
    }
}
