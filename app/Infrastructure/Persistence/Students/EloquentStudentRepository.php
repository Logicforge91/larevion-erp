<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Students;

use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Domain\Students\Repositories\StudentRepository;
use App\Domain\Students\Student;
use App\Domain\Students\ValueObjects\StudentId;
use App\Domain\Students\ValueObjects\StudentStatus;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentStudentRepository extends EloquentRepository implements StudentRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\Student::class);
    }

    public function findById(StudentId $id): ?Student
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(StudentId $id): Student
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(Student::class, $id->value);
        }

        return $this->toEntity($model);
    }

    public function findByAdmissionNumber(string $tenantId, string $admissionNumber): ?Student
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('admission_number', $admissionNumber)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByAdmissionNumberOrFail(string $tenantId, string $admissionNumber): Student
    {
        $model = $this->modelClass::where('tenant_id', $tenantId)
            ->where('admission_number', $admissionNumber)
            ->first();

        if (! $model) {
            throw new EntityNotFoundException(Student::class, "admission_number:{$admissionNumber}");
        }

        return $this->toEntity($model);
    }

    public function findByUserId(string $userId): ?Student
    {
        $model = $this->modelClass::where('user_id', $userId)->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return Student[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Student[]
     */
    public function findByStatus(string $tenantId, StudentStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Student[]
     */
    public function findByClass(string $tenantId, string $classId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('current_class_id', $classId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return Student[]
     */
    public function findBySection(string $tenantId, string $sectionId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('current_section_id', $sectionId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function existsByAdmissionNumber(string $tenantId, string $admissionNumber): bool
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('admission_number', $admissionNumber)
            ->exists();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var Student $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->user_id = $entity->user_id;
        $model->admission_number = $entity->admission_number;
        $model->first_name = $entity->first_name;
        $model->last_name = $entity->last_name;
        $model->date_of_birth = $entity->date_of_birth;
        $model->gender = $entity->gender;
        $model->blood_group = $entity->blood_group;
        $model->religion = $entity->religion;
        $model->category = $entity->category;
        $model->status = $entity->status->value;
        $model->current_class_id = $entity->current_class_id;
        $model->current_section_id = $entity->current_section_id;
        $model->admission_date = $entity->admission_date;
        $model->graduation_date = $entity->graduation_date;
        $model->address = $entity->address;
        $model->emergency_contacts = $entity->emergency_contacts;

        return $model;
    }

    protected function toEntity(Model $model): Student
    {
        $student = new Student([
            'id' => new StudentId($model->id),
            'tenant_id' => $model->tenant_id,
            'user_id' => $model->user_id,
            'admission_number' => $model->admission_number,
            'first_name' => $model->first_name,
            'last_name' => $model->last_name,
            'date_of_birth' => $model->date_of_birth,
            'gender' => $model->gender,
            'blood_group' => $model->blood_group,
            'religion' => $model->religion,
            'category' => $model->category,
            'status' => new StudentStatus($model->status),
            'current_class_id' => $model->current_class_id,
            'current_section_id' => $model->current_section_id,
            'admission_date' => $model->admission_date,
            'graduation_date' => $model->graduation_date,
            'address' => $model->address ?? [],
            'emergency_contacts' => $model->emergency_contacts ?? [],
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $student->setRawAttributes($model->getAttributes(), true);

        return $student;
    }
}
