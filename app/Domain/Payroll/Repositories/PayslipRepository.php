<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Repositories;

use App\Domain\Payroll\Entities\Payslip;
use App\Domain\Payroll\ValueObjects\PayslipId;
use App\Domain\Payroll\ValueObjects\PayslipStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Payslip>
 */
interface PayslipRepository extends Repository
{
    public function findById(PayslipId $id): ?Payslip;

    public function findByIdOrFail(PayslipId $id): Payslip;

    public function findByPayrollRun(string $payrollRunId): array;

    public function findByEmployee(string $employeeId): array;

    /**
     * @return Payslip[]
     */
    public function findByStatus(string $tenantId, PayslipStatus $status): array;

    /**
     * @return Payslip[]
     */
    public function findByDateRange(string $tenantId, string $startDate, string $endDate): array;
}
