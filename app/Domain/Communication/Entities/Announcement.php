<?php

declare(strict_types=1);

namespace App\Domain\Communication\Entities;

use App\Domain\Communication\ValueObjects\AnnouncementId;
use App\Domain\Communication\ValueObjects\AnnouncementStatus;
use App\Domain\Communication\ValueObjects\AudienceType;
use App\Domain\Shared\Kernel\Entity;

final class Announcement extends Entity
{
    public function __construct(
        public readonly AnnouncementId $id,
        public readonly string $tenant_id,
        public string $title,
        public string $body,
        public AudienceType $audience,
        public AnnouncementStatus $status,
        public ?string $published_at,
        public ?string $created_by,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? AnnouncementId::generate(),
            tenant_id: $data['tenant_id'],
            title: $data['title'],
            body: $data['body'],
            audience: $data['audience'] instanceof AudienceType ? $data['audience'] : new AudienceType($data['audience'] ?? AudienceType::ALL),
            status: $data['status'] instanceof AnnouncementStatus ? $data['status'] : new AnnouncementStatus($data['status'] ?? AnnouncementStatus::DRAFT),
            published_at: $data['published_at'] ?? null,
            created_by: $data['created_by'] ?? null,
        );
    }

    public function updateDetails(array $data): void
    {
        if (isset($data['title'])) {
            $this->title = $data['title'];
        }
        if (isset($data['body'])) {
            $this->body = $data['body'];
        }
        if (isset($data['audience'])) {
            $this->audience = $data['audience'] instanceof AudienceType ? $data['audience'] : new AudienceType($data['audience']);
        }
        if (isset($data['created_by'])) {
            $this->created_by = $data['created_by'];
        }
    }

    public function publish(?string $publishedAt = null): void
    {
        if ($this->status->value === AnnouncementStatus::PUBLISHED) {
            throw new \DomainException('Announcement is already published');
        }
        $this->status = new AnnouncementStatus(AnnouncementStatus::PUBLISHED);
        $this->published_at = $publishedAt ?? now()->toISOString();
    }

    public function archive(): void
    {
        $this->status = new AnnouncementStatus(AnnouncementStatus::ARCHIVED);
    }

    public function isPublished(): bool
    {
        return $this->status->value === AnnouncementStatus::PUBLISHED;
    }
}
