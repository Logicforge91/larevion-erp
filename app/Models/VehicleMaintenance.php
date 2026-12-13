<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class VehicleMaintenance extends Model
{
    use HasFactory;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_SCHEDULED, self::STATUS_COMPLETED, self::STATUS_CANCELLED];

    /** @var list<string> */
    public const TYPES = ['service', 'repair', 'inspection', 'fuel', 'tyres', 'other'];

    protected $table = 'vehicle_maintenance';

    protected $fillable = [
        'school_id', 'vehicle_id', 'type', 'title', 'description', 'vendor', 'odometer_km',
        'cost', 'serviced_on', 'next_due_on', 'status',
    ];

    protected function casts(): array
    {
        return [
            'cost' => 'decimal:2',
            'serviced_on' => 'date',
            'next_due_on' => 'date',
            'odometer_km' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }
}
