<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class CorrespondenceRecord extends Model
{
    use HasFactory;

    public const DIRECTION_INBOUND = 'inbound';

    public const DIRECTION_OUTBOUND = 'outbound';

    /** @var list<string> */
    public const DIRECTIONS = [self::DIRECTION_INBOUND, self::DIRECTION_OUTBOUND];

    /** @var list<string> */
    public const CHANNELS = ['letter', 'email', 'phone', 'meeting', 'other'];

    public const STATUS_FILED = 'filed';

    public const STATUS_ACTION_REQUIRED = 'action_required';

    public const STATUS_CLOSED = 'closed';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_FILED, self::STATUS_ACTION_REQUIRED, self::STATUS_CLOSED];

    protected $fillable = [
        'school_id', 'reference_number', 'direction', 'subject', 'summary',
        'correspondent_name', 'contact', 'channel', 'correspondent_date', 'status', 'notes', 'filed_by',
    ];

    protected function casts(): array
    {
        return ['correspondent_date' => 'date'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function filer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'filed_by');
    }
}
