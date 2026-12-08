<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SchoolAdminNavigation;
use Illuminate\View\View;

class SchoolAdminController extends Controller
{
    public function __construct(private readonly SchoolAdminNavigation $navigation)
    {
    }

    public function index(): View
    {
        $school = new School([
            'name' => 'Northbridge Academy',
            'branches_count' => 3,
            'students_count' => 1240,
            'staff_count' => 86,
        ]);

        return view('school-admin.index', [
            'school' => $school,
            'activeSidebarKey' => 'dashboard',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'metrics' => [
                ['icon' => 'student', 'tone' => 'blue', 'value' => '1,240', 'label' => 'Total students'],
                ['icon' => 'check', 'tone' => 'green', 'value' => '94.6%', 'label' => 'Today’s attendance'],
                ['icon' => 'users', 'tone' => 'purple', 'value' => '86', 'label' => 'Staff members'],
                ['icon' => 'report', 'tone' => 'orange', 'value' => '32', 'label' => 'Open applications'],
            ],
        ]);
    }
}
