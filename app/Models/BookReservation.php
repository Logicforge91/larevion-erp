<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class BookReservation extends Model
{
    use HasFactory;

    public const STATUS_WAITING = 'waiting';

    public const STATUS_FULFILLED = 'fulfilled';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'school_id', 'book_id', 'borrower_type', 'borrower_id', 'borrower_name',
        'reserved_at', 'expires_at', 'status', 'fulfilled_copy_id', 'fulfilled_loan_id', 'notes',
    ];

    protected function casts(): array
    {
        return ['reserved_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function fulfilledCopy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'fulfilled_copy_id');
    }

    public function fulfilledLoan(): BelongsTo
    {
        return $this->belongsTo(BookLoan::class, 'fulfilled_loan_id');
    }
}
