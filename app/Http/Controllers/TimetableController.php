<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SchoolAdminNavigation;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function __construct(private readonly SchoolAdminNavigation $navigation)
    {
    }

    public function index(): View
    {
        return $this->render();
    }

    public function class(): View
    {
        return $this->render();
    }

    private function render(): View
    {
        return view('timetable.index', [
            'school' => new School([
                'name' => 'Northbridge Academy',
                'branches_count' => 3,
                'students_count' => 1240,
                'staff_count' => 86,
            ]),
            'screen' => 'class',
            'activeSidebarKey' => 'timetable',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
            'timeSlots' => [
                ['time' => '9:00', 'period' => 'Period 1', 'lessons' => [
                    ['subject' => 'Math', 'fullSubject' => 'Mathematics', 'teacher' => 'Ms. Anjali Fernando', 'room' => 'Room B-204', 'color' => 'indigo'],
                    ['subject' => 'English', 'fullSubject' => 'English Language', 'teacher' => 'Mrs. Maya Silva', 'room' => 'Room B-204', 'color' => 'blue'],
                    ['subject' => 'Science', 'fullSubject' => 'Science', 'teacher' => 'Ms. Priyanka Perera', 'room' => 'Science Lab', 'color' => 'green'],
                    ['subject' => 'Math', 'fullSubject' => 'Mathematics', 'teacher' => 'Ms. Anjali Fernando', 'room' => 'Room B-204', 'color' => 'indigo'],
                    ['subject' => 'English', 'fullSubject' => 'English Language', 'teacher' => 'Mrs. Maya Silva', 'room' => 'Room B-204', 'color' => 'blue'],
                ]],
                ['time' => '10:00', 'period' => 'Period 2', 'lessons' => [
                    ['subject' => 'Science', 'fullSubject' => 'Science', 'teacher' => 'Ms. Priyanka Perera', 'room' => 'Science Lab', 'color' => 'green'],
                    ['subject' => 'Math', 'fullSubject' => 'Mathematics', 'teacher' => 'Ms. Anjali Fernando', 'room' => 'Room B-204', 'color' => 'indigo'],
                    ['subject' => 'English', 'fullSubject' => 'English Language', 'teacher' => 'Mrs. Maya Silva', 'room' => 'Room B-204', 'color' => 'blue'],
                    ['subject' => 'Social', 'fullSubject' => 'Social Studies', 'teacher' => 'Mr. Ruwan Jayasuriya', 'room' => 'Room B-204', 'color' => 'orange'],
                    ['subject' => 'Math', 'fullSubject' => 'Mathematics', 'teacher' => 'Ms. Anjali Fernando', 'room' => 'Room B-204', 'color' => 'indigo'],
                ]],
                ['time' => '11:00', 'period' => 'Period 3', 'lessons' => [
                    ['subject' => 'English', 'fullSubject' => 'English Language', 'teacher' => 'Mrs. Maya Silva', 'room' => 'Room B-204', 'color' => 'blue'],
                    ['subject' => 'Science', 'fullSubject' => 'Science', 'teacher' => 'Ms. Priyanka Perera', 'room' => 'Science Lab', 'color' => 'green'],
                    ['subject' => 'Math', 'fullSubject' => 'Mathematics', 'teacher' => 'Ms. Anjali Fernando', 'room' => 'Room B-204', 'color' => 'indigo', 'conflict' => true],
                    ['subject' => 'English', 'fullSubject' => 'English Language', 'teacher' => 'Mrs. Maya Silva', 'room' => 'Room B-204', 'color' => 'blue'],
                    ['subject' => 'Science', 'fullSubject' => 'Science', 'teacher' => 'Ms. Priyanka Perera', 'room' => 'Science Lab', 'color' => 'green'],
                ]],
                ['time' => '12:00', 'period' => 'Break', 'lessons' => [
                    ['subject' => 'Lunch', 'fullSubject' => 'Lunch break', 'teacher' => '', 'room' => 'Cafeteria', 'color' => 'lunch', 'break' => true],
                    ['subject' => 'Lunch', 'fullSubject' => 'Lunch break', 'teacher' => '', 'room' => 'Cafeteria', 'color' => 'lunch', 'break' => true],
                    ['subject' => 'Lunch', 'fullSubject' => 'Lunch break', 'teacher' => '', 'room' => 'Cafeteria', 'color' => 'lunch', 'break' => true],
                    ['subject' => 'Lunch', 'fullSubject' => 'Lunch break', 'teacher' => '', 'room' => 'Cafeteria', 'color' => 'lunch', 'break' => true],
                    ['subject' => 'Lunch', 'fullSubject' => 'Lunch break', 'teacher' => '', 'room' => 'Cafeteria', 'color' => 'lunch', 'break' => true],
                ]],
                ['time' => '1:00', 'period' => 'Period 4', 'lessons' => [
                    ['subject' => 'Social', 'fullSubject' => 'Social Studies', 'teacher' => 'Mr. Ruwan Jayasuriya', 'room' => 'Room B-204', 'color' => 'orange'],
                    ['subject' => 'Computer', 'fullSubject' => 'Computer Science', 'teacher' => 'Mr. Alex Silva', 'room' => 'Computer Lab', 'color' => 'purple'],
                    ['subject' => 'Social', 'fullSubject' => 'Social Studies', 'teacher' => 'Mr. Ruwan Jayasuriya', 'room' => 'Room B-204', 'color' => 'orange'],
                    ['subject' => 'Science', 'fullSubject' => 'Science', 'teacher' => 'Ms. Priyanka Perera', 'room' => 'Science Lab', 'color' => 'green'],
                    ['subject' => 'Computer', 'fullSubject' => 'Computer Science', 'teacher' => 'Mr. Alex Silva', 'room' => 'Computer Lab', 'color' => 'purple', 'conflict' => true],
                ]],
                ['time' => '2:00', 'period' => 'Period 5', 'lessons' => [
                    ['subject' => 'Computer', 'fullSubject' => 'Computer Science', 'teacher' => 'Mr. Alex Silva', 'room' => 'Computer Lab', 'color' => 'purple'],
                    ['subject' => 'Sports', 'fullSubject' => 'Physical Education', 'teacher' => 'Mr. Ruwan Dias', 'room' => 'Sports Ground', 'color' => 'teal'],
                    ['subject' => 'Library', 'fullSubject' => 'Library Studies', 'teacher' => 'Ms. Nadeesha Silva', 'room' => 'Library', 'color' => 'pink'],
                    ['subject' => 'Art', 'fullSubject' => 'Visual Arts', 'teacher' => 'Ms. Hana Malik', 'room' => 'Art Studio', 'color' => 'rose'],
                    ['subject' => 'Sports', 'fullSubject' => 'Physical Education', 'teacher' => 'Mr. Ruwan Dias', 'room' => 'Sports Ground', 'color' => 'teal'],
                ]],
            ],
            'teacherAvailability' => [
                ['name' => 'Ms. Anjali Fernando', 'initials' => 'AF', 'availability' => '32 / 35', 'rate' => '91%', 'tone' => 'good'],
                ['name' => 'Mrs. Maya Silva', 'initials' => 'MS', 'availability' => '35 / 35', 'rate' => '100%', 'tone' => 'good'],
                ['name' => 'Ms. Priyanka Perera', 'initials' => 'PP', 'availability' => '34 / 35', 'rate' => '97%', 'tone' => 'good'],
                ['name' => 'Mr. Alex Silva', 'initials' => 'AS', 'availability' => '28 / 35', 'rate' => '80%', 'tone' => 'watch'],
            ],
            'classrooms' => [
                ['name' => 'Room B-204', 'type' => 'Standard classroom', 'capacity' => '32 seats', 'status' => 'Selected', 'tone' => 'selected'],
                ['name' => 'Science Lab', 'type' => 'Laboratory', 'capacity' => '28 seats', 'status' => 'Available', 'tone' => 'available'],
                ['name' => 'Computer Lab', 'type' => 'Specialist room', 'capacity' => '30 seats', 'status' => 'Conflict at 1:00', 'tone' => 'conflict'],
                ['name' => 'Sports Ground', 'type' => 'Outdoor facility', 'capacity' => '60 students', 'status' => 'Available', 'tone' => 'available'],
            ],
            'conflicts' => [
                ['time' => 'Wed · 11:00', 'title' => 'Teacher availability conflict', 'copy' => 'Ms. Anjali Fernando is unavailable during this period.', 'tone' => 'warning'],
                ['time' => 'Fri · 1:00', 'title' => 'Classroom conflict', 'copy' => 'Computer Lab is already assigned to Grade 11.', 'tone' => 'danger'],
            ],
        ]);
    }
}
