<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Academics;

use App\Domain\Academics\AcademicYear;
use App\Domain\Academics\Repositories\AcademicYearRepository;
use App\Domain\Academics\ValueObjects\AcademicYearId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentAcademicYearRepository extends EloquentRepository implements AcademicYearRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\AcademicYear::class);
    }

    public function findById(AcademicYearId $id): ?AcademicYear
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(AcademicYearId $id): AcademicYear
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(AcademicYear::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return AcademicYear[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findActiveByTenant(string $tenantId): ?AcademicYear
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByCode(string $tenantId, string $code): ?AcademicYear
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('code', $code)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var AcademicYear $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->name = $entity->name;
        $model->code = $entity->code;
        $model->start_date = $entity->start_date;
        $model->end_date = $entity->end_date;
        $model->is_active = $entity->is_active;
        $model->settings = $entity->settings;

        return $model;
    }

    protected function toEntity(Model $model): AcademicYear
    {
        $year = new AcademicYear([
            'id' => new AcademicYearId($model->id),
            'tenant_id' => $model->tenant_id,
            'name' => $model->name,
            'code' => $model->code,
            'start_date' => $model->start_date,
            'end_date' => $model->end_date,
            'is_active' => $model->is_active,
            'settings' => $model->settings ?? [],
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $year->setRawAttributes($model->getAttributes(), true);

        return $year;
    }
}
