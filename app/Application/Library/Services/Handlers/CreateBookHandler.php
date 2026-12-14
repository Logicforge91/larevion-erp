<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\Commands\CreateBookCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Library\Entities\Book;
use App\Domain\Library\Events\BookAdded;
use App\Domain\Library\Repositories\BookRepository;
use App\Domain\Shared\Kernel\DomainEventBus;

final class CreateBookHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly BookRepository $repository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateBookCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $book = Book::create([
            'tenant_id' => $command->tenantId,
            'accession_number' => $command->accessionNumber,
            'isbn' => $command->isbn,
            'title' => $command->title,
            'author' => $command->author,
            'publisher' => $command->publisher,
            'publication_year' => $command->publicationYear,
            'edition' => $command->edition,
            'category' => $command->category,
            'subject' => $command->subject,
            'pages' => $command->pages,
            'language' => $command->language,
            'copies_total' => $command->copiesTotal,
            'copies_available' => $command->copiesTotal,
            'location' => $command->location,
            'shelf_number' => $command->shelfNumber,
            'price' => $command->price,
            'tags' => $command->tags,
            'description' => $command->description,
        ]);

        $this->repository->save($book);

        $this->eventBus->dispatch(new BookAdded(
            bookId: $book->id->value,
            tenantId: $book->tenant_id,
            accessionNumber: $book->accession_number,
            title: $book->title,
            author: $book->author,
        ));
    }
}
