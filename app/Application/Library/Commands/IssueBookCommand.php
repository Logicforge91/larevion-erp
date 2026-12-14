<?php

declare(strict_types=1);

namespace App\Application\Library\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class IssueBookCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $bookId,
        public readonly string $memberId,
        public readonly string $issueDate,
        public readonly string $processedBy,
        public readonly ?string $notes,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            bookId: $dto->bookId ?? throw new \InvalidArgumentException('bookId is required'),
            memberId: $dto->memberId ?? throw new \InvalidArgumentException('memberId is required'),
            issueDate: $dto->issueDate ?? date('Y-m-d'),
            processedBy: $dto->processedBy ?? throw new \InvalidArgumentException('processedBy is required'),
            notes: $dto->notes,
        );
    }
}
