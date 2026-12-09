<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\DocumentTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[ScopedBy([TenantScope::class])]
class DocumentTemplate extends Model
{
    /** @use HasFactory<DocumentTemplateFactory> */
    use HasFactory;

    protected $fillable = ['tenant_id', 'school_id', 'created_by', 'updated_by', 'code', 'name', 'type', 'status', 'content', 'version'];

    protected function casts(): array
    {
        return ['content' => 'array', 'version' => 'integer'];
    }
}
