<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Support\Commands\CreateSupportTicketCommand;
use App\Domain\Support\Entities\SupportTicket;
use App\Domain\Support\Events\TicketCreated;
use App\Domain\Support\Repositories\SupportTicketRepository;

final class CreateSupportTicketHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly SupportTicketRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof CreateSupportTicketCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $ticket = SupportTicket::create([
                'tenant_id' => $command->tenantId,
                'school_id' => $command->schoolId,
                'requester_id' => $command->requesterId,
                'assignee_id' => $command->assigneeId,
                'subject' => $command->subject,
                'description' => $command->description,
                'category' => $command->category,
                'priority' => $command->priority,
                'metadata' => $command->metadata,
            ]);

            $this->repository->save($ticket);

            $this->dispatchEvents([new TicketCreated(
                ticketId: $ticket->id->value,
                tenantId: $ticket->tenant_id,
                ticketNumber: $ticket->ticket_number,
                category: $ticket->category->value,
                priority: $ticket->priority->value,
            )]);
        });
    }
}
