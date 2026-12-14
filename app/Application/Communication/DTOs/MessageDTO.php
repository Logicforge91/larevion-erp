<?php

declare(strict_types=1);

namespace App\Application\Communication\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Communication\Entities\Message;

final class MessageDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly ?string $templateId,
        public readonly string $subject,
        public readonly string $body,
        public readonly string $type,
        public readonly string $channel,
        public readonly string $audience,
        public readonly string $status,
        public readonly ?string $senderId,
        public readonly int $recipientCount,
        public readonly ?string $scheduledAt,
        public readonly ?string $sentAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            tenantId: (string) ($data['tenant_id'] ?? $data['school_id']),
            templateId: isset($data['template_id']) || isset($data['message_template_id']) ? (string) ($data['template_id'] ?? $data['message_template_id']) : null,
            subject: $data['subject'],
            body: $data['body'],
            type: $data['type'] ?? 'text',
            channel: $data['channel'] ?? 'in_app',
            audience: $data['audience'] ?? 'all',
            status: $data['status'],
            senderId: isset($data['sender_id']) ? (string) $data['sender_id'] : null,
            recipientCount: (int) ($data['recipient_count'] ?? 0),
            scheduledAt: $data['scheduled_at'] ?? null,
            sentAt: $data['sent_at'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(Message $message): self
    {
        return new self(
            id: $message->id->value,
            tenantId: $message->tenant_id,
            templateId: $message->template_id,
            subject: $message->subject,
            body: $message->body,
            type: $message->type->value,
            channel: $message->channel->value,
            audience: $message->audience->value,
            status: $message->status->value,
            senderId: $message->sender_id,
            recipientCount: $message->recipient_count,
            scheduledAt: $message->scheduled_at,
            sentAt: $message->sent_at,
            createdAt: $message->created_at?->toISOString(),
            updatedAt: $message->updated_at?->toISOString(),
        );
    }
}
