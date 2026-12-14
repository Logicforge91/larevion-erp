<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Support\Commands\AssignSupportTicketCommand;
use App\Domain\Support\Events\TicketAssigned;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\TicketId;

final class AssignSupportTicketHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly SupportTicketRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof AssignSupportTicketCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $ticket = $this->repository->findByIdOrFail(new TicketId($command->ticketId));

            if ($command->tenantId !== $ticket->tenant_id) {
                throw new \InvalidArgumentException('Support ticket does not belong to this tenant');
            }

            $ticket->assignTo($command->assigneeId);
            $this->repository->save($ticket);

            $this->dispatchEvents([new TicketAssigned(
                ticketId: $ticket->id->value,
                tenantId: $ticket->tenant_id,
                assigneeId: $ticket->assignee_id,
            )]);
        });
    }
}
