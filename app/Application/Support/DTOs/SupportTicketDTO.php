<?php

declare(strict_types=1);

namespace App\Application\Support\DTOs;

use App\Application\Shared\Kernel\DTO;
use App\Domain\Support\Entities\SupportTicket;

final class SupportTicketDTO extends DTO
{
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly ?string $schoolId,
        public readonly ?string $ticketNumber,
        public readonly ?string $requesterId,
        public readonly ?string $assigneeId,
        public readonly string $subject,
        public readonly string $description,
        public readonly string $category,
        public readonly string $priority,
        public readonly string $status,
        public readonly ?string $resolutionNotes,
        public readonly array $metadata,
        public readonly ?string $lastReplyAt,
        public readonly ?string $resolvedAt,
        public readonly ?string $closedAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) $data['id'],
            tenantId: (string) $data['tenant_id'],
            schoolId: isset($data['school_id']) ? (string) $data['school_id'] : null,
            ticketNumber: $data['ticket_number'] ?? null,
            requesterId: isset($data['requester_id']) ? (string) $data['requester_id'] : null,
            assigneeId: isset($data['assignee_id']) ? (string) $data['assignee_id'] : null,
            subject: $data['subject'],
            description: $data['description'],
            category: $data['category'] ?? 'general',
            priority: $data['priority'] ?? 'normal',
            status: $data['status'],
            resolutionNotes: $data['resolution_notes'] ?? null,
            metadata: $data['metadata'] ?? [],
            lastReplyAt: $data['last_reply_at'] ?? null,
            resolvedAt: $data['resolved_at'] ?? null,
            closedAt: $data['closed_at'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }

    public static function fromEntity(SupportTicket $ticket): self
    {
        return new self(
            id: $ticket->id->value,
            tenantId: $ticket->tenant_id,
            schoolId: $ticket->school_id,
            ticketNumber: $ticket->ticket_number,
            requesterId: $ticket->requester_id,
            assigneeId: $ticket->assignee_id,
            subject: $ticket->subject,
            description: $ticket->description,
            category: $ticket->category->value,
            priority: $ticket->priority->value,
            status: $ticket->status->value,
            resolutionNotes: $ticket->resolution_notes,
            metadata: $ticket->metadata,
            lastReplyAt: $ticket->last_reply_at,
            resolvedAt: $ticket->resolved_at,
            closedAt: $ticket->closed_at,
            createdAt: $ticket->created_at?->toISOString(),
            updatedAt: $ticket->updated_at?->toISOString(),
        );
    }
}
