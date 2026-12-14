<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class Hostel extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_INACTIVE];

    /** @var list<string> */
    public const TYPES = ['boys', 'girls', 'mixed'];

    protected $fillable = [
        'school_id', 'warden_user_id', 'name', 'type', 'location', 'status', 'description',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function warden(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warden_user_id');
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(HostelRoom::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(HostelAllocation::class);
    }

    public function activeAllocations(): HasMany
    {
        return $this->allocations()->where('status', HostelAllocation::STATUS_ACTIVE);
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(HostelAttendance::class);
    }

    public function messMenus(): HasMany
    {
        return $this->hasMany(MessMenu::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(HostelComplaint::class);
    }
}
