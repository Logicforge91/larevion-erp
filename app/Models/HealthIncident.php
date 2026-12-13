<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class HealthIncident extends Model
{
    use HasFactory;

    public const TYPE_STUDENT = 'student';

    public const TYPE_USER = 'user';

    /** @var list<string> */
    public const TYPES = [self::TYPE_STUDENT, self::TYPE_USER];

    public const STATUS_OPEN = 'open';

    public const STATUS_INVESTIGATING = 'investigating';

    public const STATUS_RESOLVED = 'resolved';

    public const STATUS_CLOSED = 'closed';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_OPEN, self::STATUS_INVESTIGATING, self::STATUS_RESOLVED, self::STATUS_CLOSED];

    /** @var list<string> */
    public const SEVERITIES = ['low', 'medium', 'high', 'critical'];

    protected $fillable = [
        'school_id', 'subject_type', 'student_id', 'user_id', 'incident_at', 'location',
        'description', 'severity', 'action_taken', 'status', 'resolution_notes',
        'resolved_at', 'reported_by', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'incident_at' => 'datetime',
            'resolved_at' => 'datetime',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
