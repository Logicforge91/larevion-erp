<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Communication;

use App\Domain\Communication\Entities\MessageTemplate;
use App\Domain\Communication\Repositories\MessageTemplateRepository;
use App\Domain\Communication\ValueObjects\ChannelType;
use App\Domain\Communication\ValueObjects\TemplateId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentMessageTemplateRepository extends EloquentRepository implements MessageTemplateRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\MessageTemplate::class);
    }

    public function findById(TemplateId $id): ?MessageTemplate
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(TemplateId $id): MessageTemplate
    {
        $model = $this->modelClass::find($id->value);
        if (! $model) {
            throw new EntityNotFoundException(MessageTemplate::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByName(string $tenantId, string $name): ?MessageTemplate
    {
        $model = $this->modelClass::where('school_id', $tenantId)
            ->where('name', $name)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('school_id', $tenantId)
            ->orderBy('name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findActive(string $tenantId): array
    {
        return $this->modelClass::where('school_id', $tenantId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var MessageTemplate $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->school_id = $entity->tenant_id;
        $model->name = $entity->name;
        $model->channel = $entity->channel->value;
        $model->subject = $entity->subject;
        $model->body = $entity->body;
        $model->is_active = $entity->is_active;
        $model->created_by = $entity->created_by;

        return $model;
    }

    protected function toEntity(Model $model): MessageTemplate
    {
        $template = new MessageTemplate(
            id: new TemplateId((string) $model->id),
            tenant_id: (string) $model->school_id,
            name: $model->name,
            channel: new ChannelType($model->channel ?? ChannelType::IN_APP),
            subject: $model->subject,
            body: $model->body,
            is_active: (bool) ($model->is_active ?? true),
            created_by: $model->created_by !== null ? (string) $model->created_by : null,
        );
        $template->setRawAttributes($model->getAttributes(), true);

        return $template;
    }
}
