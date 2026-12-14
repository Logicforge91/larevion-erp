<?php

declare(strict_types=1);

namespace App\Application\Payroll\Services\Handlers;

use App\Application\Payroll\DTOs\PayslipDTO;
use App\Application\Payroll\Queries\ListPayslipsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Payroll\Repositories\PayslipRepository;
use App\Domain\Payroll\ValueObjects\PayslipStatus;

final class ListPayslipsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly PayslipRepository $repository,
    ) {}

    /**
     * @return PayslipDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListPayslipsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->payrollRunId) {
            $payslips = $this->repository->findByPayrollRun($query->payrollRunId);
        } elseif ($query->employeeId) {
            $payslips = $this->repository->findByEmployee($query->employeeId);
        } elseif ($query->status) {
            $payslips = $this->repository->findByStatus($query->tenantId, new PayslipStatus($query->status));
        } elseif ($query->startDate && $query->endDate) {
            $payslips = $this->repository->findByDateRange($query->tenantId, $query->startDate, $query->endDate);
        } else {
            $payslips = $this->repository->findByDateRange($query->tenantId, '1900-01-01', '2100-12-31');
        }

        // Filter by tenant
        $payslips = array_filter($payslips, fn ($p) => $p->tenant_id === $query->tenantId);

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $payslips = array_slice($payslips, $offset, $query->perPage);

        return array_map(fn ($p) => PayslipDTO::fromEntity($p), $payslips);
    }
}
