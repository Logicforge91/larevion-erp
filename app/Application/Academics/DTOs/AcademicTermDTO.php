<?php

declare(strict_types=1);

namespace App\Application\Academics\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Academics\AcademicTerm;

final class AcademicTermDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $academicYearId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $startDate,
        public readonly string $endDate,
        public readonly int $sequence,
        public readonly bool $isActive,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            academicYearId: $data['academic_year_id'],
            name: $data['name'],
            code: $data['code'],
            startDate: $data['start_date'],
            endDate: $data['end_date'],
            sequence: $data['sequence'],
            isActive: $data['is_active'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(AcademicTerm $term): self
    {
        return new self(
            id: $term->id->value,
            tenantId: $term->tenant_id,
            academicYearId: $term->academic_year_id,
            name: $term->name,
            code: $term->code,
            startDate: $term->start_date->format('Y-m-d'),
            endDate: $term->end_date->format('Y-m-d'),
            sequence: $term->sequence,
            isActive: $term->is_active,
            createdAt: $term->created_at?->toISOString(),
            updatedAt: $term->updated_at?->toISOString(),
        );
    }
}
