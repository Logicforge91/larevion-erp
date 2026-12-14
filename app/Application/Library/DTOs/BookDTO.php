<?php

declare(strict_types=1);

namespace App\Application\Library\DTOs;

use App\Application\Shared\Kernel\DTO;

final class BookDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $accessionNumber,
        public readonly string $isbn,
        public readonly string $title,
        public readonly string $author,
        public readonly string $publisher,
        public readonly int $publicationYear,
        public readonly int $edition,
        public readonly string $category,
        public readonly string $subject,
        public readonly int $pages,
        public readonly string $language,
        public readonly int $copiesTotal,
        public readonly int $copiesAvailable,
        public readonly string $location,
        public readonly string $shelfNumber,
        public readonly string $status,
        public readonly int $price,
        public readonly array $tags,
        public readonly string|null $description,
        public readonly string|null $createdAt,
        public readonly string|null $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            tenantId: $data['tenant_id'],
            accessionNumber: $data['accession_number'],
            isbn: $data['isbn'],
            title: $data['title'],
            author: $data['author'],
            publisher: $data['publisher'],
            publicationYear: $data['publication_year'],
            edition: $data['edition'],
            category: $data['category'],
            subject: $data['subject'],
            pages: $data['pages'],
            language: $data['language'],
            copiesTotal: $data['copies_total'],
            copiesAvailable: $data['copies_available'],
            location: $data['location'],
            shelfNumber: $data['shelf_number'],
            status: $data['status'],
            price: $data['price'],
            tags: $data['tags'] ?? [],
            description: $data['description'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(\App\Domain\Library\Entities\Book $book): self
    {
        return new self(
            id: $book->id->value,
            tenantId: $book->tenant_id,
            accessionNumber: $book->accession_number,
            isbn: $book->isbn,
            title: $book->title,
            author: $book->author,
            publisher: $book->publisher,
            publicationYear: $book->publication_year,
            edition: $book->edition,
            category: $book->category->value,
            subject: $book->subject,
            pages: $book->pages,
            language: $book->language,
            copiesTotal: $book->copies_total,
            copiesAvailable: $book->copies_available,
            location: $book->location,
            shelfNumber: $book->shelf_number,
            status: $book->status->value,
            price: $book->price,
            tags: $book->tags,
            description: $book->description,
            createdAt: $book->created_at?->toISOString(),
            updatedAt: $book->updated_at?->toISOString(),
        );
    }

    public function isAvailable(): bool
    {
        return $this->status === 'available' && $this->copiesAvailable > 0;
    }
}