<?php

namespace App\Http\Controllers;

use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class SchoolAdminController extends Controller
{
    public function __construct(private readonly SchoolAdminNavigation $navigation, private readonly SchoolWorkspace $workspace)
    {
    }

    public function index(): View
    {
        return view('school-admin.index', [
            'school' => $this->workspace->current(),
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
