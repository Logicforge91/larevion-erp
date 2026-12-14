<?php

declare(strict_types=1);

namespace App\Application\Communication\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Communication\ValueObjects\AudienceType;
use App\Domain\Communication\ValueObjects\ChannelType;
use App\Domain\Communication\ValueObjects\MessageType;

final class CreateMessageCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly ?string $templateId,
        public readonly string $subject,
        public readonly string $body,
        public readonly MessageType $type,
        public readonly ChannelType $channel,
        public readonly AudienceType $audience,
        public readonly ?string $senderId,
        public readonly int $recipientCount,
        public readonly ?string $scheduledAt,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            templateId: $dto->templateId,
            subject: $dto->subject ?? throw new \InvalidArgumentException('subject is required'),
            body: $dto->body ?? throw new \InvalidArgumentException('body is required'),
            type: new MessageType($dto->type ?? MessageType::TEXT),
            channel: new ChannelType($dto->channel ?? ChannelType::IN_APP),
            audience: new AudienceType($dto->audience ?? AudienceType::ALL),
            senderId: $dto->senderId,
            recipientCount: $dto->recipientCount ?? 0,
            scheduledAt: $dto->scheduledAt,
        );
    }
}
