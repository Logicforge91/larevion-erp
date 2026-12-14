<?php

declare(strict_types=1);

namespace App\Application\Payroll\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Payroll\Entities\EmployeeSalaryStructure;

final class EmployeeSalaryStructureDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $employeeId,
        public readonly string $payFrequency,
        public readonly string $basicSalary,
        public readonly array $components,
        public readonly string $effectiveFrom,
        public readonly ?string $effectiveTo,
        public readonly bool $isActive,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            employeeId: $data['employee_id'],
            payFrequency: $data['pay_frequency'],
            basicSalary: $data['basic_salary'],
            components: $data['components'] ?? [],
            effectiveFrom: $data['effective_from'],
            effectiveTo: $data['effective_to'] ?? null,
            isActive: (bool) $data['is_active'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(EmployeeSalaryStructure $structure): self
    {
        return new self(
            id: $structure->id,
            tenantId: $structure->tenant_id,
            employeeId: $structure->employee_id,
            payFrequency: $structure->pay_frequency->value,
            basicSalary: $structure->basic_salary->format(),
            components: $structure->components,
            effectiveFrom: $structure->effective_from,
            effectiveTo: $structure->effective_to,
            isActive: $structure->is_active,
            createdAt: $structure->created_at?->toISOString(),
            updatedAt: $structure->updated_at?->toISOString(),
        );
    }
}
