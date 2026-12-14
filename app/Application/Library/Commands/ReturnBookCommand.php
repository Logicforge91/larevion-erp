<?php

declare(strict_types=1);

namespace App\Application\Library\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class ReturnBookCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $transactionId,
        public readonly string $returnDate,
        public readonly string $processedBy,
        public readonly ?string $notes,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            transactionId: $dto->transactionId ?? throw new \InvalidArgumentException('transactionId is required'),
            returnDate: $dto->returnDate ?? date('Y-m-d'),
            processedBy: $dto->processedBy ?? throw new \InvalidArgumentException('processedBy is required'),
            notes: $dto->notes,
        );
    }
}
