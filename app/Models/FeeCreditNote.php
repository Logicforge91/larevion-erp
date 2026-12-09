<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class FeeCreditNote extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'fee_invoice_id', 'credit_note_number', 'amount', 'reason', 'status', 'issued_by', 'applied_at'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'applied_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(FeeInvoice::class, 'fee_invoice_id');
    }
}
