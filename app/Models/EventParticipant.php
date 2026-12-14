<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class EventParticipant extends Model
{
    use HasFactory;

    public const TYPE_STUDENT = 'student';

    public const TYPE_USER = 'user';

    /** @var list<string> */
    public const TYPES = [self::TYPE_STUDENT, self::TYPE_USER];

    public const STATUS_INVITED = 'invited';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_ATTENDED = 'attended';

    public const STATUS_ABSENT = 'absent';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_INVITED, self::STATUS_CONFIRMED, self::STATUS_ATTENDED, self::STATUS_ABSENT, self::STATUS_CANCELLED];

    /** @var list<string> */
    public const ROLES = ['attendee', 'organizer', 'volunteer', 'performer', 'speaker'];

    protected $fillable = [
        'school_id', 'school_event_id', 'participant_type', 'student_id', 'user_id',
        'role', 'status', 'notes', 'created_by',
    ];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(SchoolEvent::class, 'school_event_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function label(): string
    {
        return $this->participant_type === self::TYPE_STUDENT ? ($this->student?->full_name ?? 'Student') : ($this->user?->name ?? 'Participant');
    }
}
