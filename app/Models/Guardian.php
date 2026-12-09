<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Guardian extends Model
{
    protected $fillable = ['school_id', 'user_id', 'name', 'email', 'phone', 'national_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function studentLinks(): HasMany
    {
        return $this->hasMany(StudentGuardian::class);
    }
}
