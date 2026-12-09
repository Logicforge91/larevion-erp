<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\AccountGroupFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class AccountGroup extends Model
{
    /** @use HasFactory<AccountGroupFactory> */
    use HasFactory;

    protected $fillable = ['school_id', 'name', 'code', 'account_type', 'normal_balance', 'description', 'is_system', 'is_active'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean', 'is_active' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(ChartOfAccount::class);
    }
}
