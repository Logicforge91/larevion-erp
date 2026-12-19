<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Scopes\TenantScope;
use App\Notifications\PasswordResetNotification;
use App\Notifications\VerifyEmailNotification;
use App\Support\TenantContext;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'username', 'password', 'school_id', 'department_id', 'designation_id', 'role', 'is_active', 'last_login_at'])]
#[ScopedBy([TenantScope::class])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'mfa_secret' => 'encrypted',
            'mfa_enabled' => 'boolean',
            'preferences' => 'array',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function vendor(): HasOne
    {
        return $this->hasOne(Vendor::class);
    }

    public function tenantMemberships(): HasMany
    {
        return $this->hasMany(TenantMembership::class);
    }

    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    public function notificationDeliveryLogs(): HasMany
    {
        return $this->hasMany(NotificationDeliveryLog::class);
    }

    /**
     * Return only notifications belonging to the active tenant.
     *
     * The relation also supplies the tenant when a notification is created,
     * including notifications sent through Laravel's database channel.
     * Tenant-less notifications are visible only when no tenant is active.
     *
     * @return MorphMany<DatabaseNotification, $this>
     */
    public function notifications(): MorphMany
    {
        $tenantId = app(TenantContext::class)->id();
        $notifications = $this->morphMany(Notification::class, 'notifiable');

        if ($tenantId === null) {
            return $notifications->whereNull('tenant_id')->latest();
        }

        return $notifications
            ->where('tenant_id', $tenantId)
            ->withAttributes(['tenant_id' => $tenantId])
            ->latest();
    }

    public function roleAssignments(): HasMany
    {
        return $this->hasMany(UserRole::class);
    }

    public function permissionOverrides(): HasMany
    {
        return $this->hasMany(UserPermission::class);
    }

    public function timetableEntries(): HasMany
    {
        return $this->hasMany(TimetableEntry::class, 'teacher_id');
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function teacherAvailabilities(): HasMany
    {
        return $this->hasMany(TeacherAvailability::class, 'teacher_id');
    }

    public function teacherProfile(): HasOne
    {
        return $this->hasOne(TeacherProfile::class, 'teacher_id');
    }

    public function certifications(): HasMany
    {
        return $this->hasMany(EmployeeCertification::class);
    }

    public function onboardings(): HasMany
    {
        return $this->hasMany(EmployeeOnboarding::class);
    }

    public function offboardings(): HasMany
    {
        return $this->hasMany(EmployeeOffboarding::class);
    }

    public function leaveApplications(): HasMany
    {
        return $this->hasMany(LeaveApplication::class, 'employee_id');
    }

    public function teacherQualifications(): HasMany
    {
        return $this->hasMany(TeacherQualification::class, 'teacher_id');
    }

    public function employmentRecords(): HasMany
    {
        return $this->hasMany(TeacherEmploymentRecord::class, 'teacher_id');
    }

    public function subjectAllocations(): HasMany
    {
        return $this->hasMany(SubjectAllocation::class, 'teacher_id');
    }

    public function lessonPlans(): HasMany
    {
        return $this->hasMany(LessonPlan::class, 'teacher_id');
    }

    public function studyMaterials(): HasMany
    {
        return $this->hasMany(StudyMaterial::class, 'teacher_id');
    }

    public function assignedSubstitutions(): HasMany
    {
        return $this->hasMany(TeacherSubstitution::class, 'substitute_teacher_id');
    }

    /**
     * Password-reset mail goes through the `notifications` queue instead
     * of the synchronous framework notification.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token)
    {
        $this->notify(new PasswordResetNotification($token));
    }

    /**
     * Email-verification mail goes through the `notifications` queue
     * instead of the synchronous framework notification.
     */
    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification);
    }
}
