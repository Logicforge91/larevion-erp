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
            Student::query()
                ->where('school_id', $school->getKey())
                ->whereKey($student->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $student = Student::query()
                ->where('school_id', $school->getKey())
                ->whereKey($student->getKey())
                ->firstOrFail();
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

            return StudentGuardian::query()->updateOrCreate(
                ['school_id' => $school->getKey(), 'student_id' => $student->getKey(), 'guardian_id' => $guardian->getKey()],
                collect($data)->only(['relationship', 'is_primary', 'authorized_for_portal', 'receives_academic_notices', 'receives_financial_notices'])->all() + ['school_id' => $school->id],
            )->load('guardian');
        });
    }

    public function update(School $school, Student $student, StudentGuardian $link, array $data): StudentGuardian
    {
        return DB::transaction(function () use ($school, $student, $link, $data): StudentGuardian {
            Student::query()
                ->where('school_id', $school->getKey())
                ->whereKey($student->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $student = Student::query()
                ->where('school_id', $school->getKey())
                ->whereKey($student->getKey())
                ->firstOrFail();
            $link = StudentGuardian::query()
                ->where('student_id', $student->getKey())
                ->whereKey($link->getKey())
                ->with('guardian')
                ->firstOrFail();

            $guardian = $link->getRelationValue('guardian');
            abort_unless(! ($data['authorized_for_portal'] ?? false) || ($guardian instanceof Guardian && filled($guardian->getAttribute('user_id'))), 422, 'A guardian must have a verified school user account before portal access is enabled.');

            if (! empty($data['is_primary'])) {
                $student->guardians()->where('id', '!=', $link->getKey())->where('is_primary', true)->update(['is_primary' => false]);
            }

            abort_unless($guardian instanceof Guardian, 404, 'Guardian record not found.');
            $guardian->update([
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'national_id' => $data['national_id'] ?? $guardian->getAttribute('national_id'),
            ]);
            $link->update(collect($data)->only(['relationship', 'is_primary', 'authorized_for_portal', 'receives_academic_notices', 'receives_financial_notices'])->all());

            return $link->fresh('guardian');
        });
    }

    /**
     * Return the students a parent may access through verified guardian links.
     */
    public function accessibleStudents(School $school, User $user): Builder
    {
        $query = Student::query()->where('school_id', $school->getKey());

        if ($user->role !== 'parent' || (int) $user->school_id !== (int) $school->getKey()) {
            return $query->whereKey([]);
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
        return Student::query()
            ->where('school_id', $school->getKey())
            ->whereKey($student->getKey())
            ->firstOrFail()
            ->guardians()
            ->with('guardian')
            ->get();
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
            ->where('id', '!=', $student->getKey())
            ->whereHas('guardians', fn ($query) => $query->whereIn('guardian_id', $guardianIds))
            ->when($viewer?->role === 'parent', fn ($query) => $query->whereHas('guardians', fn ($guardianQuery) => $guardianQuery->where('authorized_for_portal', true)->whereHas('guardian', fn ($userQuery) => $userQuery->where('user_id', $viewer->getKey()))))
            ->get(['id', 'admission_number', 'first_name', 'last_name', 'class_name', 'section', 'status']);
    }
}
