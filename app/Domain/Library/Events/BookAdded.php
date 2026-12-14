<?php

declare(strict_types=1);

namespace App\Domain\Library\Events;

use App\Domain\Shared\Kernel\DomainEvent;

final class BookAdded extends DomainEvent
{
    public function __construct(
        public readonly string $bookId,
        public readonly string $tenantId,
        public readonly string $accessionNumber,
        public readonly string $title,
        public readonly string $author,
    ) {}

    public function toArray(): array
    {
        return [
            'book_id' => $this->bookId,
            'tenant_id' => $this->tenantId,
            'accession_number' => $this->accessionNumber,
            'title' => $this->title,
            'author' => $this->author,
        ];
    }
}