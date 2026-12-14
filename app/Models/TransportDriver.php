<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class TransportDriver extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ON_LEAVE = 'on_leave';

    public const STATUS_INACTIVE = 'inactive';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_ON_LEAVE, self::STATUS_INACTIVE];

    protected $fillable = [
        'school_id', 'user_id', 'name', 'phone', 'license_number', 'license_expiry', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['license_expiry' => 'date'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function routes(): HasMany
    {
        return $this->hasMany(TransportRoute::class, 'driver_id');
    }

    public function licenseExpiringSoon(): bool
    {
        return $this->license_expiry !== null && $this->license_expiry->between(now(), now()->addDays(30));
    }

    public function licenseExpired(): bool
    {
        return $this->license_expiry !== null && $this->license_expiry->isPast();
    }
}
