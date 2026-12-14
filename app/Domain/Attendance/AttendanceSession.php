<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use App\Domain\Attendance\Events\AttendanceSessionCompleted;
use App\Domain\Attendance\Events\AttendanceSessionStarted;
use App\Domain\Attendance\ValueObjects\AttendanceSessionId;
use App\Domain\Attendance\ValueObjects\AttendanceStatus;
use App\Domain\Shared\Kernel\AggregateRoot;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property AttendanceSessionId $id
 * @property string $tenant_id
 * @property string $class_id
 * @property string $subject_id
 * @property string $teacher_id
 * @property Carbon $session_date
 * @property string $start_time
 * @property string $end_time
 * @property AttendanceStatus $status
 * @property string $qr_code
 * @property int $total_students
 * @property int $present_count
 * @property int $absent_count
 * @property int $late_count
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AttendanceSession extends AggregateRoot
{
    protected $fillable = [
        'tenant_id',
        'class_id',
        'subject_id',
        'teacher_id',
        'session_date',
        'start_time',
        'end_time',
        'status',
        'qr_code',
        'total_students',
        'present_count',
        'absent_count',
        'late_count',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'session_date' => 'date',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public static function schedule(
        string $tenantId,
        string $classId,
        string $subjectId,
        string $teacherId,
        \DateTimeInterface $sessionDate,
        string $startTime,
        string $endTime
    ): self {
        $session = new self([
            'id' => AttendanceSessionId::generate()->value,
            'tenant_id' => $tenantId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'teacher_id' => $teacherId,
            'session_date' => $sessionDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => AttendanceStatus::SCHEDULED,
            'qr_code' => bin2hex(random_bytes(16)),
            'total_students' => 0,
            'present_count' => 0,
            'absent_count' => 0,
            'late_count' => 0,
        ]);

        return $session;
    }

    public function start(): void
    {
        if ($this->status !== AttendanceStatus::SCHEDULED) {
            throw new \DomainException('Can only start a scheduled session');
        }

        $this->status = AttendanceStatus::IN_PROGRESS;
        $this->started_at = now();

        $this->record(new AttendanceSessionStarted(
            $this->id->value,
            $this->tenant_id,
            $this->class_id,
            $this->subject_id,
            $this->teacher_id
        ));
    }

    public function complete(): void
    {
        if ($this->status !== AttendanceStatus::IN_PROGRESS) {
            throw new \DomainException('Can only complete an in-progress session');
        }

        $this->status = AttendanceStatus::COMPLETED;
        $this->completed_at = now();

        $this->record(new AttendanceSessionCompleted(
            $this->id->value,
            $this->tenant_id,
            $this->class_id,
            $this->present_count,
            $this->absent_count,
            $this->late_count
        ));
    }

    public function cancel(): void
    {
        if ($this->status === AttendanceStatus::COMPLETED) {
            throw new \DomainException('Cannot cancel a completed session');
        }

        $this->status = AttendanceStatus::CANCELLED;
    }

    public function updateCounts(int $present, int $absent, int $late): void
    {
        $this->present_count = $present;
        $this->absent_count = $absent;
        $this->late_count = $late;
    }

    public function setTotalStudents(int $count): void
    {
        $this->total_students = $count;
    }

    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'session_id');
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
