<?php

declare(strict_types=1);

namespace App\Application\Communication\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateMessageCommand implements Command
{
    public function __construct(
        public readonly string $messageId,
        public readonly string $tenantId,
        public readonly ?string $templateId,
        public readonly ?string $subject,
        public readonly ?string $body,
        public readonly ?string $type,
        public readonly ?string $channel,
        public readonly ?string $audience,
        public readonly ?string $senderId,
        public readonly ?int $recipientCount,
        public readonly ?string $scheduledAt,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            messageId: $dto->messageId ?? throw new \InvalidArgumentException('messageId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            templateId: $dto->templateId,
            subject: $dto->subject,
            body: $dto->body,
            type: $dto->type,
            channel: $dto->channel,
            audience: $dto->audience,
            senderId: $dto->senderId,
            recipientCount: $dto->recipientCount,
            scheduledAt: $dto->scheduledAt,
        );
    }
}
