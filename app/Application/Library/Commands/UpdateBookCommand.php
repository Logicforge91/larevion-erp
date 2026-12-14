<?php

declare(strict_types=1);

namespace App\Application\Library\Commands;

use App\Application\Shared\Kernel\Command;
use App\Domain\Library\ValueObjects\BookCategory;
use App\Domain\Library\ValueObjects\BookStatus;
use App\Domain\Shared\Kernel\DTO;

final class UpdateBookCommand implements Command
{
    public function __construct(
        public readonly string $bookId,
        public readonly string $tenantId,
        public readonly ?string $title,
        public readonly ?string $author,
        public readonly ?string $publisher,
        public readonly ?int $publicationYear,
        public readonly ?int $edition,
        public readonly ?string $category,
        public readonly ?string $subject,
        public readonly ?int $pages,
        public readonly ?string $language,
        public readonly ?int $copiesTotal,
        public readonly ?string $location,
        public readonly ?string $shelfNumber,
        public readonly ?int $price,
        public readonly ?array $tags,
        public readonly ?string $description,
        public readonly ?string $status,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            bookId: $dto->bookId ?? throw new \InvalidArgumentException('bookId is required'),
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            title: $dto->title,
            author: $dto->author,
            publisher: $dto->publisher,
            publicationYear: $dto->publicationYear,
            edition: $dto->edition,
            category: $dto->category,
            subject: $dto->subject,
            pages: $dto->pages,
            language: $dto->language,
            copiesTotal: $dto->copiesTotal,
            location: $dto->location,
            shelfNumber: $dto->shelfNumber,
            price: $dto->price,
            tags: $dto->tags,
            description: $dto->description,
            status: $dto->status,
        );
    }
}