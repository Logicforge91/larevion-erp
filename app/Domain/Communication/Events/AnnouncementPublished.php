<?php

declare(strict_types=1);

namespace App\Domain\Communication\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class AnnouncementPublished extends DomainEvent
{
    public function __construct(
        public readonly string $announcementId,
        public readonly string $tenantId,
        public readonly ?string $publishedAt,
    ) {}

    public function toArray(): array
    {
        return [
            'announcement_id' => $this->announcementId,
            'tenant_id' => $this->tenantId,
            'published_at' => $this->publishedAt,
        ];
    }
}
