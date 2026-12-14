<?php

declare(strict_types=1);

namespace App\Domain\Payroll\Repositories;

use App\Domain\Payroll\Entities\PayrollRun;
use App\Domain\Payroll\ValueObjects\PayrollRunId;
use App\Domain\Payroll\ValueObjects\PayrollStatus;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<PayrollRun>
 */
interface PayrollRunRepository extends Repository
{
    public function findById(PayrollRunId $id): ?PayrollRun;

    public function findByIdOrFail(PayrollRunId $id): PayrollRun;

    /**
     * @return PayrollRun[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return PayrollRun[]
     */
    public function findByStatus(string $tenantId, PayrollStatus $status): array;

    /**
     * @return PayrollRun[]
     */
    public function findByDateRange(string $tenantId, string $startDate, string $endDate): array;
}
