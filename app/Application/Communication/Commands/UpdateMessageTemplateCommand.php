<?php

declare(strict_types=1);

namespace App\Application\Communication\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateMessageTemplateCommand implements Command
{
    public function __construct(
        public readonly string $templateId,
        public readonly string $tenantId,
        public readonly ?string $name,
        public readonly ?string $channel,
        public readonly ?string $subject,
        public readonly ?string $body,
        public readonly ?bool $isActive,
        public readonly ?string $createdBy,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            templateId: $dto->templateId ?? throw new \InvalidArgumentException('templateId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            name: $dto->name,
            channel: $dto->channel,
            subject: $dto->subject,
            body: $dto->body,
            isActive: $dto->isActive,
            createdBy: $dto->createdBy,
        );
    }
}
