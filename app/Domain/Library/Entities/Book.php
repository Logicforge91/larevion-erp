<?php

declare(strict_types=1);

namespace App\Domain\Library\Entities;

use App\Domain\Library\ValueObjects\BookCategory;
use App\Domain\Library\ValueObjects\BookId;
use App\Domain\Library\ValueObjects\BookStatus;
use App\Domain\Shared\Kernel\Entity;

final class Book extends Entity
{
    public function __construct(
        public BookId $id,
        public string $tenant_id,
        public string $accession_number,
        public string $isbn,
        public string $title,
        public string $author,
        public string $publisher,
        public int $publication_year,
        public int $edition,
        public BookCategory $category,
        public string $subject,
        public int $pages,
        public string $language,
        public int $copies_total,
        public int $copies_available,
        public string $location,
        public string $shelf_number,
        public BookStatus $status,
        public int $price,
        public array $tags,
        public ?string $description,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? BookId::generate(),
            tenant_id: $data['tenant_id'],
            accession_number: $data['accession_number'],
            isbn: $data['isbn'] ?? '',
            title: $data['title'],
            author: $data['author'],
            publisher: $data['publisher'] ?? '',
            publication_year: $data['publication_year'] ?? date('Y'),
            edition: $data['edition'] ?? 1,
            category: $data['category'] instanceof BookCategory ? $data['category'] : new BookCategory($data['category'] ?? BookCategory::OTHER),
            subject: $data['subject'] ?? '',
            pages: $data['pages'] ?? 0,
            language: $data['language'] ?? 'English',
            copies_total: $data['copies_total'] ?? 1,
            copies_available: $data['copies_available'] ?? $data['copies_total'] ?? 1,
            location: $data['location'] ?? '',
            shelf_number: $data['shelf_number'] ?? '',
            status: new BookStatus(BookStatus::AVAILABLE),
            price: $data['price'] ?? 0,
            tags: $data['tags'] ?? [],
            description: $data['description'] ?? null,
        );
    }

    public function updateDetails(array $data): void
    {
        if (isset($data['title'])) {
            $this->title = $data['title'];
        }
        if (isset($data['author'])) {
            $this->author = $data['author'];
        }
        if (isset($data['publisher'])) {
            $this->publisher = $data['publisher'];
        }
        if (isset($data['publication_year'])) {
            $this->publication_year = $data['publication_year'];
        }
        if (isset($data['edition'])) {
            $this->edition = $data['edition'];
        }
        if (isset($data['category'])) {
            $this->category = $data['category'] instanceof BookCategory ? $data['category'] : new BookCategory($data['category']);
        }
        if (isset($data['subject'])) {
            $this->subject = $data['subject'];
        }
        if (isset($data['pages'])) {
            $this->pages = $data['pages'];
        }
        if (isset($data['language'])) {
            $this->language = $data['language'];
        }
        if (isset($data['copies_total'])) {
            $this->copies_total = $data['copies_total'];
        }
        if (isset($data['location'])) {
            $this->location = $data['location'];
        }
        if (isset($data['shelf_number'])) {
            $this->shelf_number = $data['shelf_number'];
        }
        if (isset($data['price'])) {
            $this->price = $data['price'];
        }
        if (isset($data['tags'])) {
            $this->tags = $data['tags'];
        }
        if (isset($data['description'])) {
            $this->description = $data['description'];
        }
    }

    public function issueCopy(): void
    {
        if ($this->copies_available <= 0) {
            throw new \DomainException('No copies available for issue');
        }
        $this->copies_available--;
        if ($this->copies_available === 0) {
            $this->status = new BookStatus(BookStatus::ISSUED);
        }
    }

    public function returnCopy(): void
    {
        if ($this->copies_available >= $this->copies_total) {
            throw new \DomainException('All copies already available');
        }
        $this->copies_available++;
        if ($this->copies_available > 0 && $this->status->equals(new BookStatus(BookStatus::ISSUED))) {
            $this->status = new BookStatus(BookStatus::AVAILABLE);
        }
    }

    public function reserveCopy(): void
    {
        if ($this->copies_available <= 0) {
            $this->status = new BookStatus(BookStatus::RESERVED);
        }
    }

    public function markLost(): void
    {
        $this->copies_total--;
        if ($this->copies_available > 0) {
            $this->copies_available--;
        }
        $this->status = new BookStatus(BookStatus::LOST);
    }

    public function markDamaged(): void
    {
        $this->status = new BookStatus(BookStatus::DAMAGED);
    }

    public function isAvailable(): bool
    {
        return $this->status->isAvailable() && $this->copies_available > 0;
    }
}
