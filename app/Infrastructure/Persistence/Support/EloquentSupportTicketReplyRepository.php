<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Support;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Domain\Support\Entities\SupportTicketReply;
use App\Domain\Support\Repositories\SupportTicketReplyRepository;
use App\Domain\Support\ValueObjects\ReplyId;
use App\Domain\Support\ValueObjects\TicketId;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentSupportTicketReplyRepository extends EloquentRepository implements SupportTicketReplyRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\SupportTicketReply::class);
    }

    public function findById(ReplyId $id): ?SupportTicketReply
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(ReplyId $id): SupportTicketReply
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(SupportTicketReply::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByTicket(TicketId $ticketId): array
    {
        return $this->modelClass::where('support_ticket_id', $ticketId->value)
            ->orderBy('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findByAuthor(string $authorId): array
    {
        return $this->modelClass::where('author_id', $authorId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var SupportTicketReply $entity */
        $model = $entity->id->value !== '0'
            ? $this->modelClass::find($entity->id->value) ?? new $this->modelClass
            : new $this->modelClass;
        if ($entity->id->value !== '0') {
            $model->id = $entity->id->value;
        }
        $model->support_ticket_id = $entity->ticket_id;
        $model->author_id = $entity->author_id;
        $model->body = $entity->body;
        $model->is_internal = $entity->is_internal;

        return $model;
    }

    protected function toEntity(Model $model): SupportTicketReply
    {
        $reply = new SupportTicketReply(
            id: new ReplyId((string) $model->id),
            ticket_id: (string) $model->support_ticket_id,
            author_id: (string) $model->author_id,
            body: $model->body,
            is_internal: (bool) ($model->is_internal ?? false),
        );
        $reply->setRawAttributes($model->getAttributes(), true);

        return $reply;
    }
}
