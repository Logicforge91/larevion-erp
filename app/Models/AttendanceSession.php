<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class AttendanceSession extends Model
{
    protected $fillable = ['tenant_id', 'school_id', 'branch_id', 'subject_id', 'subject_key', 'session_date', 'class_name', 'section', 'period', 'session_type', 'workflow_status', 'is_locked', 'submitted_by', 'submitted_at', 'approved_by', 'approved_at', 'locked_by', 'locked_at', 'created_by'];

    protected function casts(): array
    {
        return ['session_date' => 'date', 'is_locked' => 'boolean', 'submitted_at' => 'datetime', 'approved_at' => 'datetime', 'locked_at' => 'datetime'];
    }

    public function studentAttendance(): HasMany
    {
        return $this->hasMany(StudentAttendance::class);
    }

    public function employeeAttendance(): HasMany
    {
        return $this->hasMany(EmployeeAttendance::class);
    }
}
