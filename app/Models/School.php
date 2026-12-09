<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class School extends Model
{
    protected $fillable = [
        'name',
        'tenant_id',
        'slug',
        'logo_path',
        'address',
        'phone',
        'email',
        'timezone',
        'currency',
        'status',
        'branches_count',
        'students_count',
        'staff_count',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function academicClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function admissionApplications(): HasMany
    {
        return $this->hasMany(AdmissionApplication::class);
    }

    public function applicationGuardians(): HasMany
    {
        return $this->hasMany(ApplicationGuardian::class);
    }

    public function applicationDocuments(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function admissionAssessments(): HasMany
    {
        return $this->hasMany(AdmissionAssessment::class);
    }

    public function admissionWaitingLists(): HasMany
    {
        return $this->hasMany(AdmissionWaitingList::class);
    }

    public function admissionEnquiries(): HasMany
    {
        return $this->hasMany(AdmissionEnquiry::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function feeInvoices(): HasMany
    {
        return $this->hasMany(FeeInvoice::class);
    }

    public function marketplaceOrders(): HasMany
    {
        return $this->hasMany(MarketplaceOrder::class);
    }

    public function settings(): HasMany
    {
        return $this->hasMany(SchoolSetting::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(SchoolContact::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SchoolDocument::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(SchoolApproval::class);
    }

    public function branding(): HasOne
    {
        return $this->hasOne(SchoolBranding::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
