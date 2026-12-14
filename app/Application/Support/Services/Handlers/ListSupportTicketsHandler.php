<?php

declare(strict_types=1);

namespace App\Application\Support\Services\Handlers;

use App\Application\Shared\Kernel\ApplicationService;
use App\Application\Shared\Kernel\Query;
use App\Application\Shared\Kernel\QueryHandler;
use App\Application\Support\DTOs\SupportTicketDTO;
use App\Application\Support\Queries\ListSupportTicketsQuery;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\TicketPriority;
use App\Domain\Support\ValueObjects\TicketStatus;

final class ListSupportTicketsHandler extends ApplicationService implements QueryHandler
{
    public function __construct(
        private readonly SupportTicketRepository $repository,
    ) {}

    public function handle(Query $query): mixed
    {
        if (! $query instanceof ListSupportTicketsQuery) {
            throw new \InvalidArgumentException('Unsupported query');
        }

        return $this->listTickets($query);
    }

    /**
     * @return SupportTicketDTO[]
     */
    private function listTickets(ListSupportTicketsQuery $query): array
    {
        if ($query->openOnly) {
            $tickets = $this->repository->findOpen($query->tenantId);
        } elseif ($query->status) {
            $tickets = $this->repository->findByStatus($query->tenantId, new TicketStatus($query->status));
        } elseif ($query->assigneeId) {
            $tickets = array_values(array_filter(
                $this->repository->findByAssignee($query->assigneeId),
                fn ($t) => $t->tenant_id === $query->tenantId,
            ));
        } else {
            $tickets = $this->repository->findByTenant($query->tenantId);
        }

        if ($query->priority) {
            $priority = new TicketPriority($query->priority);
            $tickets = array_values(array_filter(
                $tickets,
                fn ($t) => $t->priority->equals($priority),
            ));
        }

        $offset = ($query->page - 1) * $query->perPage;
        $tickets = array_slice($tickets, $offset, $query->perPage);

        return array_map(fn ($t) => SupportTicketDTO::fromEntity($t), $tickets);
    }
}
