<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class TeacherQualification extends Model
{
    protected $hidden = ['document_disk', 'document_path'];

    protected $fillable = [
        'tenant_id', 'school_id', 'teacher_id', 'qualification', 'institution', 'specialization', 'completed_year',
        'document_disk', 'document_path', 'document_name', 'metadata',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }
}
