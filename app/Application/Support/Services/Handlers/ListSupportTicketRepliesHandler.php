<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Support\DTOs\SupportTicketReplyDTO;
use App\Application\Support\Queries\ListSupportTicketRepliesQuery;
use App\Domain\Support\Repositories\SupportTicketReplyRepository;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\TicketId;

final class ListSupportTicketRepliesHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly SupportTicketRepository $ticketRepository,
        private readonly SupportTicketReplyRepository $replyRepository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListSupportTicketRepliesQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->listReplies($query);
    }

    /**
     * @return SupportTicketReplyDTO[]
     */
    private function listReplies(ListSupportTicketRepliesQuery $query): array
    {
        $ticket = $this->ticketRepository->findByIdOrFail(new TicketId($query->ticketId));

        if ($query->tenantId !== $ticket->tenant_id) {
            throw new \DomainException('Support ticket not found');
        }

        $replies = $this->replyRepository->findByTicket(new TicketId($query->ticketId));

        $offset = ($query->page - 1) * $query->perPage;
        $replies = array_slice($replies, $offset, $query->perPage);

        return array_map(fn ($r) => SupportTicketReplyDTO::fromEntity($r), $replies);
    }
}
