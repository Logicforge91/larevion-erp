<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Academics;

use App\Domain\Academics\AcademicClass;
use App\Domain\Academics\Repositories\AcademicClassRepository;
use App\Domain\Academics\ValueObjects\AcademicClassId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentAcademicClassRepository extends EloquentRepository implements AcademicClassRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\AcademicClass::class);
    }

    public function findById(AcademicClassId $id): ?AcademicClass
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(AcademicClassId $id): AcademicClass
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(AcademicClass::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return AcademicClass[]
     */
    public function findByAcademicTerm(string $academicTermId): array
    {
        return $this->modelClass::where('academic_term_id', $academicTermId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AcademicClass[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AcademicClass[]
     */
    public function findByGradeLevel(string $tenantId, int $gradeLevel): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('grade_level', $gradeLevel)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var AcademicClass $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->academic_year_id = $entity->academic_year_id;
        $model->academic_term_id = $entity->academic_term_id;
        $model->name = $entity->name;
        $model->code = $entity->code;
        $model->grade_level = $entity->grade_level;
        $model->section_id = $entity->section_id;
        $model->capacity = $entity->capacity;
        $model->is_active = $entity->is_active;

        return $model;
    }

    protected function toEntity(Model $model): AcademicClass
    {
        $class = new AcademicClass([
            'id' => new AcademicClassId($model->id),
            'tenant_id' => $model->tenant_id,
            'academic_year_id' => $model->academic_year_id,
            'academic_term_id' => $model->academic_term_id,
            'name' => $model->name,
            'code' => $model->code,
            'grade_level' => $model->grade_level,
            'section_id' => $model->section_id,
            'capacity' => $model->capacity,
            'is_active' => $model->is_active,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $class->setRawAttributes($model->getAttributes(), true);

        return $class;
    }
}
