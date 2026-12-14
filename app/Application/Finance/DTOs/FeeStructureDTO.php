<?php

declare(strict_types=1);

namespace App\Application\Finance\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Finance\FeeStructure;

final class FeeStructureDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $code,
        public readonly string $description,
        public readonly string $applicableFor,
        public readonly int $amount,
        public readonly string $frequency,
        public readonly bool $isActive,
        public readonly array $rules,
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
            applicableFor: $data['applicable_for'],
            amount: $data['amount'],
            frequency: $data['frequency'],
            isActive: $data['is_active'],
            rules: $data['rules'] ?? [],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(FeeStructure $structure): self
    {
        return new self(
            id: $structure->id->value,
            tenantId: $structure->tenant_id,
            name: $structure->name,
            code: $structure->code,
            description: $structure->description,
            applicableFor: $structure->applicable_for,
            amount: $structure->amount,
            frequency: $structure->frequency,
            isActive: $structure->is_active,
            rules: $structure->rules,
            createdAt: $structure->created_at?->toISOString(),
            updatedAt: $structure->updated_at?->toISOString(),
        );
    }
}
