<?php

declare(strict_types=1);

namespace App\Application\Communication\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Communication\Entities\MessageTemplate;

final class MessageTemplateDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $channel,
        public readonly ?string $subject,
        public readonly string $body,
        public readonly bool $isActive,
        public readonly ?string $createdBy,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            tenantId: (string) ($data['tenant_id'] ?? $data['school_id']),
            name: $data['name'],
            channel: $data['channel'] ?? 'in_app',
            subject: $data['subject'] ?? null,
            body: $data['body'],
            isActive: (bool) ($data['is_active'] ?? true),
            createdBy: isset($data['created_by']) ? (string) $data['created_by'] : null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(MessageTemplate $template): self
    {
        return new self(
            id: $template->id->value,
            tenantId: $template->tenant_id,
            name: $template->name,
            channel: $template->channel->value,
            subject: $template->subject,
            body: $template->body,
            isActive: $template->is_active,
            createdBy: $template->created_by,
            createdAt: $template->created_at?->toISOString(),
            updatedAt: $template->updated_at?->toISOString(),
        );
    }
}
