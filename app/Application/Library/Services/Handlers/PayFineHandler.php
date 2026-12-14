<?php

declare(strict_types=1);

namespace App\Application\Library\Services\Handlers;

use App\Application\Library\Commands\PayFineCommand;
use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Domain\Library\Events\FineCollected;
use App\Domain\Library\Repositories\LibraryMemberRepository;
use App\Domain\Library\Repositories\LibraryTransactionRepository;
use App\Domain\Library\ValueObjects\LibraryMemberId;
use App\Domain\Shared\Kernel\DomainEventBus;

final class PayFineHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly LibraryTransactionRepository $transactionRepository,
        private readonly LibraryMemberRepository $memberRepository,
        private readonly DomainEventBus $eventBus,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof PayFineCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }
        $transaction = $this->transactionRepository->findByIdOrFail($command->transactionId);
        $member = $this->memberRepository->findByIdOrFail(new LibraryMemberId($command->memberId));

        if ($command->tenantId !== $transaction->tenant_id) {
            throw new \InvalidArgumentException('Transaction does not belong to this tenant');
        }

        if ($command->tenantId !== $member->tenant_id) {
            throw new \InvalidArgumentException('Member does not belong to this tenant');
        }

        $transaction->payFine($command->amount);
        $this->transactionRepository->save($transaction);

        $member->payFine($command->amount);
        $this->memberRepository->save($member);

        $this->eventBus->dispatch(new FineCollected(
            transactionId: $transaction->id,
            tenantId: $command->tenantId,
            memberId: $member->id->value,
            amount: $command->amount,
            totalOutstanding: $transaction->getOutstandingFine(),
        ));
    }
}
