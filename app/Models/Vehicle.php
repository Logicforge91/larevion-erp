<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Vehicle extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_MAINTENANCE = 'maintenance';

    public const STATUS_RETIRED = 'retired';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_MAINTENANCE, self::STATUS_RETIRED];

    protected $fillable = [
        'school_id', 'registration_number', 'type', 'make', 'model', 'capacity', 'fuel_type', 'status',
        'insurance_expiry', 'fitness_expiry', 'odometer_km', 'gps_device_id', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'insurance_expiry' => 'date',
            'fitness_expiry' => 'date',
            'capacity' => 'integer',
            'odometer_km' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function routes(): HasMany
    {
        return $this->hasMany(TransportRoute::class);
    }

    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(VehicleMaintenance::class);
    }

    public function insuranceExpiringSoon(): bool
    {
        return $this->insurance_expiry !== null && $this->insurance_expiry->between(now(), now()->addDays(30));
    }

    public function fitnessExpiringSoon(): bool
    {
        return $this->fitness_expiry !== null && $this->fitness_expiry->between(now(), now()->addDays(30));
    }
}
