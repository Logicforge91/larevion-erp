<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Admissions;

use App\Domain\Admissions\AdmissionApplication;
use App\Domain\Admissions\Repositories\AdmissionApplicationRepository;
use App\Domain\Admissions\ValueObjects\ApplicationId;
use App\Domain\Admissions\ValueObjects\ApplicationStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentAdmissionApplicationRepository extends EloquentRepository implements AdmissionApplicationRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\AdmissionApplication::class);
    }

    public function findById(ApplicationId $id): ?AdmissionApplication
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(ApplicationId $id): AdmissionApplication
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(AdmissionApplication::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return AdmissionApplication[]
     */
    public function findByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AdmissionApplication[]
     */
    public function findByStatus(string $tenantId, ApplicationStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AdmissionApplication[]
     */
    public function findByEmail(string $tenantId, string $email): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('student_email', $email)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AdmissionApplication[]
     */
    public function findPendingByTenant(string $tenantId): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', ApplicationStatus::PENDING)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var AdmissionApplication $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->student_name = $entity->student_name;
        $model->student_email = $entity->student_email;
        $model->student_phone = $entity->student_phone;
        $model->applying_for_grade = $entity->applying_for_grade;
        $model->status = $entity->status->value;
        $model->documents = $entity->documents;
        $model->submitted_at = $entity->submitted_at;
        $model->reviewed_at = $entity->reviewed_at;
        $model->reviewed_by = $entity->reviewed_by;
        $model->rejection_reason = $entity->rejection_reason;

        return $model;
    }

    protected function toEntity(Model $model): AdmissionApplication
    {
        $application = new AdmissionApplication([
            'id' => new ApplicationId($model->id),
            'tenant_id' => $model->tenant_id,
            'student_name' => $model->student_name,
            'student_email' => $model->student_email,
            'student_phone' => $model->student_phone,
            'applying_for_grade' => $model->applying_for_grade,
            'status' => new ApplicationStatus($model->status),
            'documents' => $model->documents ?? [],
            'submitted_at' => $model->submitted_at,
            'reviewed_at' => $model->reviewed_at,
            'reviewed_by' => $model->reviewed_by,
            'rejection_reason' => $model->rejection_reason,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $application->setRawAttributes($model->getAttributes(), true);

        return $application;
    }
}
