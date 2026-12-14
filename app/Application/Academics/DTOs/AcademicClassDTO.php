<?php

declare(strict_types=1);

namespace App\Application\Academics\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Academics\AcademicClass;

final class AcademicClassDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $academicYearId,
        public readonly string $academicTermId,
        public readonly string $name,
        public readonly string $code,
        public readonly int $gradeLevel,
        public readonly ?string $sectionId,
        public readonly int $capacity,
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
            academicTermId: $data['academic_term_id'],
            name: $data['name'],
            code: $data['code'],
            gradeLevel: $data['grade_level'],
            sectionId: $data['section_id'] ?? null,
            capacity: $data['capacity'],
            isActive: $data['is_active'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(AcademicClass $class): self
    {
        return new self(
            id: $class->id->value,
            tenantId: $class->tenant_id,
            academicYearId: $class->academic_year_id,
            academicTermId: $class->academic_term_id,
            name: $class->name,
            code: $class->code,
            gradeLevel: $class->grade_level,
            sectionId: $class->section_id,
            capacity: $class->capacity,
            isActive: $class->is_active,
            createdAt: $class->created_at?->toISOString(),
            updatedAt: $class->updated_at?->toISOString(),
        );
    }
}
