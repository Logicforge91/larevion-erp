<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectAllocation extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'academic_class_id', 'subject_id', 'teacher_id', 'periods_per_week'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
