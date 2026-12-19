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
        'school_id', 'branch_id', 'academic_year_id', 'academic_term_id', 'student_id', 'fee_structure_id', 'student_fee_assignment_id',
        'invoice_number', 'idempotency_key', 'due_date', 'subtotal', 'discount', 'total', 'amount_paid', 'late_fee_amount', 'advance_adjustment_amount',
        'currency', 'status', 'issued_at', 'cancelled_at', 'cancelled_by', 'cancellation_reason', 'items',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date', 'subtotal' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2',
            'amount_paid' => 'decimal:2', 'late_fee_amount' => 'decimal:2', 'advance_adjustment_amount' => 'decimal:2',
            'issued_at' => 'datetime', 'cancelled_at' => 'datetime', 'items' => 'array',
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

    public function structure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class, 'fee_structure_id');
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(StudentFeeAssignment::class, 'student_fee_assignment_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(FeeTransaction::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'fee_invoice_id');
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'fee_invoice_id');
    }

    public function lineItems(): HasMany
    {
        return $this->hasMany(FeeInvoiceItem::class, 'fee_invoice_id');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(FeeAdjustment::class, 'fee_invoice_id');
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(FeeDiscount::class, 'fee_invoice_id');
    }

    public function penalties(): HasMany
    {
        return $this->hasMany(FeePenalty::class, 'fee_invoice_id');
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(FeeCreditNote::class, 'fee_invoice_id');
    }
}
