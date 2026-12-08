<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class AdmissionApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'branch_id', 'academic_year_id', 'application_number', 'first_name', 'last_name',
        'date_of_birth', 'gender', 'class_name', 'guardian_name', 'guardian_phone', 'guardian_email',
        'status', 'payment_status', 'submitted_at', 'documents', 'metadata',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'submitted_at' => 'datetime', 'documents' => 'array', 'metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
