<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class EmployeeAttendance extends Model
{
    protected $table = 'employee_attendance';

    protected $fillable = ['tenant_id', 'school_id', 'employee_id', 'attendance_session_id', 'status', 'is_early_departure', 'arrival_time', 'departure_time', 'remarks', 'marked_by'];

    protected function casts(): array
    {
        return ['is_early_departure' => 'boolean'];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'attendance_session_id');
    }
}
