<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\DTOs\LibraryTransactionDTO;
use App\Application\Library\Queries\GetLibraryTransactionQuery;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Library\Repositories\LibraryTransactionRepository;

final class GetLibraryTransactionHandler implements QueryHandler
{
    public function __construct(
        private readonly LibraryTransactionRepository $repository,
    ) {}

    public function handle(GetLibraryTransactionQuery $query): LibraryTransactionDTO
    {
        $transaction = $this->repository->findByIdOrFail($query->transactionId);

        if ($query->tenantId !== $transaction->tenant_id) {
            throw new \DomainException('Transaction not found');
        }

        return LibraryTransactionDTO::fromEntity($transaction);
    }
}
