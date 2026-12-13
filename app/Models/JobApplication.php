<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class JobApplication extends Model
{
    use HasFactory;

    public const STATUS_APPLIED = 'applied';

    public const STATUS_SCREENING = 'screening';

    public const STATUS_INTERVIEW = 'interview';

    public const STATUS_OFFER = 'offer';

    public const STATUS_HIRED = 'hired';

    public const STATUS_REJECTED = 'rejected';

    /** @var list<string> */
    public const STATUSES = [
        self::STATUS_APPLIED, self::STATUS_SCREENING, self::STATUS_INTERVIEW,
        self::STATUS_OFFER, self::STATUS_HIRED, self::STATUS_REJECTED,
    ];

    /** @var array<string, list<string>> */
    public const TRANSITIONS = [
        self::STATUS_APPLIED => [self::STATUS_SCREENING, self::STATUS_REJECTED],
        self::STATUS_SCREENING => [self::STATUS_INTERVIEW, self::STATUS_REJECTED],
        self::STATUS_INTERVIEW => [self::STATUS_OFFER, self::STATUS_REJECTED],
        self::STATUS_OFFER => [self::STATUS_HIRED, self::STATUS_REJECTED],
        self::STATUS_HIRED => [],
        self::STATUS_REJECTED => [],
    ];

    protected $fillable = [
        'school_id', 'job_opening_id', 'candidate_name', 'email', 'phone',
        'status', 'applied_at', 'reviewed_by', 'notes',
    ];

    protected function casts(): array
    {
        return ['applied_at' => 'date'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function jobOpening(): BelongsTo
    {
        return $this->belongsTo(JobOpening::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function onboardings(): HasMany
    {
        return $this->hasMany(EmployeeOnboarding::class);
    }
}
