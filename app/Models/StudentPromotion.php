<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class StudentPromotion extends Model
{
    protected $fillable = ['school_id', 'student_id', 'from_academic_year_id', 'to_academic_year_id', 'from_class_name', 'to_class_name', 'from_section', 'to_section', 'decision', 'promoted_by', 'promoted_at'];

    protected function casts(): array
    {
        return ['promoted_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
