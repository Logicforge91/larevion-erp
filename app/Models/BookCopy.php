<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ScopedBy([TenantScope::class])]
class BookCopy extends Model
{
    use HasFactory;

    public const STATUS_AVAILABLE = 'available';

    public const STATUS_ISSUED = 'issued';

    public const STATUS_LOST = 'lost';

    public const STATUS_DAMAGED = 'damaged';

    public const STATUS_MAINTENANCE = 'maintenance';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_AVAILABLE, self::STATUS_ISSUED, self::STATUS_LOST, self::STATUS_DAMAGED, self::STATUS_MAINTENANCE];

    protected $fillable = [
        'school_id', 'book_id', 'accession_number', 'barcode', 'status', 'condition', 'purchased_on', 'price',
    ];

    protected function casts(): array
    {
        return ['purchased_on' => 'date', 'price' => 'decimal:2'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(BookLoan::class);
    }

    public function activeLoan(): HasOne
    {
        return $this->hasOne(BookLoan::class)->whereIn('status', [BookLoan::STATUS_ISSUED, BookLoan::STATUS_OVERDUE]);
    }
}
