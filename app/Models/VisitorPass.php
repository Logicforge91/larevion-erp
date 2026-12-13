<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class VisitorPass extends Model
{
    use HasFactory;

    public const STATUS_EXPECTED = 'expected';

    public const STATUS_CHECKED_IN = 'checked_in';

    public const STATUS_CHECKED_OUT = 'checked_out';

    public const STATUS_CANCELLED = 'cancelled';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_EXPECTED, self::STATUS_CHECKED_IN, self::STATUS_CHECKED_OUT, self::STATUS_CANCELLED];

    protected $fillable = [
        'school_id', 'pass_number', 'visitor_name', 'contact', 'purpose',
        'host_user_id', 'student_id', 'expected_at', 'checked_in_at', 'checked_out_at',
        'status', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expected_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
