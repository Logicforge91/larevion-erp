<?php

namespace App\Support;

use App\Models\School;
use Illuminate\Support\Facades\Auth;

final class SchoolWorkspace
{
    public function current(): School
    {
        $school = Auth::user()?->school;

        if ($school) {
            return $school->loadCount(['branches', 'students']);
        }

        return new School([
            'name' => 'Northbridge Academy',
            'branches_count' => 3,
            'students_count' => 1240,
            'staff_count' => 86,
        ]);
    }
}
