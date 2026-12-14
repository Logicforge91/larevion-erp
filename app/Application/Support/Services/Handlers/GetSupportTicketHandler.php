<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Support\DTOs\SupportTicketDTO;
use App\Application\Support\Queries\GetSupportTicketQuery;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\TicketId;

final class GetSupportTicketHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly SupportTicketRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof GetSupportTicketQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->getTicket($query);
    }

    private function getTicket(GetSupportTicketQuery $query): SupportTicketDTO
    {
        $ticket = $this->repository->findByIdOrFail(new TicketId($query->ticketId));

        if ($query->tenantId !== $ticket->tenant_id) {
            throw new \DomainException('Support ticket not found');
        }

        return SupportTicketDTO::fromEntity($ticket);
    }
}
