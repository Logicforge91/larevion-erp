<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class TransportRoute extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_SUSPENDED];

    protected $fillable = [
        'school_id', 'vehicle_id', 'driver_id', 'name', 'code', 'start_point', 'end_point',
        'distance_km', 'estimated_minutes', 'status',
    ];

    protected function casts(): array
    {
        return ['distance_km' => 'decimal:2', 'estimated_minutes' => 'integer'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(TransportDriver::class, 'driver_id');
    }

    public function stops(): HasMany
    {
        return $this->hasMany(RouteStop::class)->orderBy('sequence');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StudentTransportAllocation::class);
    }

    public function activeAllocations(): HasMany
    {
        return $this->allocations()->where('status', StudentTransportAllocation::STATUS_ACTIVE);
    }
}
