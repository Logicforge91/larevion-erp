<?php

declare(strict_types=1);

namespace App\Application\Academics\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Academics\AcademicYear;

final class AcademicYearDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $startDate,
        public readonly string $endDate,
        public readonly bool $isActive,
        public readonly array $settings,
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
            startDate: $data['start_date'],
            endDate: $data['end_date'],
            isActive: $data['is_active'],
            settings: $data['settings'] ?? [],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(AcademicYear $year): self
    {
        return new self(
            id: $year->id->value,
            tenantId: $year->tenant_id,
            name: $year->name,
            code: $year->code,
            startDate: $year->start_date->format('Y-m-d'),
            endDate: $year->end_date->format('Y-m-d'),
            isActive: $year->is_active,
            settings: $year->settings,
            createdAt: $year->created_at?->toISOString(),
            updatedAt: $year->updated_at?->toISOString(),
        );
    }
}
