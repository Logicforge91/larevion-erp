<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class HostelAllocation extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CHECKED_OUT = 'checked_out';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_CHECKED_OUT];

    protected $fillable = [
        'school_id', 'hostel_id', 'hostel_room_id', 'student_id', 'bed_label',
        'status', 'allocated_on', 'checked_out_on', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'allocated_on' => 'date',
            'checked_out_on' => 'date',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(HostelAttendance::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(HostelLeaveRequest::class);
    }
}
