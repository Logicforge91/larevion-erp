<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $key
 * @property string $field_type
 * @property bool $is_required
 * @property array<string, mixed>|null $options
 */
#[ScopedBy([TenantScope::class])]
class CustomFieldDefinition extends Model
{
    protected $fillable = [
        'tenant_id', 'school_id', 'entity', 'key', 'label', 'field_type', 'options',
        'is_required', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['options' => 'array', 'is_required' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
