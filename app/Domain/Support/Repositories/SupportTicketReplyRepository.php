<?php

declare(strict_types=1);

namespace App\Domain\Support\Repositories;

use App\Domain\Shared\Kernel\Repository;
use App\Domain\Support\Entities\SupportTicketReply;
use App\Domain\Support\ValueObjects\ReplyId;
use App\Domain\Support\ValueObjects\TicketId;

/**
 * @extends Repository<SupportTicketReply>
 */
interface SupportTicketReplyRepository extends Repository
{
    public function findById(ReplyId $id): ?SupportTicketReply;

    public function findByIdOrFail(ReplyId $id): SupportTicketReply;

    /**
     * @return SupportTicketReply[]
     */
    public function findByTicket(TicketId $ticketId): array;

    /**
     * @return SupportTicketReply[]
     */
    public function findByAuthor(string $authorId): array;
}
