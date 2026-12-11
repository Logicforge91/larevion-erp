<?php

namespace App\Services;

use App\Models\Guardian;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class GuardianService
{
    public function attach(School $school, Student $student, array $data): StudentGuardian
    {
        return DB::transaction(function () use ($school, $student, $data): StudentGuardian {
            $student = $school->students()->lockForUpdate()->findOrFail($student->id);
            abort_unless(! ($data['authorized_for_portal'] ?? false) || ! empty($data['user_id']), 422, 'A guardian must have a verified school user account before portal access is enabled.');
            $guardian = null;
            if (! empty($data['user_id'])) {
                $user = $school->users()->where('role', 'parent')->findOrFail($data['user_id']);
                $guardian = Guardian::query()->firstOrCreate(
                    ['school_id' => $school->id, 'user_id' => $user->id],
                    ['name' => $data['name'], 'email' => $data['email'] ?? $user->email, 'phone' => $data['phone'] ?? null],
                );
            } else {
                $guardian = Guardian::query()->create(['school_id' => $school->id, 'name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'] ?? null, 'national_id' => $data['national_id'] ?? null]);
            }
            if (! empty($data['is_primary'])) {
                $student->guardians()->where('is_primary', true)->update(['is_primary' => false]);
            }

            return $student->guardians()->updateOrCreate(
                ['guardian_id' => $guardian->id],
                collect($data)->only(['relationship', 'is_primary', 'authorized_for_portal', 'receives_academic_notices', 'receives_financial_notices'])->all() + ['school_id' => $school->id],
            )->load('guardian');
        });
    }

    /**
     * Return the students a parent may access through verified guardian links.
     */
    public function accessibleStudents(School $school, User $user): Builder
    {
        $query = $school->students()->getQuery();

        if ($user->role !== 'parent' || (int) $user->school_id !== (int) $school->getKey()) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('guardians', function (Builder $guardianLinkQuery) use ($school, $user): void {
            $guardianLinkQuery
                ->where('student_guardians.school_id', $school->getKey())
                ->where('student_guardians.authorized_for_portal', true)
                ->whereHas('guardian', function (Builder $guardianQuery) use ($school, $user): void {
                    $guardianQuery
                        ->where('guardians.school_id', $school->getKey())
                        ->where('guardians.user_id', $user->getKey())
                        ->whereHas('user', fn (Builder $userQuery): Builder => $userQuery
                            ->where('users.school_id', $school->getKey())
                            ->where('users.role', 'parent'));
                });
        });
    }

    public function canAccess(User $user, Student $student): bool
    {
        if ($user->role !== 'parent' || (int) $user->school_id !== (int) $student->school_id) {
            return false;
        }

        return $this->accessibleStudents(
            $student->school()->firstOrFail(),
            $user,
        )->whereKey($student->getKey())->exists();
    }

    public function forStudent(School $school, Student $student): mixed
    {
        return $school->students()->findOrFail($student->id)->guardians()->with('guardian')->get();
    }

    public function siblings(School $school, Student $student, ?User $viewer = null): mixed
    {
        if ($viewer?->role === 'parent') {
            return $this->accessibleStudents($school, $viewer)
                ->where('id', '!=', $student->getKey())
                ->get(['id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section', 'status']);
        }

        $guardianIds = $student->guardians()->pluck('guardian_id');
        if ($guardianIds->isEmpty()) {
            return collect();
        }

        return $school->students()
            ->where('id', '!=', $student->id)
            ->whereHas('guardians', fn ($query) => $query->whereIn('guardian_id', $guardianIds))
            ->when($viewer?->role === 'parent', fn ($query) => $query->whereHas('guardians', fn ($guardianQuery) => $guardianQuery->where('authorized_for_portal', true)->whereHas('guardian', fn ($userQuery) => $userQuery->where('user_id', $viewer->id))))
            ->get(['id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section', 'status']);
    }
}
