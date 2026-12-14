<?php

declare(strict_types=1);

namespace App\Application\Academics\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Academics\Subject;

final class SubjectDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $description,
        public readonly int $credits,
        public readonly bool $isCore,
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
            credits: $data['credits'],
            isCore: $data['is_core'],
            isActive: $data['is_active'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Subject $subject): self
    {
        return new self(
            id: $subject->id->value,
            tenantId: $subject->tenant_id,
            name: $subject->name,
            code: $subject->code,
            description: $subject->description,
            credits: $subject->credits,
            isCore: $subject->is_core,
            isActive: $subject->is_active,
            createdAt: $subject->created_at?->toISOString(),
            updatedAt: $subject->updated_at?->toISOString(),
        );
    }
}
