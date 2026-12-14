<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Support;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Domain\Support\Entities\SupportTicket;
use App\Domain\Support\Repositories\SupportTicketRepository;
use App\Domain\Support\ValueObjects\TicketCategory;
use App\Domain\Support\ValueObjects\TicketId;
use App\Domain\Support\ValueObjects\TicketPriority;
use App\Domain\Support\ValueObjects\TicketStatus;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentSupportTicketRepository extends EloquentRepository implements SupportTicketRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\SupportTicket::class);
    }

    public function findById(TicketId $id): ?SupportTicket
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(TicketId $id): SupportTicket
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(SupportTicket::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByTicketNumber(string $tenantId, string $ticketNumber): ?SupportTicket
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('ticket_number', $ticketNumber)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findByStatus(string $tenantId, TicketStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findByAssignee(string $assigneeId): array
    {
        return $this->modelClass::where('assignee_id', $assigneeId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findOpen(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->whereIn('status', [TicketStatus::OPEN, TicketStatus::IN_PROGRESS, TicketStatus::WAITING_ON_CUSTOMER])
            ->orderByDesc('priority')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var SupportTicket $entity */
        $model = $entity->id->value !== '0'
            ? $this->modelClass::find($entity->id->value) ?? new $this->modelClass
            : new $this->modelClass;
        if ($entity->id->value !== '0') {
            $model->id = $entity->id->value;
        }
        $model->tenant_id = $entity->tenant_id;
        $model->school_id = $entity->school_id;
        $model->ticket_number = $entity->ticket_number;
        $model->requester_id = $entity->requester_id;
        $model->assignee_id = $entity->assignee_id;
        $model->subject = $entity->subject;
        $model->description = $entity->description;
        $model->category = $entity->category->value;
        $model->priority = $entity->priority->value;
        $model->status = $entity->status->value;
        $model->resolution_notes = $entity->resolution_notes;
        $model->metadata = $entity->metadata;
        $model->last_reply_at = $entity->last_reply_at;
        $model->resolved_at = $entity->resolved_at;
        $model->closed_at = $entity->closed_at;

        return $model;
    }

    protected function toEntity(Model $model): SupportTicket
    {
        $ticket = new SupportTicket(
            id: new TicketId((string) $model->id),
            tenant_id: (string) $model->tenant_id,
            school_id: $model->school_id !== null ? (string) $model->school_id : null,
            ticket_number: $model->ticket_number,
            requester_id: $model->requester_id !== null ? (string) $model->requester_id : null,
            assignee_id: $model->assignee_id !== null ? (string) $model->assignee_id : null,
            subject: $model->subject,
            description: $model->description,
            category: new TicketCategory($model->category ?? TicketCategory::GENERAL),
            priority: new TicketPriority($model->priority ?? TicketPriority::NORMAL),
            status: new TicketStatus($model->status ?? TicketStatus::OPEN),
            resolution_notes: $model->resolution_notes,
            metadata: $model->metadata ?? [],
            last_reply_at: $model->last_reply_at?->toISOString(),
            resolved_at: $model->resolved_at?->toISOString(),
            closed_at: $model->closed_at?->toISOString(),
        );
        $ticket->setRawAttributes($model->getAttributes(), true);

        return $ticket;
    }
}
