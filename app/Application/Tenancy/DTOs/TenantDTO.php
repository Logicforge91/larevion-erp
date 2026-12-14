<?php

declare(strict_types=1);

namespace App\Application\Tenancy\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Tenancy\Tenant;

final class TenantDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly string $domain,
        public readonly string $status,
        public readonly array $settings,
        public readonly ?string $trialEndsAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            domain: $data['domain'],
            status: $data['status'],
            settings: $data['settings'] ?? [],
            trialEndsAt: $data['trial_ends_at'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Tenant $tenant): self
    {
        return new self(
            id: $tenant->id->value,
            name: $tenant->name,
            domain: $tenant->domain->value,
            status: $tenant->status,
            settings: $tenant->settings,
            trialEndsAt: $tenant->trial_ends_at?->toISOString(),
            createdAt: $tenant->created_at?->toISOString(),
            updatedAt: $tenant->updated_at?->toISOString(),
        );
    }
}
