<?php

declare(strict_types=1);

namespace App\Domain\Library\Repositories;

use App\Domain\Library\Entities\Book;
use App\Domain\Library\ValueObjects\BookId;
use App\Domain\Library\ValueObjects\BookStatus;
use App\Domain\Library\ValueObjects\BookCategory;
use App\Domain\Shared\Kernel\Repository;

/**
 * @extends Repository<Book>
 */
interface BookRepository extends Repository
{
    public function findById(BookId $id): ?Book;

    public function findByIdOrFail(BookId $id): Book;

    public function findByAccessionNumber(string $tenantId, string $accessionNumber): ?Book;

    public function findByISBN(string $tenantId, string $isbn): ?Book;

    /**
     * @return Book[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return Book[]
     */
    public function findByStatus(string $tenantId, BookStatus $status): array;

    /**
     * @return Book[]
     */
    public function findByCategory(string $tenantId, BookCategory $category): array;

    /**
     * @return Book[]
     */
    public function search(string $tenantId, string $query): array;

    /**
     * @return Book[]
     */
    public function findAvailable(string $tenantId): array;
}