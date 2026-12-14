<?php

declare(strict_types=1);

namespace App\Application\Finance\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Finance\FeeInvoice;

final class FeeInvoiceDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $studentId,
        public readonly string $invoiceNumber,
        public readonly int $totalAmount,
        public readonly int $paidAmount,
        public readonly int $balanceAmount,
        public readonly string $status,
        public readonly string $issueDate,
        public readonly string $dueDate,
        public readonly ?string $paidAt,
        public readonly array $items,
        public readonly ?string $notes,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            studentId: $data['student_id'],
            invoiceNumber: $data['invoice_number'],
            totalAmount: $data['total_amount'],
            paidAmount: $data['paid_amount'],
            balanceAmount: $data['balance_amount'],
            status: $data['status'],
            issueDate: $data['issue_date'],
            dueDate: $data['due_date'],
            paidAt: $data['paid_at'] ?? null,
            items: $data['items'] ?? [],
            notes: $data['notes'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(FeeInvoice $invoice): self
    {
        return new self(
            id: $invoice->id->value,
            tenantId: $invoice->tenant_id,
            studentId: $invoice->student_id,
            invoiceNumber: $invoice->invoice_number,
            totalAmount: $invoice->total_amount,
            paidAmount: $invoice->paid_amount,
            balanceAmount: $invoice->balance_amount,
            status: $invoice->status->value,
            issueDate: $invoice->issue_date->format('Y-m-d'),
            dueDate: $invoice->due_date->format('Y-m-d'),
            paidAt: $invoice->paid_at?->toISOString(),
            items: $invoice->items,
            notes: $invoice->notes,
            createdAt: $invoice->created_at?->toISOString(),
            updatedAt: $invoice->updated_at?->toISOString(),
        );
    }
}
