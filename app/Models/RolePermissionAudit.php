<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RolePermissionAudit extends Model
{
    protected $fillable = ['tenant_id', 'actor_id', 'action', 'changes'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }
}
