<?php

declare(strict_types=1);

namespace App\Application\Library\Commands;

use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\DTO;

final class PayFineCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $transactionId,
        public readonly string $memberId,
        public readonly int $amount,
        public readonly string $paymentMethod,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            transactionId: $dto->transactionId ?? throw new \InvalidArgumentException('transactionId is required'),
            memberId: $dto->memberId ?? throw new \InvalidArgumentException('memberId is required'),
            amount: $dto->amount ?? throw new \InvalidArgumentException('amount is required'),
            paymentMethod: $dto->paymentMethod ?? 'cash',
        );
    }
}
