<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class FeeDiscount extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'student_id', 'fee_invoice_id', 'name', 'discount_type', 'value', 'amount', 'reason', 'status', 'approved_by', 'approved_at', 'created_by'];

    protected function casts(): array
    {
        return ['value' => 'decimal:2', 'amount' => 'decimal:2', 'approved_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }
}
