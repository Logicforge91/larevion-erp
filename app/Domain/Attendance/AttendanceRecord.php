<?php

declare(strict_types=1);

namespace App\Domain\Attendance;

use App\Domain\Attendance\ValueObjects\AttendanceRecordId;
use App\Domain\Attendance\ValueObjects\AttendanceStatus;
use App\Domain\Shared\Kernel\Entity;
use Illuminate\Support\Carbon;

/**
 * @property AttendanceRecordId $id
 * @property string $tenant_id
 * @property string $session_id
 * @property string $student_id
 * @property AttendanceStatus $status
 * @property string|null $check_in_time
 * @property string|null $check_out_time
 * @property string|null $marked_by
 * @property string|null $remarks
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AttendanceRecord extends Entity
{
    protected $fillable = [
        'tenant_id',
        'session_id',
        'student_id',
        'status',
        'check_in_time',
        'check_out_time',
        'marked_by',
        'remarks',
    ];

    public static function mark(
        string $tenantId,
        string $sessionId,
        string $studentId,
        AttendanceStatus $status,
        ?string $markedBy = null,
        ?string $remarks = null
    ): self {
        $record = new self([
            'id' => AttendanceRecordId::generate()->value,
            'tenant_id' => $tenantId,
            'session_id' => $sessionId,
            'student_id' => $studentId,
            'status' => $status,
            'marked_by' => $markedBy,
            'remarks' => $remarks,
        ]);

        if ($status === AttendanceStatus::PRESENT || $status === AttendanceStatus::LATE) {
            $record->check_in_time = now()->format('H:i:s');
        }

        return $record;
    }

    public function updateStatus(AttendanceStatus $status, ?string $markedBy = null, ?string $remarks = null): void
    {
        $this->status = $status;
        $this->marked_by = $markedBy;
        $this->remarks = $remarks;

        if ($status === AttendanceStatus::PRESENT || $status === AttendanceStatus::LATE) {
            $this->check_in_time ??= now()->format('H:i:s');
        }

        if ($status === AttendanceStatus::LEFT_EARLY) {
            $this->check_out_time = now()->format('H:i:s');
        }
    }

    public function checkOut(): void
    {
        $this->check_out_time = now()->format('H:i:s');
    }

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
