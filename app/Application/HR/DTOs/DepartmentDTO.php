<?php

declare(strict_types=1);

namespace App\Application\HR\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\HR\Department;

final class DepartmentDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $description,
        public readonly ?string $parentId,
        public readonly ?string $headId,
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
            parentId: $data['parent_id'] ?? null,
            headId: $data['head_id'] ?? null,
            isActive: (bool) $data['is_active'],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Department $department): self
    {
        return new self(
            id: $department->id->value,
            tenantId: $department->tenant_id,
            name: $department->name,
            code: $department->code,
            description: $department->description,
            parentId: $department->parent_id,
            headId: $department->head_id,
            isActive: $department->is_active,
            createdAt: $department->created_at?->toISOString(),
            updatedAt: $department->updated_at?->toISOString(),
        );
    }
}
