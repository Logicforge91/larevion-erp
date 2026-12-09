<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\BankReconciliationFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class BankReconciliation extends Model
{
    /** @use HasFactory<BankReconciliationFactory> */
    use HasFactory;

    protected $fillable = ['school_id', 'bank_account_id', 'statement_starts_on', 'statement_ends_on', 'opening_balance_minor', 'closing_balance_minor', 'matched_count', 'unmatched_amount_minor', 'status', 'created_by', 'completed_by', 'completed_at'];

    protected function casts(): array
    {
        return ['statement_starts_on' => 'date', 'statement_ends_on' => 'date', 'opening_balance_minor' => 'integer', 'closing_balance_minor' => 'integer', 'matched_count' => 'integer', 'unmatched_amount_minor' => 'integer', 'completed_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
