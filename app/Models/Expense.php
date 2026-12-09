<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[ScopedBy([TenantScope::class])]
class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasFactory;

    protected $fillable = ['school_id', 'branch_id', 'expense_category_id', 'journal_entry_id', 'expense_number', 'vendor_name', 'description', 'amount_minor', 'currency', 'expense_date', 'status', 'attachments', 'created_by', 'approved_by', 'approved_at'];

    protected function casts(): array
    {
        return ['amount_minor' => 'integer', 'expense_date' => 'date', 'attachments' => 'array', 'approved_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function journalEntry(): BelongsTo
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
