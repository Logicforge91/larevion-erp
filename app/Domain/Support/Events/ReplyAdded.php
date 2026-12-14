<?php

declare(strict_types=1);

namespace App\Domain\Support\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class ReplyAdded extends DomainEvent
{
    public function __construct(
        public readonly string $replyId,
        public readonly string $ticketId,
        public readonly string $authorId,
        public readonly bool $isInternal,
    ) {}

    public function toArray(): array
    {
        return [
            'reply_id' => $this->replyId,
            'ticket_id' => $this->ticketId,
            'author_id' => $this->authorId,
            'is_internal' => $this->isInternal,
        ];
    }
}
