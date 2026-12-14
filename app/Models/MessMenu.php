<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class MessMenu extends Model
{
    use HasFactory;

    /** @var list<string> */
    public const MEAL_TYPES = ['breakfast', 'lunch', 'snacks', 'dinner'];

    protected $fillable = [
        'school_id', 'hostel_id', 'menu_date', 'meal_type', 'title', 'items', 'notes',
    ];

    protected function casts(): array
    {
        return ['menu_date' => 'date'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function hostel(): BelongsTo
    {
        return $this->belongsTo(Hostel::class);
    }
}
