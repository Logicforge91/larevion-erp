<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Support\Commands\ResolveSupportTicketCommand;
use App\Domain\Support\Events\TicketResolved;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\TicketId;

final class ResolveSupportTicketHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly SupportTicketRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof ResolveSupportTicketCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $ticket = $this->repository->findByIdOrFail(new TicketId($command->ticketId));

            if ($command->tenantId !== $ticket->tenant_id) {
                throw new \InvalidArgumentException('Support ticket does not belong to this tenant');
            }

            $ticket->resolve($command->resolutionNotes);
            $this->repository->save($ticket);

            $this->dispatchEvents([new TicketResolved(
                ticketId: $ticket->id->value,
                tenantId: $ticket->tenant_id,
                resolvedAt: $ticket->resolved_at,
            )]);
        });
    }
}
