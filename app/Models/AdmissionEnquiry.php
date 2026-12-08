<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class AdmissionEnquiry extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'branch_id', 'name', 'guardian_name', 'contact', 'class_name',
        'source', 'follow_up_at', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['follow_up_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
