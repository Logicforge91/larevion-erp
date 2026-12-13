<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[ScopedBy([TenantScope::class])]
class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'title', 'author', 'isbn', 'publisher', 'edition',
        'published_year', 'category', 'shelf_location', 'description', 'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'published_year' => 'integer'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function availableCopies(): HasMany
    {
        return $this->copies()->where('status', BookCopy::STATUS_AVAILABLE);
    }

    public function loans(): HasManyThrough
    {
        return $this->hasManyThrough(BookLoan::class, BookCopy::class, 'book_id', 'book_copy_id', 'id', 'id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }
}
