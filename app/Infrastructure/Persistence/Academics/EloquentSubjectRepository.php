<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Academics;

use App\Domain\Academics\Repositories\SubjectRepository;
use App\Domain\Academics\Subject;
use App\Domain\Academics\ValueObjects\SubjectId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentSubjectRepository extends EloquentRepository implements SubjectRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Subject::class);
    }

    public function findById(SubjectId $id): ?Subject
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(SubjectId $id): Subject
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(Subject::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return Subject[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Subject[]
     */
    public function findActiveByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findByCode(string $tenantId, string $code): ?Subject
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Subject $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->name = $entity->name;
        $model->code = $entity->code;
        $model->description = $entity->description;
        $model->credits = $entity->credits;
        $model->is_core = $entity->is_core;
        $model->is_active = $entity->is_active;

        return $model;
    }

    protected function toEntity(Model $model): Subject
    {
        $subject = new Subject([
            'id' => new SubjectId($model->id),
            'tenant_id' => $model->tenant_id,
            'name' => $model->name,
            'code' => $model->code,
            'description' => $model->description,
            'credits' => $model->credits,
            'is_core' => $model->is_core,
            'is_active' => $model->is_active,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $subject->setRawAttributes($model->getAttributes(), true);

        return $subject;
    }
}
