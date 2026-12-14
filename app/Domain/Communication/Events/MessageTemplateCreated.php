<?php

declare(strict_types=1);

namespace App\Domain\Communication\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class MessageTemplateCreated extends DomainEvent
{
    public function __construct(
        public readonly string $templateId,
        public readonly string $tenantId,
        public readonly string $name,
        public readonly string $channel,
    ) {}

    public function toArray(): array
    {
        return [
            'template_id' => $this->templateId,
            'tenant_id' => $this->tenantId,
            'name' => $this->name,
            'channel' => $this->channel,
        ];
    }
}
