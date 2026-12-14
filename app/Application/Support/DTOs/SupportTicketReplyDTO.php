<?php

declare(strict_types=1);

namespace App\Application\Support\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Support\Entities\SupportTicketReply;

final class SupportTicketReplyDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $ticketId,
        public readonly string $authorId,
        public readonly string $body,
        public readonly bool $isInternal,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            ticketId: (string) ($data['ticket_id'] ?? $data['support_ticket_id']),
            authorId: (string) $data['author_id'],
            body: $data['body'],
            isInternal: (bool) ($data['is_internal'] ?? false),
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(SupportTicketReply $reply): self
    {
        return new self(
            id: $reply->id->value,
            ticketId: $reply->ticket_id,
            authorId: $reply->author_id,
            body: $reply->body,
            isInternal: $reply->is_internal,
            createdAt: $reply->created_at?->toISOString(),
            updatedAt: $reply->updated_at?->toISOString(),
        );
    }
}
