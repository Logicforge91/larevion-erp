<?php

declare(strict_types=1);

namespace App\Application\Library\DTOs;

use App\Application\Shared\Kernel\DTO;

final class LibraryMemberDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $memberNumber,
        public readonly string $userId,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly string $phone,
        public readonly string $memberType,
        public readonly string $classOrDepartment,
        public readonly string $status,
        public readonly string $membershipStartDate,
        public readonly string|null $membershipExpiryDate,
        public readonly int $booksIssued,
        public readonly int $maxBooksAllowed,
        public readonly int $totalFine,
        public readonly int $finePaid,
        public readonly array $borrowingHistory,
        public readonly string|null $createdAt,
        public readonly string|null $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            memberNumber: $data['member_number'],
            userId: $data['user_id'],
            firstName: $data['first_name'],
            lastName: $data['last_name'],
            email: $data['email'],
            phone: $data['phone'],
            memberType: $data['member_type'],
            classOrDepartment: $data['class_or_department'],
            status: $data['status'],
            membershipStartDate: $data['membership_start_date'],
            membershipExpiryDate: $data['membership_expiry_date'] ?? null,
            booksIssued: $data['books_issued'],
            maxBooksAllowed: $data['max_books_allowed'],
            totalFine: $data['total_fine'],
            finePaid: $data['fine_paid'],
            borrowingHistory: $data['borrowing_history'] ?? [],
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(\App\Domain\Library\Entities\LibraryMember $member): self
    {
        return new self(
            id: $member->id->value,
            tenantId: $member->tenant_id,
            memberNumber: $member->member_number,
            userId: $member->user_id,
            firstName: $member->first_name,
            lastName: $member->last_name,
            email: $member->email,
            phone: $member->phone,
            memberType: $member->member_type->value,
            classOrDepartment: $member->class_or_department,
            status: $member->status->value,
            membershipStartDate: $member->membership_start_date,
            membershipExpiryDate: $member->membership_expiry_date,
            booksIssued: $member->books_issued,
            maxBooksAllowed: $member->max_books_allowed,
            totalFine: $member->total_fine,
            finePaid: $member->fine_paid,
            borrowingHistory: $member->borrowing_history,
            createdAt: $member->created_at?->toISOString(),
            updatedAt: $member->updated_at?->toISOString(),
        );
    }

    public function getFullName(): string
    {
        return "{$this->firstName} {$this->lastName}";
    }

    public function getOutstandingFine(): int
    {
        return $this->totalFine - $this->finePaid;
    }

    public function canBorrow(): bool
    {
        return $this->status === 'active'
            && $this->booksIssued < $this->maxBooksAllowed
            && $this->getOutstandingFine() === 0;
    }
}