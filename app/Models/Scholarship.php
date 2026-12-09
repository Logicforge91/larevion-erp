<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class Scholarship extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'branch_id', 'academic_year_id', 'student_id', 'name', 'eligibility_criteria', 'discount_type', 'discount_value', 'status', 'starts_on', 'ends_on', 'approved_by', 'approved_at', 'created_by'];

    protected function casts(): array
    {
        return ['discount_value' => 'decimal:2', 'starts_on' => 'date', 'ends_on' => 'date', 'approved_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
