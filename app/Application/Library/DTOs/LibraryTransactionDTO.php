<?php

declare(strict_types=1);

namespace App\Application\Library\DTOs;

use App\Application\Shared\Kernel\DTO;

final class LibraryTransactionDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $bookId,
        public readonly string $memberId,
        public readonly string $type,
        public readonly string $status,
        public readonly string $issueDate,
        public readonly string|null $dueDate,
        public readonly string|null $returnDate,
        public readonly int $fineAmount,
        public readonly int $finePaid,
        public readonly string|null $notes,
        public readonly string|null $processedBy,
        public readonly string|null $createdAt,
        public readonly string|null $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            bookId: $data['book_id'],
            memberId: $data['member_id'],
            type: $data['type'],
            status: $data['status'],
            issueDate: $data['issue_date'],
            dueDate: $data['due_date'] ?? null,
            returnDate: $data['return_date'] ?? null,
            fineAmount: $data['fine_amount'],
            finePaid: $data['fine_paid'],
            notes: $data['notes'] ?? null,
            processedBy: $data['processed_by'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(\App\Domain\Library\Entities\LibraryTransaction $transaction): self
    {
        return new self(
            id: $transaction->id,
            tenantId: $transaction->tenant_id,
            bookId: $transaction->book_id,
            memberId: $transaction->member_id,
            type: $transaction->type->value,
            status: $transaction->status->value,
            issueDate: $transaction->issue_date,
            dueDate: $transaction->due_date,
            returnDate: $transaction->return_date,
            fineAmount: $transaction->fine_amount,
            finePaid: $transaction->fine_paid,
            notes: $transaction->notes,
            processedBy: $transaction->processed_by,
            createdAt: $transaction->created_at?->toISOString(),
            updatedAt: $transaction->updated_at?->toISOString(),
        );
    }

    public function getOutstandingFine(): int
    {
        return $this->fineAmount - $this->finePaid;
    }

    public function isOverdue(): bool
    {
        return $this->status === 'overdue';
    }
}