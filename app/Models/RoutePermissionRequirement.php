<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoutePermissionRequirement extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'endpoint';

    protected $fillable = ['endpoint', 'permission_id'];

    public function permission(): BelongsTo
    {
        return $this->belongsTo(Permission::class);
    }
}
