<?php

declare(strict_types=1);

namespace App\Domain\Communication\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class MessageCreated extends DomainEvent
{
    public function __construct(
        public readonly string $messageId,
        public readonly string $tenantId,
        public readonly string $subject,
        public readonly string $channel,
        public readonly string $audience,
    ) {}

    public function toArray(): array
    {
        return [
            'message_id' => $this->messageId,
            'tenant_id' => $this->tenantId,
            'subject' => $this->subject,
            'channel' => $this->channel,
            'audience' => $this->audience,
        ];
    }
}
