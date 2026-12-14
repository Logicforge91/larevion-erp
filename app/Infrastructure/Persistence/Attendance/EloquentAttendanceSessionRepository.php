<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Attendance;

use App\Domain\Attendance\AttendanceSession;
use App\Domain\Attendance\Repositories\AttendanceSessionRepository;
use App\Domain\Attendance\ValueObjects\AttendanceSessionId;
use App\Domain\Attendance\ValueObjects\AttendanceStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentAttendanceSessionRepository extends EloquentRepository implements AttendanceSessionRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\AttendanceSession::class);
    }

    public function findById(AttendanceSessionId $id): ?AttendanceSession
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(AttendanceSessionId $id): AttendanceSession
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(AttendanceSession::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return AttendanceSession[]
     */
    public function findByClass(string $classId): array
    {
        return $this->modelClass::where('class_id', $classId)
            ->orderBy('session_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AttendanceSession[]
     */
    public function findByTeacher(string $teacherId): array
    {
        return $this->modelClass::where('teacher_id', $teacherId)
            ->orderBy('session_date', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AttendanceSession[]
     */
    public function findByDateRange(string $tenantId, \DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->whereBetween('session_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->orderBy('session_date')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AttendanceSession[]
     */
    public function findByStatus(string $tenantId, AttendanceStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findCurrentSession(string $classId, \DateTimeInterface $date): ?AttendanceSession
    {
        $model = $this->modelClass::where('class_id', $classId)
            ->where('session_date', $date->format('Y-m-d'))
            ->where('status', AttendanceStatus::SESSION_IN_PROGRESS)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var AttendanceSession $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->class_id = $entity->class_id;
        $model->subject_id = $entity->subject_id;
        $model->teacher_id = $entity->teacher_id;
        $model->session_date = $entity->session_date;
        $model->start_time = $entity->start_time;
        $model->end_time = $entity->end_time;
        $model->status = $entity->status->value;
        $model->qr_code = $entity->qr_code;
        $model->total_students = $entity->total_students;
        $model->present_count = $entity->present_count;
        $model->absent_count = $entity->absent_count;
        $model->late_count = $entity->late_count;
        $model->started_at = $entity->started_at;
        $model->completed_at = $entity->completed_at;

        return $model;
    }

    protected function toEntity(Model $model): AttendanceSession
    {
        $session = new AttendanceSession([
            'id' => new AttendanceSessionId($model->id),
            'tenant_id' => $model->tenant_id,
            'class_id' => $model->class_id,
            'subject_id' => $model->subject_id,
            'teacher_id' => $model->teacher_id,
            'session_date' => $model->session_date,
            'start_time' => $model->start_time,
            'end_time' => $model->end_time,
            'status' => new AttendanceStatus($model->status),
            'qr_code' => $model->qr_code,
            'total_students' => $model->total_students,
            'present_count' => $model->present_count,
            'absent_count' => $model->absent_count,
            'late_count' => $model->late_count,
            'started_at' => $model->started_at,
            'completed_at' => $model->completed_at,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $session->setRawAttributes($model->getAttributes(), true);

        return $session;
    }
}
