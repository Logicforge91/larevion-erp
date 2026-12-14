<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

#[ScopedBy([TenantScope::class])]
class BookLoan extends Model
{
    use HasFactory;

    public const STATUS_ISSUED = 'issued';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUS_LOST = 'lost';

    /** @var list<string> */
    public const ACTIVE_STATUSES = [self::STATUS_ISSUED, self::STATUS_OVERDUE];

    /** @var list<string> */
    public const STATUSES = [self::STATUS_ISSUED, self::STATUS_RETURNED, self::STATUS_OVERDUE, self::STATUS_LOST];

    public const BORROWER_STUDENT = 'student';

    public const BORROWER_USER = 'user';

    protected $fillable = [
        'school_id', 'book_copy_id', 'borrower_type', 'borrower_id', 'borrower_name',
        'issued_by', 'issued_at', 'due_at', 'returned_at', 'returned_by',
        'status', 'fine_amount', 'fine_paid_amount', 'fine_waived', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'due_at' => 'datetime',
            'returned_at' => 'datetime',
            'fine_amount' => 'decimal:2',
            'fine_paid_amount' => 'decimal:2',
            'fine_waived' => 'boolean',
        ];
    }

    protected $appends = ['fine_outstanding'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function book(): HasOneThrough
    {
        return $this->hasOneThrough(Book::class, BookCopy::class, 'id', 'id', 'book_copy_id', 'book_id');
    }

    public function borrowerStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'borrower_id');
    }

    public function borrowerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }

    public function isOverdue(): bool
    {
        return $this->isActive() && $this->due_at !== null && $this->due_at->isPast();
    }

    public function getFineOutstandingAttribute(): string
    {
        if ($this->fine_waived) {
            return '0.00';
        }

        return number_format(max(0.0, (float) $this->fine_amount - (float) $this->fine_paid_amount), 2, '.', '');
    }
}
