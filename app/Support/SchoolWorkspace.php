<?php

namespace App\Support;

use App\Models\School;
use Illuminate\Support\Facades\Auth;
use Throwable;

final class SchoolWorkspace
{
    public function current(): School
    {
        $user = Auth::user();
        $requestedSchoolId = request()->integer('school_id');

        if ($requestedSchoolId && $user && ($user->role === 'super_admin' || (int) $user->school_id === $requestedSchoolId)) {
            try {
                $selectedSchool = School::query()->find($requestedSchoolId);

                if ($selectedSchool) {
                    return $selectedSchool->loadCount(['branches', 'students']);
                }
            } catch (Throwable) {
                // Fall back to the authenticated or first available school.
            }
        }

        $school = $user?->school;

        if ($school) {
            return $school->loadCount(['branches', 'students']);
        }

        try {
            $school = School::query()->first();

            if ($school) {
                return $school->loadCount(['branches', 'students']);
            }
        } catch (Throwable) {
            // Public/demo routes remain renderable while the database is offline.
        }

        return new School([
            'name' => 'School workspace',
            'branches_count' => 0,
            'students_count' => 0,
            'staff_count' => 0,
        ]);
    }
}
