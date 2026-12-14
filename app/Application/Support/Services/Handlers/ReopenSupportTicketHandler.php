<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Support\Commands\ReopenSupportTicketCommand;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\TicketId;

final class ReopenSupportTicketHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly SupportTicketRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof ReopenSupportTicketCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $ticket = $this->repository->findByIdOrFail(new TicketId($command->ticketId));

            if ($command->tenantId !== $ticket->tenant_id) {
                throw new \InvalidArgumentException('Support ticket does not belong to this tenant');
            }

            $ticket->reopen();
            $this->repository->save($ticket);
        });
    }
}
