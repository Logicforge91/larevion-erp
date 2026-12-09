<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class StudentGuardian extends Model
{
    protected $fillable = ['school_id', 'student_id', 'guardian_id', 'relationship', 'is_primary', 'authorized_for_portal', 'receives_academic_notices', 'receives_financial_notices'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'authorized_for_portal' => 'boolean', 'receives_academic_notices' => 'boolean', 'receives_financial_notices' => 'boolean'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }
}
