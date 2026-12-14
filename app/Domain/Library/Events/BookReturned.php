<?php

declare(strict_types=1);

namespace App\Domain\Library\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class BookReturned extends DomainEvent
{
    public function __construct(
        public readonly string $transactionId,
        public readonly string $tenantId,
        public readonly string $bookId,
        public readonly string $memberId,
        public readonly string $returnDate,
        public readonly int $fineAmount,
        public readonly bool $isOverdue,
    ) {}

    public function toArray(): array
    {
        return [
            'transaction_id' => $this->transactionId,
            'tenant_id' => $this->tenantId,
            'book_id' => $this->bookId,
            'member_id' => $this->memberId,
            'return_date' => $this->returnDate,
            'fine_amount' => $this->fineAmount,
            'is_overdue' => $this->isOverdue,
        ];
    }
}