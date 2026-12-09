<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class TeacherSubstitution extends Model
{
    protected $fillable = ['school_id', 'timetable_entry_id', 'original_teacher_id', 'substitute_teacher_id', 'substitution_date', 'reason', 'assigned_by'];

    protected function casts(): array
    {
        return ['substitution_date' => 'date'];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(TimetableEntry::class, 'timetable_entry_id');
    }

    public function substituteTeacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'substitute_teacher_id');
    }
}
