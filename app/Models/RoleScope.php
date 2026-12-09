<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoleScope extends Model
{
    protected $fillable = ['role_id', 'scope_type', 'scope_id'];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
