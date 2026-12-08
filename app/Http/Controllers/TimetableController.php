<?php

namespace App\Http\Controllers;

use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly SchoolWorkspace $workspace,
    ) {
    }

    public function index(): View { return $this->render(); }

    public function class(): View { return $this->render(); }

    public function teacher(): View { return $this->render('teacher'); }

    public function substitution(): View { return $this->render('substitution'); }

    private function render(string $screen = 'class'): View
    {
        $school = $this->workspace->current();
        $academicYear = $school->exists ? ($school->academicYears()->where('is_current', true)->value('name') ?: 'No academic year configured') : 'No academic year configured';

        return view('timetable.index', [
            'school' => $school, 'screen' => $screen, 'activeSidebarKey' => 'timetable',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'academicYear' => $academicYear,
            'academicYearOptions' => $school->exists ? $school->academicYears()->orderByDesc('starts_on')->pluck('name')->all() : [],
            'classOptions' => $school->exists ? $school->academicClasses()->orderBy('name')->pluck('name')->all() : [],
            'sectionOptions' => $school->exists ? $school->academicClasses()->with('sections:id,academic_class_id,name')->get()->flatMap->sections->pluck('name')->unique()->values()->all() : [],
            'days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'], 'timeSlots' => [], 'teacherAvailability' => [], 'classrooms' => [], 'conflicts' => [],
            'weekLabel' => now()->startOfWeek()->format('d M').' – '.now()->endOfWeek()->format('d M Y'),
        ]);
    }
}
