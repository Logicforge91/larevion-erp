<?php

declare(strict_types=1);

namespace App\Application\Communication\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class UpdateAnnouncementCommand implements Command
{
    public function __construct(
        public readonly string $announcementId,
        public readonly string $tenantId,
        public readonly ?string $title,
        public readonly ?string $body,
        public readonly ?string $audience,
        public readonly ?string $createdBy,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            announcementId: $dto->announcementId ?? throw new \InvalidArgumentException('announcementId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            title: $dto->title,
            body: $dto->body,
            audience: $dto->audience,
            createdBy: $dto->createdBy,
        );
    }
}
