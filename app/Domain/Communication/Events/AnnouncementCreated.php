<?php

declare(strict_types=1);

namespace App\Domain\Communication\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class AnnouncementCreated extends DomainEvent
{
    public function __construct(
        public readonly string $announcementId,
        public readonly string $tenantId,
        public readonly string $title,
        public readonly string $audience,
    ) {}

    public function toArray(): array
    {
        return [
            'announcement_id' => $this->announcementId,
            'tenant_id' => $this->tenantId,
            'title' => $this->title,
            'audience' => $this->audience,
        ];
    }
}
