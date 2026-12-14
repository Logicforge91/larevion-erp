<?php

declare(strict_types=1);

namespace App\Domain\Communication\Entities;

use App\Domain\Communication\ValueObjects\ChannelType;
use App\Domain\Communication\ValueObjects\TemplateId;
use App\Domain\Shared\Kernel\Entity;

final class MessageTemplate extends Entity
{
    public function __construct(
        public readonly TemplateId $id,
        public readonly string $tenant_id,
        public string $name,
        public ChannelType $channel,
        public ?string $subject,
        public string $body,
        public bool $is_active,
        public ?string $created_by,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? TemplateId::generate(),
            tenant_id: $data['tenant_id'],
            name: $data['name'],
            channel: $data['channel'] instanceof ChannelType ? $data['channel'] : new ChannelType($data['channel'] ?? ChannelType::IN_APP),
            subject: $data['subject'] ?? null,
            body: $data['body'],
            is_active: $data['is_active'] ?? true,
            created_by: $data['created_by'] ?? null,
        );
    }

    public function updateDetails(array $data): void
    {
        if (isset($data['name'])) {
            $this->name = $data['name'];
        }
        if (isset($data['channel'])) {
            $this->channel = $data['channel'] instanceof ChannelType ? $data['channel'] : new ChannelType($data['channel']);
        }
        if (array_key_exists('subject', $data)) {
            $this->subject = $data['subject'];
        }
        if (isset($data['body'])) {
            $this->body = $data['body'];
        }
        if (isset($data['is_active'])) {
            $this->is_active = $data['is_active'];
        }
        if (isset($data['created_by'])) {
            $this->created_by = $data['created_by'];
        }
    }

    public function activate(): void
    {
        $this->is_active = true;
    }

    public function deactivate(): void
    {
        $this->is_active = false;
    }
}
