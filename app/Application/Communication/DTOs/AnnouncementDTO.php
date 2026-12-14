<?php

declare(strict_types=1);

namespace App\Application\Communication\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Communication\Entities\Announcement;

final class AnnouncementDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $title,
        public readonly string $body,
        public readonly string $audience,
        public readonly string $status,
        public readonly ?string $publishedAt,
        public readonly ?string $createdBy,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            tenantId: (string) ($data['tenant_id'] ?? $data['school_id']),
            title: $data['title'],
            body: $data['body'],
            audience: $data['audience'] ?? 'all',
            status: $data['status'],
            publishedAt: $data['published_at'] ?? null,
            createdBy: isset($data['created_by']) ? (string) $data['created_by'] : null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Announcement $announcement): self
    {
        return new self(
            id: $announcement->id->value,
            tenantId: $announcement->tenant_id,
            title: $announcement->title,
            body: $announcement->body,
            audience: $announcement->audience->value,
            status: $announcement->status->value,
            publishedAt: $announcement->published_at,
            createdBy: $announcement->created_by,
            createdAt: $announcement->created_at?->toISOString(),
            updatedAt: $announcement->updated_at?->toISOString(),
        );
    }
}
