<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SchoolAdminNavigation;
use Illuminate\View\View;

class AcademicController extends Controller
{
    public function __construct(private readonly SchoolAdminNavigation $navigation)
    {
    }

    public function index(): View
    {
        return $this->render('academic-year');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    private function render(string $screen): View
    {
        $school = new School([
            'name' => 'Northbridge Academy',
            'branches_count' => 3,
            'students_count' => 1240,
            'staff_count' => 86,
        ]);

        return view('academic.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'academics',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'years' => [
                ['name' => '2026 / 27', 'start' => '01 Jan 2026', 'end' => '31 Dec 2026', 'terms' => '3 terms', 'status' => 'Current', 'tone' => 'active'],
                ['name' => '2025 / 26', 'start' => '01 Jan 2025', 'end' => '31 Dec 2025', 'terms' => '3 terms', 'status' => 'Completed', 'tone' => 'information'],
                ['name' => '2024 / 25', 'start' => '01 Jan 2024', 'end' => '31 Dec 2024', 'terms' => '3 terms', 'status' => 'Archived', 'tone' => 'inactive'],
            ],
            'terms' => [
                ['name' => 'Term 1', 'year' => '2026 / 27', 'start' => '01 Jan 2026', 'end' => '31 Mar 2026', 'status' => 'Completed', 'tone' => 'information'],
                ['name' => 'Term 2', 'year' => '2026 / 27', 'start' => '01 Apr 2026', 'end' => '30 Jun 2026', 'status' => 'Completed', 'tone' => 'information'],
                ['name' => 'Term 3', 'year' => '2026 / 27', 'start' => '01 Jul 2026', 'end' => '31 Dec 2026', 'status' => 'Active', 'tone' => 'active'],
                ['name' => 'Term 1', 'year' => '2025 / 26', 'start' => '01 Jan 2025', 'end' => '31 Mar 2025', 'status' => 'Closed', 'tone' => 'inactive'],
            ],
            'classes' => [
                ['name' => 'Grade 8', 'code' => 'G08', 'sections' => '2', 'capacity' => '60', 'enrolled' => '54', 'teacher' => 'Ms. Priyanka Perera', 'status' => 'Active', 'tone' => 'active'],
                ['name' => 'Grade 9', 'code' => 'G09', 'sections' => '2', 'capacity' => '60', 'enrolled' => '57', 'teacher' => 'Mr. Daniel Silva', 'status' => 'Active', 'tone' => 'active'],
                ['name' => 'Grade 10', 'code' => 'G10', 'sections' => '2', 'capacity' => '60', 'enrolled' => '58', 'teacher' => 'Ms. Anjali Fernando', 'status' => 'Active', 'tone' => 'active'],
                ['name' => 'Grade 11', 'code' => 'G11', 'sections' => '3', 'capacity' => '90', 'enrolled' => '82', 'teacher' => 'Mr. Ruwan Jayasuriya', 'status' => 'Active', 'tone' => 'active'],
                ['name' => 'Grade 12', 'code' => 'G12', 'sections' => '2', 'capacity' => '60', 'enrolled' => '48', 'teacher' => 'Ms. Nadeesha Silva', 'status' => 'Active', 'tone' => 'active'],
            ],
            'sections' => [
                ['name' => '10-A', 'class' => 'Grade 10', 'students' => '30 / 30', 'teacher' => 'Ms. Anjali Fernando', 'room' => 'B-204', 'status' => 'Full', 'tone' => 'warning'],
                ['name' => '10-B', 'class' => 'Grade 10', 'students' => '28 / 30', 'teacher' => 'Mr. Daniel Silva', 'room' => 'B-205', 'status' => '2 places', 'tone' => 'active'],
                ['name' => '9-A', 'class' => 'Grade 9', 'students' => '29 / 30', 'teacher' => 'Ms. Priyanka Perera', 'room' => 'B-103', 'status' => '1 place', 'tone' => 'active'],
                ['name' => '9-B', 'class' => 'Grade 9', 'students' => '28 / 30', 'teacher' => 'Mrs. Maya Silva', 'room' => 'B-104', 'status' => '2 places', 'tone' => 'active'],
                ['name' => '8-A', 'class' => 'Grade 8', 'students' => '27 / 30', 'teacher' => 'Mr. Ruwan Dias', 'room' => 'A-201', 'status' => '3 places', 'tone' => 'active'],
            ],
            'subjects' => [
                ['code' => 'MAT-10', 'name' => 'Mathematics', 'type' => 'Core', 'marks' => '100', 'classes' => 'Grades 8–12', 'status' => 'Active', 'tone' => 'active'],
                ['code' => 'SCI-10', 'name' => 'Science', 'type' => 'Core', 'marks' => '100', 'classes' => 'Grades 8–10', 'status' => 'Active', 'tone' => 'active'],
                ['code' => 'ENG-10', 'name' => 'English Language', 'type' => 'Core', 'marks' => '100', 'classes' => 'Grades 8–12', 'status' => 'Active', 'tone' => 'active'],
                ['code' => 'HIS-10', 'name' => 'History', 'type' => 'Core', 'marks' => '100', 'classes' => 'Grades 8–11', 'status' => 'Active', 'tone' => 'active'],
                ['code' => 'ICT-10', 'name' => 'Information Technology', 'type' => 'Elective', 'marks' => '100', 'classes' => 'Grades 10–12', 'status' => 'Active', 'tone' => 'active'],
                ['code' => 'ART-10', 'name' => 'Visual Arts', 'type' => 'Elective', 'marks' => '100', 'classes' => 'Grades 8–11', 'status' => 'Draft', 'tone' => 'pending'],
            ],
            'allocations' => [
                ['class' => '10-A', 'subject' => 'Mathematics', 'code' => 'MAT-10', 'teacher' => 'Ms. Anjali Fernando', 'periods' => '5 / week', 'status' => 'Allocated', 'tone' => 'approved'],
                ['class' => '10-A', 'subject' => 'Science', 'code' => 'SCI-10', 'teacher' => 'Ms. Priyanka Perera', 'periods' => '4 / week', 'status' => 'Allocated', 'tone' => 'approved'],
                ['class' => '10-B', 'subject' => 'English Language', 'code' => 'ENG-10', 'teacher' => 'Mrs. Maya Silva', 'periods' => '4 / week', 'status' => 'Allocated', 'tone' => 'approved'],
                ['class' => '9-A', 'subject' => 'History', 'code' => 'HIS-10', 'teacher' => 'Mr. Ruwan Jayasuriya', 'periods' => '3 / week', 'status' => 'Allocated', 'tone' => 'approved'],
                ['class' => '11-A', 'subject' => 'Information Technology', 'code' => 'ICT-10', 'teacher' => 'Mr. Alex Silva', 'periods' => '4 / week', 'status' => 'Needs review', 'tone' => 'pending'],
            ],
            'curriculum' => [
                ['subject' => 'Mathematics', 'class' => 'Grade 10', 'units' => '12', 'completed' => '9', 'progress' => '75%', 'review' => '18 Oct 2026', 'teacher' => 'Ms. Anjali Fernando', 'tone' => 'blue'],
                ['subject' => 'Science', 'class' => 'Grade 10', 'units' => '10', 'completed' => '8', 'progress' => '80%', 'review' => '20 Oct 2026', 'teacher' => 'Ms. Priyanka Perera', 'tone' => 'green'],
                ['subject' => 'English Language', 'class' => 'Grade 10', 'units' => '8', 'completed' => '5', 'progress' => '63%', 'review' => '17 Oct 2026', 'teacher' => 'Mrs. Maya Silva', 'tone' => 'purple'],
                ['subject' => 'History', 'class' => 'Grade 10', 'units' => '9', 'completed' => '7', 'progress' => '78%', 'review' => '19 Oct 2026', 'teacher' => 'Mr. Ruwan Jayasuriya', 'tone' => 'orange'],
            ],
            'calendarEvents' => [
                ['date' => '04', 'month' => 'Nov', 'title' => 'Term 3 begins', 'type' => 'Academic', 'tone' => 'blue'],
                ['date' => '13', 'month' => 'Nov', 'title' => 'Deepavali holiday', 'type' => 'Holiday', 'tone' => 'orange'],
                ['date' => '21', 'month' => 'Nov', 'title' => 'Parent-teacher meeting', 'type' => 'Event', 'tone' => 'purple'],
                ['date' => '03', 'month' => 'Dec', 'title' => 'Sports day', 'type' => 'Event', 'tone' => 'green'],
                ['date' => '14', 'month' => 'Dec', 'title' => 'Term 3 assessments', 'type' => 'Examination', 'tone' => 'blue'],
            ],
            'promotionStudents' => [
                ['name' => 'Student A', 'admission' => 'ADM-001', 'class' => '10-A', 'attendance' => '94.8%', 'average' => '86%', 'eligible' => true],
                ['name' => 'Student B', 'admission' => 'ADM-002', 'class' => '10-B', 'attendance' => '91.2%', 'average' => '79%', 'eligible' => true],
                ['name' => 'Student C', 'admission' => 'ADM-003', 'class' => '10-A', 'attendance' => '88.4%', 'average' => '72%', 'eligible' => true],
                ['name' => 'Student D', 'admission' => 'ADM-004', 'class' => '10-A', 'attendance' => '76.5%', 'average' => '58%', 'eligible' => false],
                ['name' => 'Student E', 'admission' => 'ADM-005', 'class' => '10-B', 'attendance' => '96.1%', 'average' => '91%', 'eligible' => true],
            ],
        ]);
    }
}
