<?php

declare(strict_types=1);

namespace App\Application\Communication\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;
use App\Domain\Communication\ValueObjects\AudienceType;

final class CreateAnnouncementCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $title,
        public readonly string $body,
        public readonly AudienceType $audience,
        public readonly ?string $createdBy,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            title: $dto->title ?? throw new \InvalidArgumentException('title is required'),
            body: $dto->body ?? throw new \InvalidArgumentException('body is required'),
            audience: new AudienceType($dto->audience ?? AudienceType::ALL),
            createdBy: $dto->createdBy,
        );
    }
}
