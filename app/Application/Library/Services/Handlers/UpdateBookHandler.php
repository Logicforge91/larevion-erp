<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\Commands\UpdateBookCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Library\Repositories\BookRepository;
use App\Domain\Library\ValueObjects\BookCategory;
use App\Domain\Library\ValueObjects\BookId;

final class UpdateBookHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly BookRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateBookCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $book = $this->repository->findByIdOrFail(new BookId($command->bookId));

        if ($command->tenantId !== $book->tenant_id) {
            throw new \InvalidArgumentException('Book does not belong to this tenant');
        }

        $book->updateDetails([
            'title' => $command->title,
            'author' => $command->author,
            'publisher' => $command->publisher,
            'publication_year' => $command->publicationYear,
            'edition' => $command->edition,
            'category' => $command->category ? new BookCategory($command->category) : null,
            'subject' => $command->subject,
            'pages' => $command->pages,
            'language' => $command->language,
            'copies_total' => $command->copiesTotal,
            'location' => $command->location,
            'shelf_number' => $command->shelfNumber,
            'price' => $command->price,
            'tags' => $command->tags,
            'description' => $command->description,
        ]);

        $this->repository->save($book);
    }
}
