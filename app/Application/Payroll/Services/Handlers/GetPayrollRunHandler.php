<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\PayrollRunDTO;
use App\Application\Payroll\Queries\GetPayrollRunQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\PayrollRunRepository;
use App\Domain\Payroll\ValueObjects\PayrollRunId;

final class GetPayrollRunHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly PayrollRunRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetPayrollRunQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $run = $this->repository->findByIdOrFail(new PayrollRunId($query->payrollRunId));

        if ($query->tenantId !== $run->tenant_id) {
            throw new \DomainException('Payroll run not found');
        }

        return PayrollRunDTO::fromEntity($run);
    }
}
