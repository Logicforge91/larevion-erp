<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Support\Commands\UpdateSupportTicketCommand;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\TicketId;

final class UpdateSupportTicketHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly SupportTicketRepository $repository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateSupportTicketCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $ticket = $this->repository->findByIdOrFail(new TicketId($command->ticketId));

            if ($command->tenantId !== $ticket->tenant_id) {
                throw new \InvalidArgumentException('Support ticket does not belong to this tenant');
            }

            $data = array_filter([
                'school_id' => $command->schoolId,
                'subject' => $command->subject,
                'description' => $command->description,
                'category' => $command->category,
                'priority' => $command->priority,
                'metadata' => $command->metadata,
            ], fn ($value) => $value !== null);

            $ticket->updateDetails($data);
            $this->repository->save($ticket);
        });
    }
}
