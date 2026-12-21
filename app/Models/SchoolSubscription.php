<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchoolSubscription extends Model
{
    protected $fillable = ['school_id', 'tenant_id', 'plan_code', 'status', 'limits', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['limits' => 'array', 'starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }
}
