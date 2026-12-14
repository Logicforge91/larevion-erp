<?php

declare(strict_types=1);

namespace App\Application\Communication\Queries;

use App\Application\Shared\Kernel\DTO;
use App\Application\Shared\Kernel\Query;

final class GetMessageTemplateQuery implements Query
{
    public function __construct(
        public readonly string $templateId,
        public readonly string $tenantId,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            templateId: $dto->templateId ?? throw new \InvalidArgumentException('templateId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
        );
    }
}
