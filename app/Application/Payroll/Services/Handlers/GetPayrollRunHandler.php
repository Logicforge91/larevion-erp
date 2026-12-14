<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\PayrollRunDTO;
use App\Application\Payroll\Queries\GetPayrollRunQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\PayrollRunRepository;
use App\Domain\Payroll\ValueObjects\PayrollRunId;

final class GetPayrollRunHandler implements QueryHandler
{
    public function __construct(
        private readonly PayrollRunRepository $repository,
    ) {}

    public function handle(GetPayrollRunQuery $query): PayrollRunDTO
    {
        $run = $this->repository->findByIdOrFail(new PayrollRunId($query->payrollRunId));

        if ($query->tenantId !== $run->tenant_id) {
            throw new \DomainException('Payroll run not found');
        }

        return PayrollRunDTO::fromEntity($run);
    }
}
