<?php

declare(strict_types=1);

namespace App\Domain\Support\Entities;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Support\ValueObjects\TicketCategory;
use App\Domain\Support\ValueObjects\TicketId;
use App\Domain\Support\ValueObjects\TicketPriority;
use App\Domain\Support\ValueObjects\TicketStatus;
use Illuminate\Support\Str;

final class SupportTicket extends Entity
{
    public function __construct(
        public readonly TicketId $id,
        public readonly string $tenant_id,
        public ?string $school_id,
        public ?string $ticket_number,
        public ?string $requester_id,
        public ?string $assignee_id,
        public string $subject,
        public string $description,
        public TicketCategory $category,
        public TicketPriority $priority,
        public TicketStatus $status,
        public ?string $resolution_notes,
        public array $metadata,
        public ?string $last_reply_at,
        public ?string $resolved_at,
        public ?string $closed_at,
    ) {}

    public static function create(array $data): self
    {
        return new self(
            id: $data['id'] ?? TicketId::generate(),
            tenant_id: $data['tenant_id'],
            school_id: $data['school_id'] ?? null,
            ticket_number: $data['ticket_number'] ?? 'SUP-'.strtoupper(Str::random(8)),
            requester_id: $data['requester_id'] ?? null,
            assignee_id: $data['assignee_id'] ?? null,
            subject: $data['subject'],
            description: $data['description'],
            category: $data['category'] instanceof TicketCategory ? $data['category'] : new TicketCategory($data['category'] ?? TicketCategory::GENERAL),
            priority: $data['priority'] instanceof TicketPriority ? $data['priority'] : new TicketPriority($data['priority'] ?? TicketPriority::NORMAL),
            status: new TicketStatus(TicketStatus::OPEN),
            resolution_notes: null,
            metadata: $data['metadata'] ?? [],
            last_reply_at: null,
            resolved_at: null,
            closed_at: null,
        );
    }

    public function updateDetails(array $data): void
    {
        if (isset($data['school_id'])) {
            $this->school_id = $data['school_id'];
        }
        if (isset($data['ticket_number'])) {
            $this->ticket_number = $data['ticket_number'];
        }
        if (isset($data['requester_id'])) {
            $this->requester_id = $data['requester_id'];
        }
        if (isset($data['assignee_id'])) {
            $this->assignee_id = $data['assignee_id'];
        }
        if (isset($data['subject'])) {
            $this->subject = $data['subject'];
        }
        if (isset($data['description'])) {
            $this->description = $data['description'];
        }
        if (isset($data['category'])) {
            $this->category = $data['category'] instanceof TicketCategory ? $data['category'] : new TicketCategory($data['category']);
        }
        if (isset($data['priority'])) {
            $this->priority = $data['priority'] instanceof TicketPriority ? $data['priority'] : new TicketPriority($data['priority']);
        }
        if (isset($data['metadata'])) {
            $this->metadata = $data['metadata'];
        }
    }

    public function assignTo(string $assigneeId): void
    {
        $this->assignee_id = $assigneeId;
        if ($this->status->value === TicketStatus::OPEN) {
            $this->status = new TicketStatus(TicketStatus::IN_PROGRESS);
        }
    }

    public function startProgress(): void
    {
        $this->status = new TicketStatus(TicketStatus::IN_PROGRESS);
    }

    public function waitOnCustomer(): void
    {
        $this->status = new TicketStatus(TicketStatus::WAITING_ON_CUSTOMER);
    }

    public function resolve(?string $resolutionNotes = null): void
    {
        if ($this->status->value === TicketStatus::CLOSED) {
            throw new \DomainException('Closed tickets cannot be resolved');
        }
        $this->status = new TicketStatus(TicketStatus::RESOLVED);
        $this->resolution_notes = $resolutionNotes;
        $this->resolved_at = now()->toISOString();
    }

    public function close(): void
    {
        $this->status = new TicketStatus(TicketStatus::CLOSED);
        $this->closed_at = now()->toISOString();
    }

    public function reopen(): void
    {
        $this->status = new TicketStatus(TicketStatus::OPEN);
        $this->resolved_at = null;
        $this->closed_at = null;
    }

    public function addReplyTimestamp(): void
    {
        $this->last_reply_at = now()->toISOString();
    }

    public function escalatePriority(): void
    {
        $this->priority = $this->priority->escalate();
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }
}
