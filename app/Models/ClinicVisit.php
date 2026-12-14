<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class ClinicVisit extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_DISCHARGED = 'discharged';

    public const STATUS_REFERRED = 'referred';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_OPEN, self::STATUS_DISCHARGED, self::STATUS_REFERRED];

    protected $fillable = [
        'school_id', 'student_id', 'visited_at', 'reason', 'symptoms', 'diagnosis',
        'treatment', 'status', 'refer_to', 'notes', 'closed_at', 'attending_user_id',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function attendingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'attending_user_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
