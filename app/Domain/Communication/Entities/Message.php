<?php

declare(strict_types=1);

namespace App\Domain\Communication\Entities;

use App\Domain\Communication\ValueObjects\AudienceType;
use App\Domain\Communication\ValueObjects\ChannelType;
use App\Domain\Communication\ValueObjects\MessageId;
use App\Domain\Communication\ValueObjects\MessageStatus;
use App\Domain\Communication\ValueObjects\MessageType;
use App\Domain\Shared\Kernel\Entity;

final class Message extends Entity
{
    public function __construct(
        public readonly MessageId $id,
        public readonly string $tenant_id,
        public ?string $template_id,
        public string $subject,
        public string $body,
        public MessageType $type,
        public ChannelType $channel,
        public AudienceType $audience,
        public MessageStatus $status,
        public ?string $sender_id,
        public int $recipient_count,
        public ?string $scheduled_at,
        public ?string $sent_at,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? MessageId::generate(),
            tenant_id: $data['tenant_id'],
            template_id: $data['template_id'] ?? null,
            subject: $data['subject'],
            body: $data['body'],
            type: $data['type'] instanceof MessageType ? $data['type'] : new MessageType($data['type'] ?? MessageType::TEXT),
            channel: $data['channel'] instanceof ChannelType ? $data['channel'] : new ChannelType($data['channel'] ?? ChannelType::IN_APP),
            audience: $data['audience'] instanceof AudienceType ? $data['audience'] : new AudienceType($data['audience'] ?? AudienceType::ALL),
            status: $data['status'] instanceof MessageStatus ? $data['status'] : new MessageStatus($data['status'] ?? MessageStatus::DRAFT),
            sender_id: $data['sender_id'] ?? null,
            recipient_count: $data['recipient_count'] ?? 0,
            scheduled_at: $data['scheduled_at'] ?? null,
            sent_at: $data['sent_at'] ?? null,
        );
    }

    public function updateDetails(array $data): void
    {
        if ($this->status->value === MessageStatus::SENT || $this->status->value === MessageStatus::CANCELLED) {
            throw new \DomainException('Sent or cancelled messages cannot be updated');
        }
        if (isset($data['template_id'])) {
            $this->template_id = $data['template_id'];
        }
        if (isset($data['subject'])) {
            $this->subject = $data['subject'];
        }
        if (isset($data['body'])) {
            $this->body = $data['body'];
        }
        if (isset($data['type'])) {
            $this->type = $data['type'] instanceof MessageType ? $data['type'] : new MessageType($data['type']);
        }
        if (isset($data['channel'])) {
            $this->channel = $data['channel'] instanceof ChannelType ? $data['channel'] : new ChannelType($data['channel']);
        }
        if (isset($data['audience'])) {
            $this->audience = $data['audience'] instanceof AudienceType ? $data['audience'] : new AudienceType($data['audience']);
        }
        if (isset($data['sender_id'])) {
            $this->sender_id = $data['sender_id'];
        }
        if (isset($data['recipient_count'])) {
            $this->recipient_count = $data['recipient_count'];
        }
        if (array_key_exists('scheduled_at', $data)) {
            $this->scheduled_at = $data['scheduled_at'];
        }
    }

    public function schedule(string $scheduledAt): void
    {
        if (! $this->status->canBeSent()) {
            throw new \DomainException('Message cannot be scheduled in its current status');
        }
        $this->status = new MessageStatus(MessageStatus::SCHEDULED);
        $this->scheduled_at = $scheduledAt;
    }

    public function send(?string $sentAt = null): void
    {
        if (! $this->status->canBeSent()) {
            throw new \DomainException('Message cannot be sent in its current status');
        }
        $this->status = new MessageStatus(MessageStatus::SENT);
        $this->sent_at = $sentAt ?? now()->toISOString();
    }

    public function cancel(): void
    {
        if ($this->status->isSent()) {
            throw new \DomainException('Sent messages cannot be cancelled');
        }
        $this->status = new MessageStatus(MessageStatus::CANCELLED);
    }

    public function markDelivered(): void
    {
        if ($this->status->value !== MessageStatus::SENT) {
            throw new \DomainException('Only sent messages can be marked delivered');
        }
        $this->status = new MessageStatus(MessageStatus::DELIVERED);
    }

    public function markRead(): void
    {
        $this->status = new MessageStatus(MessageStatus::READ);
    }

    public function markFailed(): void
    {
        $this->status = new MessageStatus(MessageStatus::FAILED);
    }

    public function isSent(): bool
    {
        return $this->status->isSent();
    }
}
