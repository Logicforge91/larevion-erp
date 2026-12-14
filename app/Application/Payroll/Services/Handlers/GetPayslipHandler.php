<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\PayslipDTO;
use App\Application\Payroll\Queries\GetPayslipQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\PayslipRepository;
use App\Domain\Payroll\ValueObjects\PayslipId;

final class GetPayslipHandler implements QueryHandler
{
    public function __construct(
        private readonly PayslipRepository $repository,
    ) {}

    public function handle(GetPayslipQuery $query): PayslipDTO
    {
        $payslip = $this->repository->findByIdOrFail(new PayslipId($query->payslipId));

        if ($query->tenantId !== $payslip->tenant_id) {
            throw new \DomainException('Payslip not found');
        }

        return PayslipDTO::fromEntity($payslip);
    }
}
