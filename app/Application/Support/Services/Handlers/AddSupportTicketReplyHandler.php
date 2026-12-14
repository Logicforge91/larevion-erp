<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Command;
use App\Application\Shared\Kernel\CommandHandler;
use App\Application\Support\Commands\AddSupportTicketReplyCommand;
use App\Domain\Support\Entities\SupportTicketReply;
use App\Domain\Support\Events\ReplyAdded;
use App\Domain\Support\Repositories\SupportTicketReplyRepository;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\TicketId;

final class AddSupportTicketReplyHandler extends ApplicationService implements CommandHandler
{
    public function __construct(
        private readonly SupportTicketRepository $ticketRepository,
        private readonly SupportTicketReplyRepository $replyRepository,
    ) {}

    public function handle(Command $command): void
    {
        if (! $command instanceof AddSupportTicketReplyCommand) {
            throw new \InvalidArgumentException('Unsupported command');
        }

        $this->transaction(function () use ($command): void {
            $ticket = $this->ticketRepository->findByIdOrFail(new TicketId($command->ticketId));

            if ($command->tenantId !== $ticket->tenant_id) {
                throw new \InvalidArgumentException('Support ticket does not belong to this tenant');
            }

            $reply = SupportTicketReply::create([
                'ticket_id' => $command->ticketId,
                'author_id' => $command->authorId,
                'body' => $command->body,
                'is_internal' => $command->isInternal,
            ]);

            $this->replyRepository->save($reply);

            $ticket->addReplyTimestamp();
            $this->ticketRepository->save($ticket);

            $this->dispatchEvents([new ReplyAdded(
                replyId: $reply->id->value,
                ticketId: $reply->ticket_id,
                authorId: $reply->author_id,
                isInternal: $reply->is_internal,
            )]);
        });
    }
}
