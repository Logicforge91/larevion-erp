<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\DTOs\BookDTO;
use App\Application\Library\Queries\GetBookQuery;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Domain\Library\Repositories\BookRepository;
use App\Domain\Library\ValueObjects\BookId;

final class GetBookHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly BookRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetBookQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }
        $book = $this->repository->findByIdOrFail(new BookId($query->bookId));

        if ($query->tenantId !== $book->tenant_id) {
            throw new \DomainException('Book not found');
        }

        return BookDTO::fromEntity($book);
    }
}
