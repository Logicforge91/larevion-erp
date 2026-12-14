<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Support\DTOs\SupportTicketReplyDTO;
use App\Application\Support\Queries\GetSupportTicketReplyQuery;
use App\Domain\Support\Repositories\SupportTicketReplyRepository;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\ReplyId;
use App\Domain\Support\ValueObjects\TicketId;

final class GetSupportTicketReplyHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly SupportTicketRepository $ticketRepository,
        private readonly SupportTicketReplyRepository $replyRepository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetSupportTicketReplyQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->getReply($query);
    }

    private function getReply(GetSupportTicketReplyQuery $query): SupportTicketReplyDTO
    {
        $ticket = $this->ticketRepository->findByIdOrFail(new TicketId($query->ticketId));

        if ($query->tenantId !== $ticket->tenant_id) {
            throw new \DomainException('Support ticket not found');
        }

        $reply = $this->replyRepository->findByIdOrFail(new ReplyId($query->replyId));

        if ($reply->ticket_id !== $query->ticketId) {
            throw new \DomainException('Support ticket reply not found');
        }

        return SupportTicketReplyDTO::fromEntity($reply);
    }
}
