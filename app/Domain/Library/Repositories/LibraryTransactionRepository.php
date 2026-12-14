<?php

declare(strict_types=1);

namespace App\Domain\Library\Repositories;

use App\Domain\Library\Entities\LibraryTransaction;
use App\Domain\Library\ValueObjects\TransactionStatus;
use App\Domain\Library\ValueObjects\TransactionType;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<LibraryTransaction>
 */
interface LibraryTransactionRepository extends Repository
{
    public function findById(string $id): ?LibraryTransaction;

    public function findByIdOrFail(string $id): LibraryTransaction;

    /**
     * @return LibraryTransaction[]
     */
    public function findByBook(string $bookId): array;

    /**
     * @return LibraryTransaction[]
     */
    public function findByMember(string $memberId): array;

    /**
     * @return LibraryTransaction[]
     */
    public function findByStatus(string $tenantId, TransactionStatus $status): array;

    /**
     * @return LibraryTransaction[]
     */
    public function findByType(string $tenantId, TransactionType $type): array;

    /**
     * @return LibraryTransaction[]
     */
    public function findByDateRange(string $tenantId, string $startDate, string $endDate): array;

    /**
     * @return LibraryTransaction[]
     */
    public function findOverdue(string $tenantId): array;

    /**
     * @return LibraryTransaction[]
     */
    public function findPendingReturns(string $tenantId): array;
}