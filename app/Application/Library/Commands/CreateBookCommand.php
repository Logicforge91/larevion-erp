<?php

declare(strict_types=1);

namespace App\Application\Library\Commands;

use App\Application\Shared\Kernel\Command;
use App\Domain\Library\ValueObjects\BookCategory;
use App\Domain\Library\ValueObjects\BookStatus;
use App\Domain\Shared\Kernel\DTO;

final class CreateBookCommand implements Command
{
    public function __construct(
        public readonly string $tenantId,
        public readonly string $accessionNumber,
        public readonly string $isbn,
        public readonly string $title,
        public readonly string $author,
        public readonly string $publisher,
        public readonly int $publicationYear,
        public readonly int $edition,
        public readonly BookCategory $category,
        public readonly string $subject,
        public readonly int $pages,
        public readonly string $language,
        public readonly int $copiesTotal,
        public readonly string $location,
        public readonly string $shelfNumber,
        public readonly int $price,
        public readonly array $tags,
        public readonly ?string $description,
    ) {}

    public static function fromDTO(DTO $dto): self
    {
        return new self(
            tenantId: $dto->tenantId ?? throw new \InvalidArgumentException('tenantId is required'),
            accessionNumber: $dto->accessionNumber ?? throw new \InvalidArgumentException('accessionNumber is required'),
            isbn: $dto->isbn ?? '',
            title: $dto->title ?? throw new \InvalidArgumentException('title is required'),
            author: $dto->author ?? throw new \InvalidArgumentException('author is required'),
            publisher: $dto->publisher ?? '',
            publicationYear: $dto->publicationYear ?? (int)date('Y'),
            edition: $dto->edition ?? 1,
            category: new BookCategory($dto->category ?? BookCategory::OTHER),
            subject: $dto->subject ?? '',
            pages: $dto->pages ?? 0,
            language: $dto->language ?? 'English',
            copiesTotal: $dto->copiesTotal ?? 1,
            location: $dto->location ?? '',
            shelfNumber: $dto->shelfNumber ?? '',
            price: $dto->price ?? 0,
            tags: $dto->tags ?? [],
            description: $dto->description,
        );
    }
}