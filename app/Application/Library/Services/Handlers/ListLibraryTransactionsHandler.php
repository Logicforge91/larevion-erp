<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\DTOs\LibraryTransactionDTO;
use App\Application\Library\Queries\ListLibraryTransactionsQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Library\Repositories\LibraryTransactionRepository;
use App\Domain\Library\ValueObjects\TransactionStatus;
use App\Domain\Library\ValueObjects\TransactionType;

final class ListLibraryTransactionsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly LibraryTransactionRepository $repository,
    ) {}

    /**
     * @return LibraryTransactionDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListLibraryTransactionsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->overdueOnly) {
            $transactions = $this->repository->findOverdue($query->tenantId);
        } elseif ($query->bookId) {
            $transactions = $this->repository->findByBook($query->bookId);
        } elseif ($query->memberId) {
            $transactions = $this->repository->findByMember($query->memberId);
        } elseif ($query->status) {
            $transactions = $this->repository->findByStatus($query->tenantId, new TransactionStatus($query->status));
        } elseif ($query->type) {
            $transactions = $this->repository->findByType($query->tenantId, new TransactionType($query->type));
        } elseif ($query->startDate && $query->endDate) {
            $transactions = $this->repository->findByDateRange($query->tenantId, $query->startDate, $query->endDate);
        } else {
            $transactions = $this->repository->findPendingReturns($query->tenantId);
        }

        // Filter by tenant
        $transactions = array_filter($transactions, fn ($t) => $t->tenant_id === $query->tenantId);

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $transactions = array_slice($transactions, $offset, $query->perPage);

        return array_map(fn ($t) => LibraryTransactionDTO::fromEntity($t), $transactions);
    }
}
