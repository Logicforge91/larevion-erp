<?php

declare(strict_types=1);

namespace App\Domain\Library\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class FineCollected extends DomainEvent
{
    public function __construct(
        public readonly string $transactionId,
        public readonly string $tenantId,
        public readonly string $memberId,
        public readonly int $amount,
        public readonly int $totalOutstanding,
    ) {}

    public function toArray(): array
    {
        return [
            'transaction_id' => $this->transactionId,
            'tenant_id' => $this->tenantId,
            'member_id' => $this->memberId,
            'amount' => $this->amount,
            'total_outstanding' => $this->totalOutstanding,
        ];
    }
}