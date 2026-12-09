<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\BankTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class BankTransaction extends Model
{
    /** @use HasFactory<BankTransactionFactory> */
    use HasFactory;

    protected $fillable = ['school_id', 'bank_account_id', 'bank_reconciliation_id', 'journal_entry_line_id', 'transaction_date', 'external_id', 'reference', 'description', 'amount_minor', 'direction', 'status', 'source', 'raw_payload'];

    protected function casts(): array
    {
        return ['transaction_date' => 'date', 'amount_minor' => 'integer', 'raw_payload' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function reconciliation(): BelongsTo
    {
        return $this->belongsTo(BankReconciliation::class, 'bank_reconciliation_id');
    }

    public function journalEntryLine(): BelongsTo
    {
        return $this->belongsTo(JournalEntryLine::class);
    }
}
