<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class StudentAttendance extends Model
{
    protected $table = 'student_attendance';

    protected $fillable = ['tenant_id', 'school_id', 'branch_id', 'student_id', 'attendance_session_id', 'status', 'is_early_departure', 'arrival_time', 'departure_time', 'remarks', 'approval_status', 'marked_by'];

    protected function casts(): array
    {
        return ['is_early_departure' => 'boolean'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }
}
