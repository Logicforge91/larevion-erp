<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class RouteStop extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'transport_route_id', 'name', 'sequence', 'pickup_time', 'drop_time',
        'latitude', 'longitude', 'distance_km',
    ];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'distance_km' => 'decimal:2',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function transportRoute(): BelongsTo
    {
        return $this->belongsTo(TransportRoute::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StudentTransportAllocation::class);
    }
}
