<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class HostelRoom extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_MAINTENANCE = 'maintenance';

    public const STATUS_INACTIVE = 'inactive';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_MAINTENANCE, self::STATUS_INACTIVE];

    protected $fillable = [
        'school_id', 'hostel_id', 'room_number', 'capacity', 'floor', 'room_type', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['capacity' => 'integer'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class);
    }

    public function activeAllocations(): HasMany
    {
        return $this->allocations()->where('status', HostelAllocation::STATUS_ACTIVE);
    }

    public function occupiedBeds(): int
    {
        return $this->activeAllocations()->count();
    }

    public function availableBeds(): int
    {
        return max(0, (int) $this->capacity - $this->occupiedBeds());
    }

    public function isFull(): bool
    {
        return $this->availableBeds() === 0;
    }

    public function occupancyRate(): float
    {
        if ((int) $this->capacity <= 0) {
            return 0.0;
        }

        return round($this->occupiedBeds() / (int) $this->capacity * 100, 1);
    }
}
