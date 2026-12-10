<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class SchoolDocument extends Model
{
    protected $fillable = ['school_id', 'reviewed_by', 'document_type', 'disk', 'path', 'original_name', 'mime_type', 'size', 'status', 'review_note', 'reviewed_at'];

    protected function casts(): array
    {
        return ['size' => 'integer', 'reviewed_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
