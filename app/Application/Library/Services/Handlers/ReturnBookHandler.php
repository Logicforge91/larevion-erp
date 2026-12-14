<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\Commands\ReturnBookCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Library\Events\BookReturned;
use App\Domain\Library\Repositories\BookRepository;
use App\Domain\Library\Repositories\LibraryMemberRepository;
use App\Domain\Library\Repositories\LibraryTransactionRepository;
use App\Domain\Library\ValueObjects\BookId;
use App\Domain\Library\ValueObjects\LibraryMemberId;
use App\Domain\Shared\Kernel\DomainEventBus;
use Illuminate\Support\Carbon;

final class ReturnBookHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly LibraryMemberRepository $memberRepository,
        private readonly LibraryTransactionRepository $transactionRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof ReturnBookCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $transaction = $this->transactionRepository->findByIdOrFail($command->transactionId);
        $book = $this->bookRepository->findByIdOrFail(new BookId($transaction->book_id));
        $member = $this->memberRepository->findByIdOrFail(new LibraryMemberId($transaction->member_id));

        if ($command->tenantId !== $transaction->tenant_id) {
            throw new \InvalidArgumentException('Transaction does not belong to this tenant');
        }

        $returnDate = Carbon::parse($command->returnDate);
        $isOverdue = $transaction->due_date && $returnDate->gt(Carbon::parse($transaction->due_date));
        $fineAmount = 0;

        if ($isOverdue) {
            $daysOverdue = $returnDate->diffInDays(Carbon::parse($transaction->due_date));
            $fineAmount = $this->calculateFine($daysOverdue, $book->price);
            $transaction->addFine($fineAmount);
            $member->addFine($fineAmount);
        }

        // Return the book
        $book->returnCopy();
        $this->bookRepository->save($book);

        // Update member's issued count
        $member->returnBook($book->id->value, $transaction->id);
        $this->memberRepository->save($member);

        // Complete the transaction
        $transaction->complete($command->processedBy);
        $this->transactionRepository->save($transaction);

        $this->eventBus->dispatch(new BookReturned(
            transactionId: $transaction->id,
            tenantId: $command->tenantId,
            bookId: $book->id->value,
            memberId: $member->id->value,
            returnDate: $returnDate->toDateString(),
            fineAmount: $fineAmount,
            isOverdue: $isOverdue,
        ));
    }

    private function calculateFine(int $daysOverdue, int $bookPrice): int
    {
        // Fine calculation: ₹10 per day, capped at book price
        $finePerDay = 10 * 100; // In paise (100 paise = ₹1)
        $fine = $daysOverdue * $finePerDay;

        return min($fine, $bookPrice);
    }
}
