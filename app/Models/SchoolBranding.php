<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class SchoolBranding extends Model
{
    protected $table = 'school_branding';

    protected $fillable = ['school_id', 'logo_path', 'favicon_path', 'primary_color', 'secondary_color', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
