<?php

declare(strict_types=1);

namespace App\Domain\Support\Entities;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Support\ValueObjects\ReplyId;

final class SupportTicketReply extends Entity
{
    public function __construct(
        public readonly ReplyId $id,
        public readonly string $ticket_id,
        public string $author_id,
        public string $body,
        public bool $is_internal,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? ReplyId::generate(),
            ticket_id: $data['ticket_id'],
            author_id: $data['author_id'],
            body: $data['body'],
            is_internal: $data['is_internal'] ?? false,
        );
    }

    public function updateDetails(array $data): void
    {
        if (isset($data['author_id'])) {
            $this->author_id = $data['author_id'];
        }
        if (isset($data['body'])) {
            $this->body = $data['body'];
        }
        if (isset($data['is_internal'])) {
            $this->is_internal = $data['is_internal'];
        }
    }
}
