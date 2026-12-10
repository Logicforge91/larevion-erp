<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\FileAccessLogFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class FileAccessLog extends Model
{
    /** @use HasFactory<FileAccessLogFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['tenant_id', 'school_id', 'document_id', 'certificate_id', 'actor_id', 'action', 'ip_address', 'user_agent', 'created_at'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
