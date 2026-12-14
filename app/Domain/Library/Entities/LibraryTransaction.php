<?php

declare(strict_types=1);

namespace App\Domain\Library\Entities;

use App\Domain\Library\ValueObjects\LibraryMemberId;
use App\Domain\Library\ValueObjects\TransactionStatus;
use App\Domain\Library\ValueObjects\TransactionType;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

final class LibraryTransaction extends Entity
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenant_id,
        public readonly string $book_id,
        public readonly string $member_id,
        public readonly TransactionType $type,
        public readonly TransactionStatus $status,
        public readonly string $issue_date,
        public readonly string|null $due_date,
        public readonly string|null $return_date,
        public readonly int $fine_amount,
        public readonly int $fine_paid,
        public readonly string|null $notes,
        public readonly string|null $processed_by,
    ) {}

    public static function create(array $data): self
    {
        $type = $data['type'] instanceof TransactionType ? $data['type'] : new TransactionType($data['type']);
        $dueDate = null;

        if ($type->equals(new TransactionType(TransactionType::ISSUE))) {
            $member = $data['member'] ?? null;
            if ($member instanceof \App\Domain\Library\Entities\LibraryMember) {
                $dueDate = Carbon::parse($data['issue_date'])->addDays($member->member_type->getLoanPeriodDays())->toDateString();
            }
        }

        return new self(
            id: $data['id'] ?? \Illuminate\Support\Str::uuid()->toString(),
            tenant_id: $data['tenant_id'],
            book_id: $data['book_id'],
            member_id: $data['member_id'],
            type: $type,
            status: new TransactionStatus(TransactionStatus::PENDING),
            issue_date: $data['issue_date'],
            due_date: $dueDate,
            return_date: null,
            fine_amount: $data['fine_amount'] ?? 0,
            fine_paid: 0,
            notes: $data['notes'] ?? null,
            processed_by: $data['processed_by'] ?? null,
        );
    }

    public function complete(string $processedBy): void
    {
        if ($this->type->equals(new TransactionType(TransactionType::RETURN))) {
            if ($this->due_date && Carbon::parse($this->return_date ?? Carbon::today()->toDateString())->gt(Carbon::parse($this->due_date))) {
                $this->status = new TransactionStatus(TransactionStatus::OVERDUE);
            } else {
                $this->status = new TransactionStatus(TransactionStatus::COMPLETED);
            }
        } else {
            $this->status = new TransactionStatus(TransactionStatus::COMPLETED);
        }
        $this->processed_by = $processedBy;
    }

    public function markOverdue(): void
    {
        $this->status = new TransactionStatus(TransactionStatus::OVERDUE);
    }

    public function cancel(): void
    {
        $this->status = new TransactionStatus(TransactionStatus::CANCELLED);
    }

    public function addFine(int $amount): void
    {
        $this->fine_amount += $amount;
    }

    public function payFine(int $amount): void
    {
        $this->fine_paid += min($amount, $this->getOutstandingFine());
    }

    public function getOutstandingFine(): int
    {
        return $this->fine_amount - $this->fine_paid;
    }

    public function isOverdue(): bool
    {
        if (!$this->due_date || $this->type->equals(new TransactionType(TransactionType::RETURN))) {
            return false;
        }
        return Carbon::today()->gt(Carbon::parse($this->due_date)) && $this->status->equals(new TransactionStatus(TransactionStatus::PENDING));
    }

    public function getDaysOverdue(): int
    {
        if (!$this->due_date) {
            return 0;
        }
        return max(0, Carbon::today()->diffInDays(Carbon::parse($this->due_date), false));
    }
}