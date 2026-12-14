<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Communication;

use App\Domain\Communication\Entities\Message;
use App\Domain\Communication\Repositories\MessageRepository;
use App\Domain\Communication\ValueObjects\AudienceType;
use App\Domain\Communication\ValueObjects\ChannelType;
use App\Domain\Communication\ValueObjects\MessageId;
use App\Domain\Communication\ValueObjects\MessageStatus;
use App\Domain\Communication\ValueObjects\MessageType;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentMessageRepository extends EloquentRepository implements MessageRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\CommunicationMessage::class);
    }

    public function findById(MessageId $id): ?Message
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(MessageId $id): Message
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(Message::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('school_id', $tenantId)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findByStatus(string $tenantId, MessageStatus $status): array
    {
        return $this->modelClass::where('school_id', $tenantId)
            ->where('status', $status->value)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findByChannel(string $tenantId, ChannelType $channel): array
    {
        return $this->modelClass::where('school_id', $tenantId)
            ->where('channel', $channel->value)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findScheduled(string $tenantId): array
    {
        return $this->modelClass::where('school_id', $tenantId)
            ->where('status', MessageStatus::SCHEDULED)
            ->orderBy('scheduled_at')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Message $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->school_id = $entity->tenant_id;
        $model->message_template_id = $entity->template_id;
        $model->subject = $entity->subject;
        $model->body = $entity->body;
        $model->channel = $entity->channel->value;
        $model->audience = $entity->audience->value;
        $model->status = $entity->status->value;
        $model->scheduled_at = $entity->scheduled_at;
        $model->sent_at = $entity->sent_at;
        $model->recipient_count = $entity->recipient_count;
        $model->sender_id = $entity->sender_id;

        return $model;
    }

    protected function toEntity(Model $model): Message
    {
        $message = new Message(
            id: new MessageId((string) $model->id),
            tenant_id: (string) $model->school_id,
            template_id: $model->message_template_id !== null ? (string) $model->message_template_id : null,
            subject: $model->subject,
            body: $model->body,
            type: new MessageType(MessageType::TEXT),
            channel: new ChannelType($model->channel ?? ChannelType::IN_APP),
            audience: new AudienceType($model->audience ?? AudienceType::ALL),
            status: new MessageStatus($model->status ?? MessageStatus::DRAFT),
            sender_id: $model->sender_id !== null ? (string) $model->sender_id : null,
            recipient_count: (int) ($model->recipient_count ?? 0),
            scheduled_at: $model->scheduled_at?->toISOString(),
            sent_at: $model->sent_at?->toISOString(),
        );
        $message->setRawAttributes($model->getAttributes(), true);

        return $message;
    }
}
