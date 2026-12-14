<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\Commands\IssueBookCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Library\Entities\LibraryTransaction;
use App\Domain\Library\Events\BookIssued;
use App\Domain\Library\Repositories\BookRepository;
use App\Domain\Library\Repositories\LibraryMemberRepository;
use App\Domain\Library\Repositories\LibraryTransactionRepository;
use App\Domain\Library\ValueObjects\BookId;
use App\Domain\Library\ValueObjects\LibraryMemberId;
use App\Domain\Library\ValueObjects\TransactionType;
use App\Domain\Shared\Kernel\DomainEventBus;
use Illuminate\Support\Carbon;

final class IssueBookHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly LibraryMemberRepository $memberRepository,
        private readonly LibraryTransactionRepository $transactionRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof IssueBookCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $book = $this->bookRepository->findByIdOrFail(new BookId($command->bookId));
        $member = $this->memberRepository->findByIdOrFail(new LibraryMemberId($command->memberId));

        if ($command->tenantId !== $book->tenant_id || $command->tenantId !== $member->tenant_id) {
            throw new \InvalidArgumentException('Book or member does not belong to this tenant');
        }

        if (! $book->isAvailable()) {
            throw new \DomainException('Book is not available for issue');
        }

        if (! $member->canBorrow()) {
            throw new \DomainException('Member cannot borrow books at this time');
        }

        $issueDate = Carbon::parse($command->issueDate);
        $dueDate = $issueDate->copy()->addDays($member->member_type->getLoanPeriodDays())->toDateString();

        $transaction = LibraryTransaction::create([
            'tenant_id' => $command->tenantId,
            'book_id' => $book->id->value,
            'member_id' => $member->id->value,
            'type' => new TransactionType(TransactionType::ISSUE),
            'issue_date' => $issueDate->toDateString(),
            'notes' => $command->notes,
            'processed_by' => $command->processedBy,
            'member' => $member,
        ]);

        // Issue the book
        $book->issueCopy();
        $this->bookRepository->save($book);

        // Update member's issued count
        $member->issueBook($book->id->value, $transaction->id);
        $this->memberRepository->save($member);

        $this->transactionRepository->save($transaction);

        $this->eventBus->dispatch(new BookIssued(
            transactionId: $transaction->id,
            tenantId: $command->tenantId,
            bookId: $book->id->value,
            memberId: $member->id->value,
            issueDate: $transaction->issue_date,
            dueDate: $transaction->due_date,
        ));
    }
}
