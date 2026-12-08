<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SchoolAdminNavigation;
use Illuminate\View\View;

class ExaminationController extends Controller
{
    public function __construct(private readonly SchoolAdminNavigation $navigation)
    {
    }

    public function index(): View
    {
        return $this->render('dashboard');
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

        return view('examination.index', [
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'examinations',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'upcomingExams' => [
                ['name' => 'Term 3 Mathematics', 'class' => 'Class 10 · A, B', 'date' => '14 Dec 2026', 'duration' => '2 hours', 'status' => 'Scheduled', 'tone' => 'information'],
                ['name' => 'Term 3 Science', 'class' => 'Class 10 · A, B', 'date' => '16 Dec 2026', 'duration' => '2 hours', 'status' => 'Scheduled', 'tone' => 'information'],
                ['name' => 'Term 3 English', 'class' => 'Class 9 · A, B', 'date' => '18 Dec 2026', 'duration' => '90 minutes', 'status' => 'Draft', 'tone' => 'pending'],
            ],
            'pendingMarks' => [
                ['exam' => 'Mid-year examination', 'subject' => 'Mathematics', 'classes' => '10-A, 10-B', 'pending' => '18 / 58', 'due' => 'Due today', 'tone' => 'warning'],
                ['exam' => 'Term 2 assessment', 'subject' => 'Science', 'classes' => '9-A', 'pending' => '0 / 29', 'due' => 'Complete', 'tone' => 'approved'],
                ['exam' => 'Term 2 assessment', 'subject' => 'English', 'classes' => '8-A, 8-B', 'pending' => '12 / 54', 'due' => '2 days left', 'tone' => 'pending'],
            ],
            'publishedResults' => [
                ['name' => 'Term 2 assessment', 'published' => '12 Sep 2026', 'classes' => 'Grades 8–12', 'students' => '1,240', 'status' => 'Published', 'tone' => 'approved'],
                ['name' => 'Mid-year examination', 'published' => '28 Jun 2026', 'classes' => 'Grades 10–12', 'students' => '486', 'status' => 'Published', 'tone' => 'approved'],
                ['name' => 'Term 1 assessment', 'published' => '08 Apr 2026', 'classes' => 'Grades 8–12', 'students' => '1,198', 'status' => 'Published', 'tone' => 'approved'],
            ],
            'exams' => [
                ['name' => 'Term 3 assessment', 'term' => 'Term 3 · 2026 / 27', 'classes' => 'Grades 8–12', 'date' => '14–22 Dec 2026', 'marks' => '68%', 'status' => 'In preparation', 'tone' => 'pending'],
                ['name' => 'Mid-year examination', 'term' => 'Term 2 · 2026 / 27', 'classes' => 'Grades 10–12', 'date' => '15–26 Jun 2026', 'marks' => '100%', 'status' => 'Published', 'tone' => 'approved'],
                ['name' => 'Term 2 assessment', 'term' => 'Term 2 · 2026 / 27', 'classes' => 'Grades 8–12', 'date' => '07–18 Sep 2026', 'marks' => '100%', 'status' => 'Published', 'tone' => 'approved'],
            ],
            'timetableRows' => [
                ['date' => '14 Dec 2026', 'day' => 'Monday', 'time' => '09:00–11:00', 'subject' => 'Mathematics', 'class' => '10-A, 10-B', 'room' => 'Main Hall', 'duration' => '2 hours', 'teacher' => 'Ms. Anjali Fernando', 'status' => 'Confirmed', 'tone' => 'approved'],
                ['date' => '16 Dec 2026', 'day' => 'Wednesday', 'time' => '09:00–11:00', 'subject' => 'Science', 'class' => '10-A, 10-B', 'room' => 'Lab 1 + Lab 2', 'duration' => '2 hours', 'teacher' => 'Ms. Priyanka Perera', 'status' => 'Confirmed', 'tone' => 'approved'],
                ['date' => '18 Dec 2026', 'day' => 'Friday', 'time' => '09:00–10:30', 'subject' => 'English', 'class' => '9-A, 9-B', 'room' => 'Main Hall', 'duration' => '90 minutes', 'teacher' => 'Mrs. Maya Silva', 'status' => 'Needs room', 'tone' => 'warning'],
                ['date' => '21 Dec 2026', 'day' => 'Monday', 'time' => '09:00–11:00', 'subject' => 'Social Studies', 'class' => '8-A, 8-B', 'room' => 'Room B-204', 'duration' => '2 hours', 'teacher' => 'Mr. Ruwan Jayasuriya', 'status' => 'Draft', 'tone' => 'pending'],
            ],
            'subjects' => ['Mathematics', 'English', 'Science', 'Social Studies'],
            'students' => [
                ['initials' => 'SA', 'name' => 'Student A', 'roll' => '1', 'class' => '10-A', 'marks' => ['Mathematics' => '92', 'English' => '82', 'Science' => '88', 'Social Studies' => '90']],
                ['initials' => 'SB', 'name' => 'Student B', 'roll' => '2', 'class' => '10-A', 'marks' => ['Mathematics' => '78', 'English' => '74', 'Science' => '81', 'Social Studies' => '76']],
                ['initials' => 'SC', 'name' => 'Student C', 'roll' => '3', 'class' => '10-A', 'marks' => ['Mathematics' => '64', 'English' => '70', 'Science' => '69', 'Social Studies' => '72']],
                ['initials' => 'SD', 'name' => 'Student D', 'roll' => '4', 'class' => '10-A', 'marks' => ['Mathematics' => '55', 'English' => '60', 'Science' => '58', 'Social Studies' => '62']],
                ['initials' => 'SE', 'name' => 'Student E', 'roll' => '5', 'class' => '10-A', 'marks' => ['Mathematics' => '90', 'English' => '89', 'Science' => '92', 'Social Studies' => '86']],
                ['initials' => 'SF', 'name' => 'Student F', 'roll' => '6', 'class' => '10-A', 'marks' => ['Mathematics' => '', 'English' => '68', 'Science' => '71', 'Social Studies' => '64']],
            ],
            'grades' => [
                ['grade' => 'A+', 'range' => '90–100', 'min' => '90', 'max' => '100', 'points' => '4.0', 'remark' => 'Outstanding'],
                ['grade' => 'A', 'range' => '80–89', 'min' => '80', 'max' => '89', 'points' => '3.7', 'remark' => 'Excellent'],
                ['grade' => 'B', 'range' => '70–79', 'min' => '70', 'max' => '79', 'points' => '3.0', 'remark' => 'Very good'],
                ['grade' => 'C', 'range' => '60–69', 'min' => '60', 'max' => '69', 'points' => '2.0', 'remark' => 'Good progress'],
                ['grade' => 'D', 'range' => '50–59', 'min' => '50', 'max' => '59', 'points' => '1.0', 'remark' => 'Needs support'],
                ['grade' => 'F', 'range' => '0–49', 'min' => '0', 'max' => '49', 'points' => '0.0', 'remark' => 'Needs improvement'],
            ],
            'verificationRows' => [
                ['student' => 'Student A', 'exam' => 'Mid-year examination', 'subject' => 'Mathematics', 'marks' => '92 / 100', 'submitted' => 'Today, 09:42', 'status' => 'Pending review', 'tone' => 'pending'],
                ['student' => 'Student B', 'exam' => 'Mid-year examination', 'subject' => 'Mathematics', 'marks' => '78 / 100', 'submitted' => 'Today, 09:38', 'status' => 'Verified', 'tone' => 'approved'],
                ['student' => 'Student D', 'exam' => 'Term 2 assessment', 'subject' => 'Science', 'marks' => '48 / 100', 'submitted' => 'Yesterday, 16:10', 'status' => 'Rejected', 'tone' => 'inactive'],
                ['student' => 'Student E', 'exam' => 'Term 2 assessment', 'subject' => 'English', 'marks' => '89 / 100', 'submitted' => 'Yesterday, 15:24', 'status' => 'Pending review', 'tone' => 'pending'],
            ],
            'publishBatches' => [
                ['exam' => 'Term 3 assessment', 'classes' => 'Grades 8–12', 'complete' => '94%', 'students' => '1,198 / 1,240', 'reviewer' => 'Principal approval required', 'status' => 'Ready for approval', 'tone' => 'pending'],
                ['exam' => 'Mid-year examination', 'classes' => 'Grades 10–12', 'complete' => '100%', 'students' => '486 / 486', 'reviewer' => 'Published 28 Jun 2026', 'status' => 'Published', 'tone' => 'approved'],
                ['exam' => 'Term 2 assessment', 'classes' => 'Grades 8–12', 'complete' => '100%', 'students' => '1,240 / 1,240', 'reviewer' => 'Published 12 Sep 2026', 'status' => 'Published', 'tone' => 'approved'],
            ],
            'reportCard' => [
                'student' => 'Student A', 'admission' => 'ADM-001', 'class' => '10-A', 'term' => 'Term 2 · 2026 / 27', 'overall' => '86.8%', 'grade' => 'A', 'rank' => '04 / 30', 'attendance' => '94.8%',
                'marks' => [
                    ['subject' => 'Mathematics', 'max' => '100', 'score' => '92', 'grade' => 'A+', 'remark' => 'Outstanding'],
                    ['subject' => 'English', 'max' => '100', 'score' => '82', 'grade' => 'A', 'remark' => 'Excellent'],
                    ['subject' => 'Science', 'max' => '100', 'score' => '88', 'grade' => 'A', 'remark' => 'Excellent'],
                    ['subject' => 'Social Studies', 'max' => '100', 'score' => '85', 'grade' => 'A', 'remark' => 'Very good'],
                ],
                'principalRemark' => 'Student A has shown consistent academic progress and a positive attitude to learning. Continue the excellent work.',
            ],
            'performanceSubjects' => [
                ['subject' => 'Mathematics', 'average' => '78%', 'highest' => '98', 'passRate' => '92%', 'width' => '78%', 'tone' => 'indigo'],
                ['subject' => 'English', 'average' => '82%', 'highest' => '96', 'passRate' => '96%', 'width' => '82%', 'tone' => 'blue'],
                ['subject' => 'Science', 'average' => '75%', 'highest' => '94', 'passRate' => '88%', 'width' => '75%', 'tone' => 'green'],
                ['subject' => 'Social Studies', 'average' => '80%', 'highest' => '95', 'passRate' => '94%', 'width' => '80%', 'tone' => 'orange'],
            ],
            'performanceStudents' => [
                ['name' => 'Student E', 'initials' => 'SE', 'average' => '89.3%', 'attendance' => '96.1%', 'rank' => '01', 'trend' => '+4.2%', 'tone' => 'positive'],
                ['name' => 'Student A', 'initials' => 'SA', 'average' => '86.8%', 'attendance' => '94.8%', 'rank' => '04', 'trend' => '+2.6%', 'tone' => 'positive'],
                ['name' => 'Student B', 'initials' => 'SB', 'average' => '77.3%', 'attendance' => '91.2%', 'rank' => '12', 'trend' => '+1.1%', 'tone' => 'positive'],
                ['name' => 'Student D', 'initials' => 'SD', 'average' => '58.8%', 'attendance' => '76.5%', 'rank' => '27', 'trend' => '-3.4%', 'tone' => 'negative'],
            ],
        ]);
    }
}
