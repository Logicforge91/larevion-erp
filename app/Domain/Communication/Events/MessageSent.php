<?php

declare(strict_types=1);

namespace App\Domain\Communication\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class MessageSent extends DomainEvent
{
    public function __construct(
        public readonly string $messageId,
        public readonly string $tenantId,
        public readonly string $channel,
        public readonly ?string $sentAt,
    ) {}

    public function toArray(): array
    {
        return [
            'message_id' => $this->messageId,
            'tenant_id' => $this->tenantId,
            'channel' => $this->channel,
            'sent_at' => $this->sentAt,
        ];
    }
}
