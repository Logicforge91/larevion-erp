<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class SyllabusTopic extends Model
{
    protected $fillable = ['school_id', 'curriculum_id', 'title', 'description', 'sequence', 'target_date', 'status'];

    protected function casts(): array
    {
        return ['target_date' => 'date'];
    }

    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }
}
