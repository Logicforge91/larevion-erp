<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([TenantScope::class])]
class StudentFeeAssignment extends Model
{
    use HasFactory;

    protected $fillable = ['school_id', 'branch_id', 'academic_year_id', 'student_id', 'fee_structure_id', 'status', 'discount_amount', 'scholarship_amount', 'starts_on', 'ends_on', 'assigned_by', 'metadata'];

    protected function casts(): array
    {
        return ['discount_amount' => 'decimal:2', 'scholarship_amount' => 'decimal:2', 'starts_on' => 'date', 'ends_on' => 'date', 'metadata' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function structure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class, 'fee_structure_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(FeeInvoice::class, 'student_fee_assignment_id');
    }
}
