<?php

declare(strict_types=1);

namespace App\Domain\Finance\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class FeeInvoiceCreated extends DomainEvent
{
    public function __construct(
        public readonly string $invoiceId,
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly string $invoiceNumber,
        public readonly int $amount,
        public readonly string $issueDate,
        public readonly string $dueDate,
    ) {}

    public function toArray(): array
    {
        return [
            'invoice_id' => $this->invoiceId,
            'tenant_id' => $this->tenantId,
            'student_id' => $this->studentId,
            'invoice_number' => $this->invoiceNumber,
            'amount' => $this->amount,
            'issue_date' => $this->issueDate,
            'due_date' => $this->dueDate,
        ];
    }
}
