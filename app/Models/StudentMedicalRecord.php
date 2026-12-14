<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class StudentMedicalRecord extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'student_id', 'recorded_by', 'conditions', 'allergies', 'medications', 'emergency_notes'];

    protected function casts(): array
    {
        return ['conditions' => 'encrypted', 'allergies' => 'encrypted', 'medications' => 'encrypted', 'emergency_notes' => 'encrypted'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
