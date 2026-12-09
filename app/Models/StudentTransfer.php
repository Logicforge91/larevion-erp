<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class StudentTransfer extends Model
{
    protected $fillable = ['school_id', 'student_id', 'target_student_id', 'from_branch_id', 'to_branch_id', 'from_school_id', 'to_school_id', 'to_academic_year_id', 'to_class_name', 'to_section', 'requested_by', 'approved_by', 'status', 'reason', 'transferred_at'];

    protected function casts(): array
    {
        return ['transferred_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function targetStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'target_student_id');
    }
}
