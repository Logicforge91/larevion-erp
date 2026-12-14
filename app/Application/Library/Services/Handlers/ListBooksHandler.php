<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\DTOs\BookDTO;
use App\Application\Library\Queries\ListBooksQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Library\Repositories\BookRepository;
use App\Domain\Library\ValueObjects\BookCategory;
use App\Domain\Library\ValueObjects\BookStatus;

final class ListBooksHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly BookRepository $repository,
    ) {}

    /**
     * @return BookDTO[]
     */
    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListBooksQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        if ($query->search) {
            $books = $this->repository->search($query->tenantId, $query->search);
        } elseif ($query->status) {
            $books = $this->repository->findByStatus($query->tenantId, new BookStatus($query->status));
        } elseif ($query->category) {
            $books = $this->repository->findByCategory($query->tenantId, new BookCategory($query->category));
        } elseif ($query->availableOnly) {
            $books = $this->repository->findAvailable($query->tenantId);
        } else {
            $books = $this->repository->findByTenant($query->tenantId);
        }

        // Pagination
        $offset = ($query->page - 1) * $query->perPage;
        $books = array_slice($books, $offset, $query->perPage);

        return array_map(fn ($b) => BookDTO::fromEntity($b), $books);
    }
}
