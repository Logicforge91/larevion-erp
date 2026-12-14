<?php

declare(strict_types=1);

namespace App\Application\Communication\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class SendMessageCommand implements Command
{
    public function __construct(
        public readonly string $messageId,
        public readonly string $tenantId,
        public readonly ?int $recipientCount,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            messageId: $dto->messageId ?? throw new \InvalidArgumentException('messageId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            recipientCount: $dto->recipientCount,
        );
    }
}
