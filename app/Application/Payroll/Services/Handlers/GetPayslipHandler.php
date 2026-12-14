<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\PayslipDTO;
use App\Application\Payroll\Queries\GetPayslipQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\PayslipRepository;
use App\Domain\Payroll\ValueObjects\PayslipId;

final class GetPayslipHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly PayslipRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetPayslipQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $payslip = $this->repository->findByIdOrFail(new PayslipId($query->payslipId));

        if ($query->tenantId !== $payslip->tenant_id) {
            throw new \DomainException('Payslip not found');
        }

        return PayslipDTO::fromEntity($payslip);
    }
}
