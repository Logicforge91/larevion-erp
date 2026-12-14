<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Academics;

use App\Domain\Academics\AcademicTerm;
use App\Domain\Academics\Repositories\AcademicTermRepository;
use App\Domain\Academics\ValueObjects\AcademicTermId;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentAcademicTermRepository extends EloquentRepository implements AcademicTermRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\AcademicTerm::class);
    }

    public function findById(AcademicTermId $id): ?AcademicTerm
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(AcademicTermId $id): AcademicTerm
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(AcademicTerm::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return AcademicTerm[]
     */
    public function findByAcademicYear(string $academicYearId): array
    {
        return $this->modelClass::where('academic_year_id', $academicYearId)
            ->orderBy('sequence')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AcademicTerm[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findActiveByAcademicYear(string $academicYearId): ?AcademicTerm
    {
        $model = $this->modelClass::where('academic_year_id', $academicYearId)
            ->where('is_active', true)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var AcademicTerm $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->academic_year_id = $entity->academic_year_id;
        $model->name = $entity->name;
        $model->code = $entity->code;
        $model->start_date = $entity->start_date;
        $model->end_date = $entity->end_date;
        $model->sequence = $entity->sequence;
        $model->is_active = $entity->is_active;

        return $model;
    }

    protected function toEntity(Model $model): AcademicTerm
    {
        $term = new AcademicTerm([
            'id' => new AcademicTermId($model->id),
            'tenant_id' => $model->tenant_id,
            'academic_year_id' => $model->academic_year_id,
            'name' => $model->name,
            'code' => $model->code,
            'start_date' => $model->start_date,
            'end_date' => $model->end_date,
            'sequence' => $model->sequence,
            'is_active' => $model->is_active,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $term->setRawAttributes($model->getAttributes(), true);

        return $term;
    }
}
