<?php

declare(strict_types=1);

namespace App\Domain\Library\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class BookIssued extends DomainEvent
{
    public function __construct(
        public readonly string $transactionId,
        public readonly string $tenantId,
        public readonly string $bookId,
        public readonly string $memberId,
        public readonly string $issueDate,
        public readonly string $dueDate,
    ) {}

    public function toArray(): array
    {
        return [
            'transaction_id' => $this->transactionId,
            'tenant_id' => $this->tenantId,
            'book_id' => $this->bookId,
            'member_id' => $this->memberId,
            'issue_date' => $this->issueDate,
            'due_date' => $this->dueDate,
        ];
    }
}