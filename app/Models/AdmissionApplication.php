<?php

namespace App\Models;

use App\Models\Scopes\TenantScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[ScopedBy([TenantScope::class])]
class AdmissionApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_id', 'branch_id', 'academic_year_id', 'application_number', 'first_name', 'last_name',
        'date_of_birth', 'gender', 'class_name', 'guardian_name', 'guardian_phone', 'guardian_email',
        'status', 'payment_status', 'submitted_at', 'cancelled_at', 'documents', 'metadata', 'form_data', 'guardian_user_id',
        'admission_fee_amount', 'admission_fee_paid', 'admission_fee_refunded', 'student_id', 'required_document_types',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'submitted_at' => 'datetime', 'cancelled_at' => 'datetime', 'documents' => 'array', 'metadata' => 'array', 'form_data' => 'array', 'required_document_types' => 'array', 'admission_fee_amount' => 'decimal:2', 'admission_fee_paid' => 'decimal:2', 'admission_fee_refunded' => 'decimal:2'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function guardianUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_user_id');
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(ApplicationGuardian::class);
    }

    public function applicationDocuments(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(AdmissionAssessment::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(AdmissionApproval::class);
    }

    public function waitingListEntry(): HasOne
    {
        return $this->hasOne(AdmissionWaitingList::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(AdmissionStatusHistory::class);
    }

    public function feeTransactions(): HasMany
    {
        return $this->hasMany(AdmissionFeeTransaction::class);
    }
}
