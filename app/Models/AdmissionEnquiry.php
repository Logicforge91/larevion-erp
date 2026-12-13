<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class AdmissionEnquiry extends Model
{
    use HasFactory;

    public const STATUS_NEW = 'new';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_VISITED = 'visited';

    public const STATUS_APPLIED = 'applied';

    public const STATUS_CONVERTED = 'converted';

    public const STATUS_LOST = 'lost';

    public const STATUS_CLOSED = 'closed';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_NEW, self::STATUS_CONTACTED, self::STATUS_VISITED, self::STATUS_APPLIED, self::STATUS_CONVERTED, self::STATUS_LOST, self::STATUS_CLOSED];

    protected $fillable = [
        'school_id', 'branch_id', 'name', 'guardian_name', 'contact', 'class_name',
        'source', 'follow_up_at', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return ['follow_up_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}
