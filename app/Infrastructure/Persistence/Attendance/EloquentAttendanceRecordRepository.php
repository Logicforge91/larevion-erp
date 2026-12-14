<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Attendance;

use App\Domain\Attendance\AttendanceRecord;
use App\Domain\Attendance\Repositories\AttendanceRecordRepository;
use App\Domain\Attendance\ValueObjects\AttendanceRecordId;
use App\Domain\Attendance\ValueObjects\AttendanceStatus;
use App\Domain\Shared\Kernel\Entity;
use App\Domain\Shared\Kernel\EntityNotFoundException;
use App\Infrastructure\Persistence\EloquentRepository;
use Illuminate\Database\Eloquent\Model;

class EloquentAttendanceRecordRepository extends EloquentRepository implements AttendanceRecordRepository
{
    public function __construct()
    {
        parent::__construct(\App\Models\AttendanceRecord::class);
    }

    public function findById(AttendanceRecordId $id): ?AttendanceRecord
    {
        $model = $this->modelClass::find($id->value);

        return $model ? $this->toEntity($model) : null;
    }

    public function findByIdOrFail(AttendanceRecordId $id): AttendanceRecord
    {
        $model = $this->modelClass::find($id->value);

        if (! $model) {
            throw new EntityNotFoundException(AttendanceRecord::class, $id->value);
        }

        return $this->toEntity($model);
    }

    /**
     * @return AttendanceRecord[]
     */
    public function findBySession(string $sessionId): array
    {
        return $this->modelClass::where('session_id', $sessionId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AttendanceRecord[]
     */
    public function findByStudent(string $studentId): array
    {
        return $this->modelClass::where('student_id', $studentId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AttendanceRecord[]
     */
    public function findByStudentAndSession(string $studentId, string $sessionId): array
    {
        return $this->modelClass::where('student_id', $studentId)
            ->where('session_id', $sessionId)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    /**
     * @return AttendanceRecord[]
     */
    public function findByStatus(string $tenantId, AttendanceStatus $status): array
    {
        return $this->modelClass::where('tenant_id', $tenantId)
            ->where('status', $status->value)
            ->get()
            ->map(fn ($m) => $this->toEntity($m))
            ->toArray();
    }

    public function findOrCreate(
        string $tenantId,
        string $sessionId,
        string $studentId,
        AttendanceStatus $status
    ): AttendanceRecord {
        $model = $this->modelClass::where('session_id', $sessionId)
            ->where('student_id', $studentId)
            ->first();

        if ($model) {
            $record = $this->toEntity($model);
            $record->updateStatus($status);
            $this->save($record);

            return $record;
        }

        $record = AttendanceRecord::mark($tenantId, $sessionId, $studentId, $status);
        $this->save($record);

        return $record;
    }

    protected function toModel(Entity $entity): Model
    {
        /** @var AttendanceRecord $entity */
        $model = $this->modelClass::find($entity->id->value) ?? new $this->modelClass;
        $model->id = $entity->id->value;
        $model->tenant_id = $entity->tenant_id;
        $model->session_id = $entity->session_id;
        $model->student_id = $entity->student_id;
        $model->status = $entity->status->value;
        $model->check_in_time = $entity->check_in_time;
        $model->check_out_time = $entity->check_out_time;
        $model->marked_by = $entity->marked_by;
        $model->remarks = $entity->remarks;

        return $model;
    }

    protected function toEntity(Model $model): AttendanceRecord
    {
        $record = new AttendanceRecord([
            'id' => new AttendanceRecordId($model->id),
            'tenant_id' => $model->tenant_id,
            'session_id' => $model->session_id,
            'student_id' => $model->student_id,
            'status' => new AttendanceStatus($model->status),
            'check_in_time' => $model->check_in_time,
            'check_out_time' => $model->check_out_time,
            'marked_by' => $model->marked_by,
            'remarks' => $model->remarks,
            'created_at' => $model->created_at,
            'updated_at' => $model->updated_at,
        ]);

        $record->setRawAttributes($model->getAttributes(), true);

        return $record;
    }
}
