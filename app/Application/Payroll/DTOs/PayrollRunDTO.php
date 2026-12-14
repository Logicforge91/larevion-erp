<?php

declare(strict_types=1);

namespace App\Application\Payroll\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Payroll\Entities\PayrollRun;

final class PayrollRunDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $periodStart,
        public readonly string $periodEnd,
        public readonly string $status,
        public readonly array $employeeIds,
        public readonly ?string $processedBy,
        public readonly ?string $processedAt,
        public readonly string $totalGross,
        public readonly string $totalDeductions,
        public readonly string $totalNet,
        public readonly int $employeeCount,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            name: $data['name'],
            periodStart: $data['period_start'],
            periodEnd: $data['period_end'],
            status: $data['status'],
            employeeIds: $data['employee_ids'] ?? [],
            processedBy: $data['processed_by'] ?? null,
            processedAt: $data['processed_at'] ?? null,
            totalGross: $data['total_gross'] ?? '0.00',
            totalDeductions: $data['total_deductions'] ?? '0.00',
            totalNet: $data['total_net'] ?? '0.00',
            employeeCount: $data['employee_count'] ?? 0,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(PayrollRun $run): self
    {
        return new self(
            id: $run->id->value,
            tenantId: $run->tenant_id,
            name: $run->name,
            periodStart: $run->period_start,
            periodEnd: $run->period_end,
            status: $run->status->value,
            employeeIds: $run->employee_ids,
            processedBy: $run->processed_by,
            processedAt: $run->processed_at,
            totalGross: $run->total_gross->format(),
            totalDeductions: $run->total_deductions->format(),
            totalNet: $run->total_net->format(),
            employeeCount: $run->employee_count,
            createdAt: $run->created_at?->toISOString(),
            updatedAt: $run->updated_at?->toISOString(),
        );
    }
}
