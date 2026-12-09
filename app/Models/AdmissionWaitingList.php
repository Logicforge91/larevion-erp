<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class AdmissionWaitingList extends Model
{
    protected $fillable = ['school_id', 'admission_application_id', 'branch_id', 'academic_year_id', 'class_name', 'position', 'status', 'entered_at', 'resolved_at'];

    protected function casts(): array
    {
        return ['position' => 'integer', 'entered_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'admission_application_id');
    }
}
