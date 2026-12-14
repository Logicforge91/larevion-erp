<?php

declare(strict_types=1);

namespace App\Domain\Finance\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class FeeInvoicePaid extends DomainEvent
{
    public function __construct(
        public readonly string $invoiceId,
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly int $amountPaid,
    ) {}

    public function toArray(): array
    {
        return [
            'invoice_id' => $this->invoiceId,
            'tenant_id' => $this->tenantId,
            'student_id' => $this->studentId,
            'amount_paid' => $this->amountPaid,
        ];
    }
}
