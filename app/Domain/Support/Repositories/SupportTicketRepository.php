<?php

declare(strict_types=1);

namespace App\Domain\Support\Repositories;

use App\Domain\Shared\Kernel\Repository;
use App\Domain\Support\Entities\SupportTicket;
use App\Domain\Support\ValueObjects\TicketId;
use App\Domain\Support\ValueObjects\TicketStatus;

/**
 * @extends Repository<SupportTicket>
 */
interface SupportTicketRepository extends Repository
{
    public function findById(TicketId $id): ?SupportTicket;

    public function findByIdOrFail(TicketId $id): SupportTicket;

    public function findByTicketNumber(string $tenantId, string $ticketNumber): ?SupportTicket;

    /**
     * @return SupportTicket[]
     */
    public function findByTenant(string $tenantId): array;

    /**
     * @return SupportTicket[]
     */
    public function findByStatus(string $tenantId, TicketStatus $status): array;

    /**
     * @return SupportTicket[]
     */
    public function findByAssignee(string $assigneeId): array;

    /**
     * @return SupportTicket[]
     */
    public function findOpen(string $tenantId): array;
}
