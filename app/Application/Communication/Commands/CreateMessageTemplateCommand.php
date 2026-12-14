<?php

declare(strict_types=1);

namespace App\Application\Communication\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Communication\ValueObjects\ChannelType;

final class CreateMessageTemplateCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $name,
        public readonly ChannelType $channel,
        public readonly ?string $subject,
        public readonly string $body,
        public readonly bool $isActive,
        public readonly ?string $createdBy,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            name: $dto->name ?? throw new \InvalidArgumentException('name is required'),
            channel: new ChannelType($dto->channel ?? ChannelType::IN_APP),
            subject: $dto->subject,
            body: $dto->body ?? throw new \InvalidArgumentException('body is required'),
            isActive: $dto->isActive ?? true,
            createdBy: $dto->createdBy,
        );
    }
}
