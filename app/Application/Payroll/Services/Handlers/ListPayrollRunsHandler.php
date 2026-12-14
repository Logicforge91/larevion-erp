<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\PayrollRunDTO;
use App\Application\Payroll\Queries\ListPayrollRunsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\PayrollRunRepository;
use App\Domain\Payroll\ValueObjects\PayrollStatus;

final class ListPayrollRunsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly PayrollRunRepository $repository,
    ) {}

    /**
     * @return PayrollRunDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListPayrollRunsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->status) {
            $runs = $this->repository->findByStatus($query->tenantId, new PayrollStatus($query->status));
        } elseif ($query->startDate && $query->endDate) {
            $runs = $this->repository->findByDateRange($query->tenantId, $query->startDate, $query->endDate);
        } else {
            $runs = $this->repository->findByTenant($query->tenantId);
        }

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $runs = array_slice($runs, $offset, $query->perPage);

        return array_map(fn ($r) => PayrollRunDTO::fromEntity($r), $runs);
    }
}
