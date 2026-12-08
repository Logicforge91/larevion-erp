<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class FeeInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'branch_id', 'academic_year_id', 'student_id', 'invoice_number', 'due_date',
        'subtotal', 'discount', 'total', 'amount_paid', 'status', 'items',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2',
            'total' => 'decimal:2', 'amount_paid' => 'decimal:2', 'items' => 'array',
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

    public function transactions(): HasMany
    {
        return $this->hasMany(FeeTransaction::class);
    }
}
