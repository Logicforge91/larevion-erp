<?php

declare(strict_types=1);

namespace App\Domain\Library\Entities;

use App\Domain\Library\ValueObjects\LibraryMemberId;
use App\Domain\Library\ValueObjects\MemberStatus;
use App\Domain\Library\ValueObjects\MemberType;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

final class LibraryMember extends Entity
{
    public function __construct(
        public LibraryMemberId $id,
        public string $tenant_id,
        public string $member_number,
        public string $user_id,
        public string $first_name,
        public string $last_name,
        public string $email,
        public string $phone,
        public MemberType $member_type,
        public string $class_or_department,
        public MemberStatus $status,
        public string $membership_start_date,
        public ?string $membership_expiry_date,
        public int $books_issued,
        public int $max_books_allowed,
        public int $total_fine,
        public int $fine_paid,
        public array $borrowing_history,
    ) {}

    public static function create(array $data): self
    {
        $memberType = $data['member_type'] instanceof MemberType ? $data['member_type'] : new MemberType($data['member_type'] ?? MemberType::STUDENT);

        return new self(
            id: $data['id'] ?? LibraryMemberId::generate(),
            tenant_id: $data['tenant_id'],
            member_number: $data['member_number'],
            user_id: $data['user_id'],
            first_name: $data['first_name'],
            last_name: $data['last_name'],
            email: $data['email'],
            phone: $data['phone'] ?? '',
            member_type: $memberType,
            class_or_department: $data['class_or_department'] ?? '',
            status: new MemberStatus(MemberStatus::ACTIVE),
            membership_start_date: $data['membership_start_date'] ?? Carbon::today()->toDateString(),
            membership_expiry_date: $data['membership_expiry_date'] ?? null,
            books_issued: 0,
            max_books_allowed: $memberType->getMaxBooksAllowed(),
            total_fine: 0,
            fine_paid: 0,
            borrowing_history: [],
        );
    }

    public function updateDetails(array $data): void
    {
        if (isset($data['first_name'])) {
            $this->first_name = $data['first_name'];
        }
        if (isset($data['last_name'])) {
            $this->last_name = $data['last_name'];
        }
        if (isset($data['email'])) {
            $this->email = $data['email'];
        }
        if (isset($data['phone'])) {
            $this->phone = $data['phone'];
        }
        if (isset($data['member_type'])) {
            $this->member_type = $data['member_type'] instanceof MemberType ? $data['member_type'] : new MemberType($data['member_type']);
            $this->max_books_allowed = $this->member_type->getMaxBooksAllowed();
        }
        if (isset($data['class_or_department'])) {
            $this->class_or_department = $data['class_or_department'];
        }
        if (isset($data['status'])) {
            $this->status = $data['status'] instanceof MemberStatus ? $data['status'] : new MemberStatus($data['status']);
        }
        if (isset($data['membership_expiry_date'])) {
            $this->membership_expiry_date = $data['membership_expiry_date'];
        }
    }

    public function issueBook(string $bookId, string $transactionId): void
    {
        if (! $this->status->isActive()) {
            throw new \DomainException('Member is not active');
        }
        if ($this->books_issued >= $this->max_books_allowed) {
            throw new \DomainException('Maximum books limit reached');
        }
        if ($this->getOutstandingFine() > 0) {
            throw new \DomainException('Outstanding fine must be paid before issuing books');
        }

        $this->books_issued++;
        $this->borrowing_history[] = [
            'book_id' => $bookId,
            'transaction_id' => $transactionId,
            'action' => 'issue',
            'date' => Carbon::today()->toDateString(),
        ];
    }

    public function returnBook(string $bookId, string $transactionId): void
    {
        if ($this->books_issued <= 0) {
            throw new \DomainException('No books issued to this member');
        }

        $this->books_issued--;
        $this->borrowing_history[] = [
            'book_id' => $bookId,
            'transaction_id' => $transactionId,
            'action' => 'return',
            'date' => Carbon::today()->toDateString(),
        ];
    }

    public function addFine(int $amount): void
    {
        $this->total_fine += $amount;
    }

    public function payFine(int $amount): void
    {
        $paid = min($amount, $this->getOutstandingFine());
        $this->fine_paid += $paid;
    }

    public function getOutstandingFine(): int
    {
        return $this->total_fine - $this->fine_paid;
    }

    public function canBorrow(): bool
    {
        return $this->status->isActive()
            && $this->books_issued < $this->max_books_allowed
            && $this->getOutstandingFine() === 0;
    }

    public function getFullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
