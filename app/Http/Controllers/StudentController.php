<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SchoolAdminNavigation;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function __construct(private readonly SchoolAdminNavigation $navigation)
    {
    }

    public function index(): View
    {
        return $this->render('list');
    }

    public function create(): View
    {
        return $this->render('create');
    }

    public function show(string $admissionNumber): View
    {
        return $this->render('profile', ['student' => $this->student($admissionNumber)]);
    }

    private function render(string $screen, array $extra = []): View
    {
        $school = new School([
            'name' => 'Northbridge Academy',
            'branches_count' => 3,
            'students_count' => 1240,
            'staff_count' => 86,
        ]);

        return view('student.index', array_merge([
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'students',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'students' => [
                ['name' => 'Student A', 'initials' => 'SA', 'admission_number' => 'ADM-001', 'class' => '10-A', 'status' => 'Active', 'tone' => 'active', 'roll_number' => '01'],
                ['name' => 'Student B', 'initials' => 'SB', 'admission_number' => 'ADM-002', 'class' => '10-B', 'status' => 'Active', 'tone' => 'active', 'roll_number' => '02'],
                ['name' => 'Student C', 'initials' => 'SC', 'admission_number' => 'ADM-003', 'class' => '9-A', 'status' => 'Active', 'tone' => 'active', 'roll_number' => '03'],
                ['name' => 'Student D', 'initials' => 'SD', 'admission_number' => 'ADM-004', 'class' => '8-A', 'status' => 'Transferred', 'tone' => 'information', 'roll_number' => '12'],
                ['name' => 'Student E', 'initials' => 'SE', 'admission_number' => 'ADM-005', 'class' => '9-B', 'status' => 'Active', 'tone' => 'active', 'roll_number' => '08'],
                ['name' => 'Student F', 'initials' => 'SF', 'admission_number' => 'ADM-006', 'class' => '10-A', 'status' => 'Inactive', 'tone' => 'inactive', 'roll_number' => '19'],
            ],
        ], $extra));
    }

    private function student(string $admissionNumber): array
    {
        $students = [
            'ADM-001' => [
                'name' => 'Student A', 'initials' => 'SA', 'admission_number' => 'ADM-001', 'class' => '10-A', 'section' => 'A', 'roll_number' => '01', 'academic_year' => '2026 / 27', 'status' => 'Active', 'tone' => 'active',
                'date_of_birth' => '08 February 2010', 'gender' => 'Female', 'blood_group' => 'O+', 'admission_date' => '06 January 2022', 'phone' => '+94 77 120 4589', 'email' => 'student.a@example.com', 'address' => '18 Park Road, Colombo 05',
                'attendance' => '94.8%', 'average' => '86%', 'outstanding' => '₹12,500', 'rank' => '04 / 32',
                'guardians' => [['name' => 'Anoma Perera', 'relationship' => 'Mother', 'phone' => '+94 77 458 2109', 'email' => 'anoma.perera@example.com', 'primary' => true], ['name' => 'Ruwan Perera', 'relationship' => 'Father', 'phone' => '+94 71 204 8890', 'email' => 'ruwan.perera@example.com', 'primary' => false]],
                'classHistory' => [['year' => '2026 / 27', 'class' => '10-A', 'status' => 'Current'], ['year' => '2025 / 26', 'class' => '9-A', 'status' => 'Completed'], ['year' => '2024 / 25', 'class' => '8-B', 'status' => 'Completed']],
                'subjects' => [['name' => 'Mathematics', 'teacher' => 'Mr. Daniel', 'grade' => 'A', 'score' => '92%'], ['name' => 'Science', 'teacher' => 'Ms. Perera', 'grade' => 'A−', 'score' => '88%'], ['name' => 'English', 'teacher' => 'Mrs. Silva', 'grade' => 'B+', 'score' => '82%'], ['name' => 'History', 'teacher' => 'Mr. Jayasuriya', 'grade' => 'A', 'score' => '90%']],
                'exams' => [['name' => 'Term 1 assessment', 'date' => '28 Mar 2026', 'marks' => '438 / 500', 'grade' => 'A'], ['name' => 'Mid-year examination', 'date' => '18 Jun 2026', 'marks' => '421 / 500', 'grade' => 'A−'], ['name' => 'Term 2 assessment', 'date' => '12 Sep 2026', 'marks' => '430 / 500', 'grade' => 'A']],
                'invoices' => [['number' => 'INV-2026-1092', 'description' => 'Term 2 tuition fee', 'date' => '01 Jul 2026', 'amount' => '₹85,000', 'status' => 'Paid', 'tone' => 'approved'], ['number' => 'INV-2026-1284', 'description' => 'Transport fee · Term 3', 'date' => '01 Oct 2026', 'amount' => '₹12,500', 'status' => 'Outstanding', 'tone' => 'pending']],
                'documents' => [['name' => 'Birth certificate', 'type' => 'PDF · 1.2 MB', 'updated' => '06 Jan 2022', 'status' => 'Verified', 'tone' => 'approved'], ['name' => 'Student photo', 'type' => 'JPG · 842 KB', 'updated' => '04 Jan 2026', 'status' => 'Current', 'tone' => 'information'], ['name' => 'Medical certificate', 'type' => 'PDF · 680 KB', 'updated' => '09 Jan 2026', 'status' => 'Verified', 'tone' => 'approved'], ['name' => 'Report card · Term 2', 'type' => 'PDF · 2.1 MB', 'updated' => '12 Sep 2026', 'status' => 'Uploaded', 'tone' => 'information']],
                'transport' => ['route' => 'Route 04 · Colombo South', 'pickup' => 'Park Road stop · 07:10', 'dropoff' => 'Park Road stop · 15:45', 'vehicle' => 'NB-24 · Mrs. Fernando', 'status' => 'Assigned'],
                'hostel' => ['status' => 'Day scholar', 'hostel' => 'Not allocated', 'room' => '—', 'bed' => '—'],
                'library' => ['books' => [['title' => 'The Blue Umbrella', 'issued' => '08 Oct 2026', 'due' => '22 Oct 2026', 'status' => 'Due soon'], ['title' => 'A Brief History of Time', 'issued' => '02 Oct 2026', 'due' => '16 Oct 2026', 'status' => 'Overdue']], 'fines' => '₹150'],
                'activity' => [['date' => 'Today, 09:42', 'title' => 'Attendance updated', 'copy' => 'Marked present for Mathematics period 1.', 'user' => 'Ms. Perera'], ['date' => 'Yesterday, 15:10', 'title' => 'Report card uploaded', 'copy' => 'Term 2 report card was added to Documents.', 'user' => 'Alex Silva'], ['date' => '18 Oct 2026', 'title' => 'Fee payment received', 'copy' => 'Transport fee payment was recorded.', 'user' => 'Finance team']],
            ],
        ];

        return $students[$admissionNumber] ?? $students['ADM-001'];
    }
}
