<?php

declare(strict_types=1);

namespace App\Application\HR\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\HR\Designation;

final class DesignationDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $description,
        public readonly int $grade,
        public readonly int $minSalary,
        public readonly int $maxSalary,
        public readonly bool $isActive,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            name: $data['name'],
            code: $data['code'],
            description: $data['description'],
            grade: $data['grade'],
            minSalary: $data['min_salary'],
            maxSalary: $data['max_salary'],
            isActive: (bool) $data['is_active'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Designation $designation): self
    {
        return new self(
            id: $designation->id->value,
            tenantId: $designation->tenant_id,
            name: $designation->name,
            code: $designation->code,
            description: $designation->description,
            grade: $designation->grade,
            minSalary: $designation->min_salary,
            maxSalary: $designation->max_salary,
            isActive: $designation->is_active,
            createdAt: $designation->created_at?->toISOString(),
            updatedAt: $designation->updated_at?->toISOString(),
        );
    }
}
