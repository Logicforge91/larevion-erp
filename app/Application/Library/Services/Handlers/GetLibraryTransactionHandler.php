<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\DTOs\LibraryTransactionDTO;
use App\Application\Library\Queries\GetLibraryTransactionQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Library\Repositories\LibraryTransactionRepository;

final class GetLibraryTransactionHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly LibraryTransactionRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetLibraryTransactionQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $transaction = $this->repository->findByIdOrFail($query->transactionId);

        if ($query->tenantId !== $transaction->tenant_id) {
            throw new \DomainException('Transaction not found');
        }

        return LibraryTransactionDTO::fromEntity($transaction);
    }
}
