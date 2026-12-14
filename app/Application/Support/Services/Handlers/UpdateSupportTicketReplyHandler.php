<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Support\Commands\UpdateSupportTicketReplyCommand;
use App\Domain\Support\Repositories\SupportTicketReplyRepository;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\ReplyId;
use App\Domain\Support\ValueObjects\TicketId;

final class UpdateSupportTicketReplyHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly SupportTicketRepository $ticketRepository,
        private readonly SupportTicketReplyRepository $replyRepository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof UpdateSupportTicketReplyCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $ticket = $this->ticketRepository->findByIdOrFail(new TicketId($command->ticketId));

            if ($command->tenantId !== $ticket->tenant_id) {
                throw new \InvalidArgumentException('Support ticket does not belong to this tenant');
            }

            $reply = $this->replyRepository->findByIdOrFail(new ReplyId($command->replyId));

            if ($reply->ticket_id !== $command->ticketId) {
                throw new \InvalidArgumentException('Reply does not belong to this ticket');
            }

            $data = array_filter([
                'body' => $command->body,
                'is_internal' => $command->isInternal,
            ], fn ($value) => $value !== null);

            $reply->updateDetails($data);
            $this->replyRepository->save($reply);
        });
    }
}
