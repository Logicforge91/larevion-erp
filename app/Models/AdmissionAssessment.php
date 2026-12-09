<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class AdmissionAssessment extends Model
{
    protected $fillable = ['school_id', 'admission_application_id', 'assessed_by', 'assessment_type', 'scheduled_at', 'score', 'status', 'notes'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'score' => 'decimal:2'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}
