<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class AttendanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'branch_id', 'academic_year_id', 'student_id', 'attendance_date', 'period', 'status',
        'workflow_status', 'remarks', 'submitted_by', 'approved_by', 'submitted_at', 'approved_at',
    ];

    protected function casts(): array
    {
        return ['attendance_date' => 'date', 'submitted_at' => 'datetime', 'approved_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
