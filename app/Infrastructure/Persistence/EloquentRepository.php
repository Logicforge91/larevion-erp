<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Shared\Kernel\AggregateRoot;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Domain\Shared\Kernel\Repository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @template T of Entity
 */
abstract class EloquentRepository implements Repository
{
    /**
     * @var class-string<Model>
     */
    protected string $modelClass;

    public function __construct(protected string $model)
    {
        $this->modelClass = $model;
    }

    public function find(string $id): ?Entity
    {
        $model = $this->modelClass::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function findOrFail(string $id): Entity
    {
        $model = $this->modelClass::find($id);

        if (! $model) {
            throw new EntityNotFoundException($this->modelClass, $id);
        }

        return $this->toEntity($model);
    }

    public function save(Entity $entity): void
    {
        $model = $this->toModel($entity);
        $model->save();

        if ($entity !== $model && $entity instanceof Model) {
            if ($entity->getAttributes() === []) {
                $entity->setRawAttributes($model->getAttributes());
            }
            $this->syncEntityId($entity, $model);
        }

        $this->dispatchDomainEvents($entity);
    }

    public function delete(Entity $entity): void
    {
        $model = $this->toModel($entity);
        $model->delete();
    }

    /**
     * Sync a database-generated identifier back to a typed ID property
     * (promoted-constructor entities) when it differs from the model's key.
     */
    protected function syncEntityId(Entity $entity, Model $model): void
    {
        try {
            $reflection = new \ReflectionObject($entity);
            if (! $reflection->hasProperty('id')) {
                return;
            }
            $property = $reflection->getProperty('id');
            $property->setAccessible(true);
            $current = $property->getValue($entity);
            $key = (string) $model->getKey();
            if (is_object($current) && isset($current->value) && (string) $current->value !== $key) {
                $idClass = $current::class;
                $property->setValue($entity, new $idClass($key));
            }
        } catch (\Throwable $e) {
            // Readonly or otherwise immutable ID properties keep their value.
        }
    }

    public function exists(string $id): bool
    {
        return $this->modelClass::whereKey($id)->exists();
    }

    /**
     * Convert entity to Eloquent model.
     */
    abstract protected function toModel(Entity $entity): Model;

    /**
     * Convert Eloquent model to entity.
     */
    abstract protected function toEntity(Model $model): Entity;

    /**
     * Get a new query builder for the model.
     */
    protected function query(): Builder
    {
        return $this->modelClass::query();
    }

    /**
     * Dispatch domain events from the entity.
     */
    protected function dispatchDomainEvents(Entity $entity): void
    {
        if ($entity instanceof AggregateRoot) {
            foreach ($entity->pullDomainEvents() as $event) {
                event($event);
            }
        }
    }
}
