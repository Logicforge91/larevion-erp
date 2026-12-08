<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PortalController extends Controller
{
    public function parent(): View
    {
        return $this->render('parent');
    }

    public function parentScreen(string $screen): View
    {
        abort_unless(array_key_exists($screen, $this->parentScreensMeta()), 404);

        return $this->render('parent', $screen);
    }

    public static function parentScreens(): array
    {
        return [
            'child-profile', 'attendance', 'fees', 'examination', 'homework',
            'transport', 'leave', 'communication', 'marketplace', 'profile',
        ];
    }

    public function student(): View
    {
        return $this->render('student');
    }

    public function studentScreen(string $screen): View
    {
        abort_unless(in_array($screen, self::studentScreens(), true), 404);

        return $this->render('student', $screen);
    }

    public function teacher(): View
    {
        return $this->render('teacher');
    }

    public function teacherScreen(string $screen): View
    {
        abort_unless(in_array($screen, self::teacherScreens(), true), 404);

        return $this->render('teacher', $screen);
    }

    private function render(string $role, string $screen = 'dashboard'): View
    {
        $portals = $this->portals();

        abort_unless(isset($portals[$role]), 404);

        return view('portal.index', [
            'role' => $role,
            'screen' => $screen,
            'portal' => $portals[$role],
            'parentScreen' => $screen === 'dashboard' ? null : $this->parentScreensMeta()[$screen] ?? null,
            'parentScreens' => $this->parentScreensMeta(),
            'parentData' => $this->parentData(),
            'screenMeta' => $this->screenMeta($role, $screen),
            'screenData' => $this->screenData($role, $screen),
        ]);
    }

    public static function studentScreens(): array
    {
        return ['timetable', 'homework', 'assignment-submission', 'courses', 'study-materials', 'online-examination', 'results', 'library', 'calendar', 'notifications', 'profile'];
    }

    public static function teacherScreens(): array
    {
        return ['my-classes', 'student-list', 'attendance', 'homework', 'lesson-planning', 'timetable', 'marks-entry', 'leave', 'communication', 'payslips', 'profile'];
    }

    private function screenMeta(string $role, string $screen): ?array
    {
        if ($screen === 'dashboard') {
            return ['title' => $role === 'student' ? 'Student Portal' : ($role === 'teacher' ? 'Teacher Portal' : 'Parent Portal'), 'description' => ''];
        }

        return match ($role) {
            'student' => $this->studentScreenMeta()[$screen] ?? null,
            'teacher' => $this->teacherScreenMeta()[$screen] ?? null,
            default => $this->parentScreensMeta()[$screen] ?? null,
        };
    }

    private function studentScreenMeta(): array
    {
        return [
            'timetable' => ['title' => 'Timetable', 'description' => 'View daily and weekly class schedules.', 'icon' => 'calendar'],
            'homework' => ['title' => 'Homework', 'description' => 'Track pending, submitted and evaluated assignments.', 'icon' => 'book'],
            'assignment-submission' => ['title' => 'Assignment submission', 'description' => 'Upload your work and confirm submission.', 'icon' => 'upload'],
            'courses' => ['title' => 'Courses', 'description' => 'Continue lessons and follow your learning progress.', 'icon' => 'graduation'],
            'study-materials' => ['title' => 'Study materials', 'description' => 'Access documents and educational videos shared by teachers.', 'icon' => 'report'],
            'online-examination' => ['title' => 'Online examination', 'description' => 'Read instructions, answer questions and submit securely.', 'icon' => 'clock'],
            'results' => ['title' => 'Results', 'description' => 'Review marks, grades and teacher feedback.', 'icon' => 'chart'],
            'library' => ['title' => 'Library', 'description' => 'Search the catalogue and manage issued books.', 'icon' => 'book'],
            'calendar' => ['title' => 'Calendar', 'description' => 'Keep track of academic events and holidays.', 'icon' => 'calendar'],
            'notifications' => ['title' => 'Notifications', 'description' => 'Read school announcements and learning updates.', 'icon' => 'bell'],
            'profile' => ['title' => 'Profile', 'description' => 'View authorized personal and academic details.', 'icon' => 'student'],
        ];
    }

    private function teacherScreenMeta(): array
    {
        return [
            'my-classes' => ['title' => 'My classes', 'description' => 'Review assigned classes and subjects.', 'icon' => 'school'],
            'student-list' => ['title' => 'Student list', 'description' => 'Access authorized student information for your classes.', 'icon' => 'student'],
            'attendance' => ['title' => 'Attendance', 'description' => 'Select a class and mark attendance in bulk.', 'icon' => 'check'],
            'homework' => ['title' => 'Homework', 'description' => 'Create, review and evaluate student assignments.', 'icon' => 'book'],
            'lesson-planning' => ['title' => 'Lesson planning', 'description' => 'Plan lessons and monitor syllabus progress.', 'icon' => 'calendar'],
            'timetable' => ['title' => 'Timetable', 'description' => 'View your daily and weekly teaching schedule.', 'icon' => 'calendar'],
            'marks-entry' => ['title' => 'Marks entry', 'description' => 'Enter marks with validation and submission status.', 'icon' => 'report'],
            'leave' => ['title' => 'Leave', 'description' => 'Apply for leave and track approval status.', 'icon' => 'calendar'],
            'communication' => ['title' => 'Communication', 'description' => 'Use school-approved messaging for families and staff.', 'icon' => 'bell'],
            'payslips' => ['title' => 'Payslips', 'description' => 'View and download monthly salary documents.', 'icon' => 'calculator'],
            'profile' => ['title' => 'Profile', 'description' => 'View employee information and account settings.', 'icon' => 'student'],
        ];
    }

    private function parentScreensMeta(): array
    {
        return [
            'child-profile' => ['title' => 'Child profile', 'description' => 'Academic and school information for Student A.', 'icon' => 'student'],
            'attendance' => ['title' => 'Attendance', 'description' => 'Review the monthly calendar and absence history.', 'icon' => 'chart'],
            'fees' => ['title' => 'Fees', 'description' => 'View pending invoices, payments and receipts.', 'icon' => 'calculator'],
            'examination' => ['title' => 'Examination', 'description' => 'Keep up with schedules, marks and report cards.', 'icon' => 'graduation'],
            'homework' => ['title' => 'Homework', 'description' => 'Track assignments and submission status.', 'icon' => 'book'],
            'transport' => ['title' => 'Transport', 'description' => 'View authorized bus tracking and route information.', 'icon' => 'branch'],
            'leave' => ['title' => 'Leave', 'description' => 'Submit leave applications and follow approvals.', 'icon' => 'calendar'],
            'communication' => ['title' => 'Communication', 'description' => 'Messages, notices and teacher meetings in one place.', 'icon' => 'bell'],
            'marketplace' => ['title' => 'Marketplace', 'description' => 'Shop school essentials, review orders and manage checkout.', 'icon' => 'store'],
            'profile' => ['title' => 'Profile', 'description' => 'Manage contact information and notification preferences.', 'icon' => 'settings'],
        ];
    }

    private function parentData(): array
    {
        return [
            'student' => [
                'name' => 'Student A', 'admission' => 'ADM-001', 'class' => '10-A', 'section' => 'A', 'roll' => '01',
                'academicYear' => '2026 / 27', 'status' => 'Active', 'dateOfBirth' => '08 February 2010', 'gender' => 'Female',
                'bloodGroup' => 'O+', 'admissionDate' => '06 January 2022', 'school' => 'Northbridge Academy',
                'branch' => 'North campus', 'classTeacher' => 'Ms. Anjali Fernando', 'guardian' => 'Anoma Perera',
            ],
            'attendance' => [
                'month' => 'October 2026', 'present' => '19', 'absent' => '1', 'leave' => '1', 'percentage' => '96%',
                'statusMap' => [1 => 'present', 2 => 'present', 3 => 'present', 4 => 'present', 5 => 'present', 6 => 'weekend', 7 => 'weekend', 8 => 'present', 9 => 'present', 10 => 'absent', 11 => 'present', 12 => 'leave', 13 => 'weekend', 14 => 'weekend', 15 => 'present', 16 => 'present', 17 => 'present', 18 => 'present', 19 => 'present', 20 => 'present', 21 => 'present', 22 => 'present', 23 => 'weekend', 24 => 'weekend', 25 => 'present', 26 => 'present', 27 => 'present', 28 => 'present', 29 => 'present', 30 => 'present', 31 => 'present'],
                'history' => [
                    ['date' => '10 Oct 2026', 'period' => 'Full day', 'reason' => 'Medical appointment', 'status' => 'Absent', 'tone' => 'danger'],
                    ['date' => '12 Oct 2026', 'period' => 'Morning', 'reason' => 'Family leave approved', 'status' => 'Leave', 'tone' => 'warning'],
                    ['date' => '18 Sep 2026', 'period' => 'Full day', 'reason' => 'Medical appointment', 'status' => 'Absent', 'tone' => 'danger'],
                ],
            ],
            'fees' => [
                'summary' => [['value' => '₹5,000', 'label' => 'Pending fees', 'hint' => 'Due 31 Oct 2026', 'tone' => 'orange', 'icon' => 'calculator'], ['value' => '₹1.2L', 'label' => 'Paid this year', 'hint' => '7 receipts', 'tone' => 'green', 'icon' => 'check'], ['value' => '0', 'label' => 'Overdue', 'hint' => 'Account in good standing', 'tone' => 'purple', 'icon' => 'chart']],
                'invoices' => [
                    ['number' => 'INV-2026-1284', 'title' => 'Transport fee · Term 3', 'date' => '01 Oct 2026', 'amount' => '₹12,500', 'balance' => '₹5,000', 'status' => 'Partial', 'tone' => 'warning'],
                    ['number' => 'INV-2026-1092', 'title' => 'Term 2 tuition fee', 'date' => '01 Jul 2026', 'amount' => '₹85,000', 'balance' => '₹0', 'status' => 'Paid', 'tone' => 'approved'],
                    ['number' => 'INV-2026-0844', 'title' => 'Annual activity fee', 'date' => '01 Apr 2026', 'amount' => '₹8,500', 'balance' => '₹0', 'status' => 'Paid', 'tone' => 'approved'],
                ],
                'receipts' => [['number' => 'REC-2026-4471', 'date' => '18 Oct 2026', 'description' => 'Term 2 tuition fee', 'amount' => '₹42,500'], ['number' => 'REC-2026-4190', 'date' => '02 Sep 2026', 'description' => 'Annual activity fee', 'amount' => '₹8,500']],
            ],
            'examination' => [
                'nextExam' => ['name' => 'Term 3 assessment', 'date' => '12 Nov 2026', 'days' => '22 days away'],
                'schedule' => [['date' => '12 Nov', 'day' => 'Thursday', 'subject' => 'Mathematics', 'time' => '9:00 AM – 11:00 AM', 'room' => 'Hall A'], ['date' => '14 Nov', 'day' => 'Saturday', 'subject' => 'Science', 'time' => '9:00 AM – 11:00 AM', 'room' => 'Lab 2'], ['date' => '16 Nov', 'day' => 'Monday', 'subject' => 'English', 'time' => '9:00 AM – 10:30 AM', 'room' => 'Hall A'], ['date' => '18 Nov', 'day' => 'Wednesday', 'subject' => 'History', 'time' => '9:00 AM – 10:30 AM', 'room' => 'Hall B']],
                'marks' => [['subject' => 'Mathematics', 'score' => '92%', 'grade' => 'A', 'tone' => 'green'], ['subject' => 'Science', 'score' => '88%', 'grade' => 'A−', 'tone' => 'blue'], ['subject' => 'English', 'score' => '82%', 'grade' => 'B+', 'tone' => 'purple'], ['subject' => 'History', 'score' => '90%', 'grade' => 'A', 'tone' => 'orange']],
                'reportCards' => [['name' => 'Term 2 report card', 'date' => '12 Sep 2026', 'grade' => 'A', 'size' => 'PDF · 2.1 MB'], ['name' => 'Mid-year report card', 'date' => '18 Jun 2026', 'grade' => 'A−', 'size' => 'PDF · 1.8 MB']],
            ],
            'homework' => [
                'summary' => [['value' => '4', 'label' => 'To submit', 'hint' => 'Due this week', 'tone' => 'orange', 'icon' => 'book'], ['value' => '12', 'label' => 'Completed', 'hint' => 'This term', 'tone' => 'green', 'icon' => 'check'], ['value' => '86%', 'label' => 'On-time rate', 'hint' => 'Keep it going', 'tone' => 'purple', 'icon' => 'chart']],
                'assignments' => [['subject' => 'Science', 'title' => 'Build a simple model', 'due' => 'Due tomorrow · 5:00 PM', 'status' => 'Not submitted', 'tone' => 'warning', 'progress' => '0%'], ['subject' => 'Mathematics', 'title' => 'Algebra practice set', 'due' => 'Due 24 Oct 2026', 'status' => 'In progress', 'tone' => 'information', 'progress' => '60%'], ['subject' => 'English', 'title' => 'Reading reflection', 'due' => 'Submitted 18 Oct 2026', 'status' => 'Submitted', 'tone' => 'approved', 'progress' => '100%'], ['subject' => 'History', 'title' => 'Local history timeline', 'due' => 'Due 28 Oct 2026', 'status' => 'Not started', 'tone' => 'inactive', 'progress' => '0%']],
            ],
            'transport' => [
                'route' => 'Route 04 · Colombo South', 'vehicle' => 'NB-24', 'driver' => 'Mrs. Fernando', 'attendant' => 'Mr. Ruwan Dias',
                'pickup' => 'Park Road stop · 07:10', 'dropoff' => 'Park Road stop · 15:45', 'status' => 'On route', 'lastUpdated' => 'Updated 2 minutes ago',
                'stops' => [['time' => '06:55', 'name' => 'Lake Road', 'status' => 'Completed'], ['time' => '07:10', 'name' => 'Park Road', 'status' => 'Student pickup'], ['time' => '07:25', 'name' => 'Northbridge Academy', 'status' => 'Next stop'], ['time' => '15:45', 'name' => 'Park Road', 'status' => 'Afternoon drop-off']],
            ],
            'leave' => [
                'balance' => '12 days available',
                'requests' => [['type' => 'Medical leave', 'dates' => '10 Oct 2026 · 1 day', 'reason' => 'Medical appointment', 'status' => 'Approved', 'tone' => 'approved'], ['type' => 'Family leave', 'dates' => '12 Oct 2026 · Morning', 'reason' => 'Family commitment', 'status' => 'Approved', 'tone' => 'approved'], ['type' => 'Personal leave', 'dates' => '04 Nov 2026 · 1 day', 'reason' => 'Family event', 'status' => 'Pending approval', 'tone' => 'pending']],
            ],
            'communication' => [
                'notices' => [['title' => 'Parent-teacher meeting schedule', 'copy' => 'Book a 15-minute meeting with Student A’s class teacher.', 'date' => 'Today', 'tone' => 'purple'], ['title' => 'Sports day registration', 'copy' => 'Registration closes on 30 October 2026.', 'date' => 'Yesterday', 'tone' => 'green'], ['title' => 'Term 3 examination circular', 'copy' => 'The schedule and instructions are now available.', 'date' => '18 Oct 2026', 'tone' => 'orange']],
                'messages' => [['from' => 'Ms. Anjali Fernando', 'role' => 'Class teacher', 'subject' => 'Student A’s progress', 'time' => 'Today, 09:20', 'unread' => true], ['from' => 'Northbridge Finance Office', 'role' => 'School office', 'subject' => 'Fee payment reminder', 'time' => 'Yesterday, 14:12', 'unread' => false], ['from' => 'Transport desk', 'role' => 'School transport', 'subject' => 'Route 04 update', 'time' => '17 Oct 2026', 'unread' => false]],
                'meeting' => ['date' => '28 Oct 2026', 'time' => '3:30 PM', 'teacher' => 'Ms. Anjali Fernando', 'status' => 'Booking open'],
            ],
            'marketplace' => [
                'products' => [['name' => 'Textbook bundle', 'price' => '₹1,499', 'detail' => 'Class 10 essentials', 'tone' => 'purple'], ['name' => 'School uniform', 'price' => '₹899', 'detail' => 'Daily wear · All sizes', 'tone' => 'blue'], ['name' => 'Stationery kit', 'price' => '₹399', 'detail' => 'Ready for every class', 'tone' => 'green']],
                'cartCount' => '2 items', 'cartTotal' => '₹2,398', 'order' => 'ORD-2026-2048',
            ],
            'profile' => [
                'contact' => [['label' => 'Full name', 'value' => 'Anoma Perera'], ['label' => 'Relationship', 'value' => 'Mother / Guardian'], ['label' => 'Mobile number', 'value' => '+94 77 458 2109'], ['label' => 'Email address', 'value' => 'anoma.perera@example.com'], ['label' => 'Address', 'value' => '18 Park Road, Colombo 05']],
                'preferences' => [['label' => 'Attendance alerts', 'hint' => 'Notify me when attendance is marked absent', 'enabled' => true], ['label' => 'Fee reminders', 'hint' => 'Send upcoming and overdue payment reminders', 'enabled' => true], ['label' => 'School notices', 'hint' => 'Receive important announcements by email', 'enabled' => true], ['label' => 'Marketing updates', 'hint' => 'Occasional marketplace and partner updates', 'enabled' => false]],
            ],
        ];
    }

    private function screenData(string $role, string $screen): array
    {
        if ($screen === 'dashboard') {
            return [];
        }

        return $role === 'student' ? $this->studentData()[$screen] ?? [] : ($this->teacherData()[$screen] ?? []);
    }

    private function studentData(): array
    {
        return [
            'timetable' => [
                'days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'],
                'slots' => [['time' => '9:00', 'lessons' => ['Mathematics', 'English', 'Science', 'Mathematics', 'English']], ['time' => '10:00', 'lessons' => ['Science', 'Mathematics', 'English', 'Social studies', 'Mathematics']], ['time' => '11:00', 'lessons' => ['English', 'Science', 'Mathematics', 'English', 'Science']], ['time' => '12:00', 'lessons' => ['Lunch', 'Lunch', 'Lunch', 'Lunch', 'Lunch']], ['time' => '1:00', 'lessons' => ['Social studies', 'Computer', 'Social studies', 'Science', 'Computer']], ['time' => '2:00', 'lessons' => ['Computer', 'Sports', 'Library', 'Art', 'Sports']]],
            ],
            'homework' => [
                'tabs' => ['Pending', 'Submitted', 'Evaluated'],
                'assignments' => [['subject' => 'Science', 'title' => 'Build a simple model', 'due' => 'Due tomorrow · 5:00 PM', 'status' => 'Pending', 'tone' => 'warning', 'score' => ''], ['subject' => 'Mathematics', 'title' => 'Algebra practice set', 'due' => 'Due 24 Oct 2026', 'status' => 'Pending', 'tone' => 'warning', 'score' => ''], ['subject' => 'English', 'title' => 'Reading reflection', 'due' => 'Submitted 18 Oct 2026', 'status' => 'Submitted', 'tone' => 'information', 'score' => ''], ['subject' => 'History', 'title' => 'Local history timeline', 'due' => 'Evaluated 16 Oct 2026', 'status' => 'Evaluated', 'tone' => 'approved', 'score' => '18 / 20']],
            ],
            'assignment-submission' => ['assignment' => ['subject' => 'Science', 'title' => 'Build a simple model', 'due' => '21 Oct 2026 · 5:00 PM', 'instructions' => 'Create a working model that demonstrates one energy transfer. Add a short explanation and one photo of your work.'], 'files' => [['name' => 'science-model-notes.pdf', 'size' => '842 KB', 'status' => 'Ready to submit'], ['name' => 'model-photo.jpg', 'size' => '1.4 MB', 'status' => 'Ready to submit']]],
            'courses' => ['courses' => [['name' => 'Mathematics', 'teacher' => 'Mr. Daniel', 'lessons' => '18 of 24 lessons', 'progress' => 75, 'tone' => 'purple'], ['name' => 'Science', 'teacher' => 'Ms. Perera', 'lessons' => '16 of 20 lessons', 'progress' => 80, 'tone' => 'green'], ['name' => 'English', 'teacher' => 'Mrs. Silva', 'lessons' => '12 of 18 lessons', 'progress' => 67, 'tone' => 'blue'], ['name' => 'History', 'teacher' => 'Mr. Jayasuriya', 'lessons' => '14 of 20 lessons', 'progress' => 70, 'tone' => 'orange']]],
            'study-materials' => ['filters' => ['All materials', 'Documents', 'Videos'], 'materials' => [['title' => 'Term 3 algebra revision pack', 'subject' => 'Mathematics', 'type' => 'Document', 'meta' => 'PDF · 2.4 MB', 'icon' => 'report', 'tone' => 'purple'], ['title' => 'Energy transfer experiment', 'subject' => 'Science', 'type' => 'Video', 'meta' => '12 min · Stream', 'icon' => 'chart', 'tone' => 'green'], ['title' => 'How to write a persuasive essay', 'subject' => 'English', 'type' => 'Video', 'meta' => '18 min · Stream', 'icon' => 'book', 'tone' => 'blue'], ['title' => 'Sri Lankan independence timeline', 'subject' => 'History', 'type' => 'Document', 'meta' => 'PDF · 1.1 MB', 'icon' => 'calendar', 'tone' => 'orange']]],
            'online-examination' => ['exam' => ['name' => 'Science · Term 3 practice test', 'questions' => '20 questions', 'duration' => '30 minutes', 'attempts' => '1 attempt available'], 'questions' => [['number' => 1, 'text' => 'Which form of energy is stored in a stretched spring?', 'options' => ['Kinetic energy', 'Elastic potential energy', 'Sound energy', 'Chemical energy']], ['number' => 2, 'text' => 'Which unit is used to measure force?', 'options' => ['Joule', 'Watt', 'Newton', 'Volt']]]],
            'results' => ['summary' => [['value' => '86%', 'label' => 'Average score', 'hint' => 'Term 2', 'tone' => 'purple', 'icon' => 'chart'], ['value' => 'A', 'label' => 'Overall grade', 'hint' => 'Term 2', 'tone' => 'green', 'icon' => 'graduation'], ['value' => '04', 'label' => 'Class rank', 'hint' => 'Of 32 students', 'tone' => 'orange', 'icon' => 'student']], 'subjects' => [['subject' => 'Mathematics', 'marks' => '92 / 100', 'grade' => 'A', 'feedback' => 'Strong problem solving and clear working.', 'tone' => 'green'], ['subject' => 'Science', 'marks' => '88 / 100', 'grade' => 'A−', 'feedback' => 'Excellent practical understanding.', 'tone' => 'blue'], ['subject' => 'English', 'marks' => '82 / 100', 'grade' => 'B+', 'feedback' => 'Good expression; develop evidence in essays.', 'tone' => 'purple'], ['subject' => 'History', 'marks' => '90 / 100', 'grade' => 'A', 'feedback' => 'Thoughtful answers and accurate recall.', 'tone' => 'orange']]],
            'library' => ['search' => 'Search by title, author or ISBN', 'books' => [['title' => 'The Blue Umbrella', 'author' => 'Ruskin Bond', 'category' => 'Fiction', 'availability' => 'Available', 'tone' => 'approved'], ['title' => 'A Brief History of Time', 'author' => 'Stephen Hawking', 'category' => 'Science', 'availability' => 'Issued to you', 'tone' => 'information'], ['title' => 'The Young Scientist', 'author' => 'R. K. Narayan', 'category' => 'Reference', 'availability' => 'Available', 'tone' => 'approved']], 'issued' => [['title' => 'A Brief History of Time', 'issued' => '02 Oct 2026', 'due' => '16 Oct 2026', 'status' => 'Overdue'], ['title' => 'The Blue Umbrella', 'issued' => '08 Oct 2026', 'due' => '22 Oct 2026', 'status' => 'Due soon']]],
            'calendar' => ['month' => 'October 2026', 'events' => [['date' => '21', 'title' => 'Science assignment due', 'type' => 'Homework', 'tone' => 'purple'], ['date' => '28', 'title' => 'Parent-teacher meeting', 'type' => 'School event', 'tone' => 'blue'], ['date' => '12', 'title' => 'Term 3 assessment begins', 'type' => 'Examination', 'tone' => 'orange'], ['date' => '24', 'title' => 'School holiday', 'type' => 'Holiday', 'tone' => 'green']], 'holidays' => [['date' => '24 Oct', 'name' => 'School holiday'], ['date' => '28 Oct', 'name' => 'Deepavali observance']]],
            'notifications' => ['notifications' => [['title' => 'Term 3 examination schedule published', 'copy' => 'Review subjects, dates and rooms before your next assessment.', 'time' => 'Today, 09:30', 'icon' => 'calendar', 'tone' => 'purple', 'unread' => true], ['title' => 'New Science study video', 'copy' => 'Ms. Perera shared a 12-minute lesson on energy transfer.', 'time' => 'Yesterday, 16:20', 'icon' => 'book', 'tone' => 'green', 'unread' => true], ['title' => 'Library book due reminder', 'copy' => 'A Brief History of Time is overdue. Please contact the library.', 'time' => '18 Oct 2026', 'icon' => 'bell', 'tone' => 'orange', 'unread' => false]]],
            'profile' => ['details' => [['label' => 'Full name', 'value' => 'Student A'], ['label' => 'Admission number', 'value' => 'ADM-001'], ['label' => 'Class and section', 'value' => '10-A · Section A'], ['label' => 'Roll number', 'value' => '01'], ['label' => 'Academic year', 'value' => '2026 / 27'], ['label' => 'Account status', 'value' => 'Active']], 'access' => 'Your profile is read-only. Contact the school office to request a correction.'],
        ];
    }

    private function teacherData(): array
    {
        return [
            'my-classes' => ['classes' => [['name' => 'Grade 10-A', 'subject' => 'Mathematics', 'students' => '30 students', 'room' => 'B-204', 'progress' => '75%', 'tone' => 'purple'], ['name' => 'Grade 10-B', 'subject' => 'Mathematics', 'students' => '28 students', 'room' => 'B-205', 'progress' => '68%', 'tone' => 'blue'], ['name' => 'Grade 9-A', 'subject' => 'Mathematics', 'students' => '29 students', 'room' => 'B-103', 'progress' => '81%', 'tone' => 'green'], ['name' => 'Grade 9-B', 'subject' => 'Mathematics', 'students' => '28 students', 'room' => 'B-104', 'progress' => '73%', 'tone' => 'orange']]],
            'student-list' => ['students' => [['name' => 'Student A', 'initials' => 'SA', 'class' => '10-A', 'roll' => '01', 'attendance' => '96%', 'status' => 'Active', 'tone' => 'approved'], ['name' => 'Student B', 'initials' => 'SB', 'class' => '10-A', 'roll' => '02', 'attendance' => '93%', 'status' => 'Active', 'tone' => 'approved'], ['name' => 'Student C', 'initials' => 'SC', 'class' => '10-A', 'roll' => '03', 'attendance' => '88%', 'status' => 'Needs attention', 'tone' => 'warning'], ['name' => 'Student D', 'initials' => 'SD', 'class' => '10-A', 'roll' => '04', 'attendance' => '98%', 'status' => 'Active', 'tone' => 'approved'], ['name' => 'Student E', 'initials' => 'SE', 'class' => '10-B', 'roll' => '05', 'attendance' => '95%', 'status' => 'Active', 'tone' => 'approved']]],
            'attendance' => ['selectedClass' => 'Grade 10-A', 'date' => '21 October 2026', 'summary' => [['value' => '26', 'label' => 'Present', 'tone' => 'green'], ['value' => '2', 'label' => 'Absent', 'tone' => 'danger'], ['value' => '2', 'label' => 'Leave', 'tone' => 'orange']], 'students' => [['name' => 'Student A', 'roll' => '01', 'status' => 'Present', 'tone' => 'approved'], ['name' => 'Student B', 'roll' => '02', 'status' => 'Present', 'tone' => 'approved'], ['name' => 'Student C', 'roll' => '03', 'status' => 'Absent', 'tone' => 'danger'], ['name' => 'Student D', 'roll' => '04', 'status' => 'Present', 'tone' => 'approved'], ['name' => 'Student E', 'roll' => '05', 'status' => 'Leave', 'tone' => 'warning']]],
            'homework' => ['assignments' => [['title' => 'Algebra practice set', 'class' => 'Grade 10-A', 'submitted' => '26 / 30', 'due' => '22 Oct 2026', 'status' => 'Review pending', 'tone' => 'warning'], ['title' => 'Geometry reflection', 'class' => 'Grade 10-B', 'submitted' => '28 / 28', 'due' => '20 Oct 2026', 'status' => 'Ready to evaluate', 'tone' => 'information'], ['title' => 'Fractions revision', 'class' => 'Grade 9-A', 'submitted' => '29 / 29', 'due' => '18 Oct 2026', 'status' => 'Evaluated', 'tone' => 'approved']]],
            'lesson-planning' => ['plans' => [['date' => '21 Oct', 'class' => 'Grade 10-A', 'lesson' => 'Quadratic equations', 'progress' => 'Unit 7 · 75%', 'tone' => 'purple'], ['date' => '22 Oct', 'class' => 'Grade 10-B', 'lesson' => 'Coordinate geometry', 'progress' => 'Unit 6 · 68%', 'tone' => 'blue'], ['date' => '23 Oct', 'class' => 'Grade 9-A', 'lesson' => 'Linear equations', 'progress' => 'Unit 8 · 81%', 'tone' => 'green']], 'syllabus' => [['name' => 'Grade 10-A', 'completed' => '9 of 12 units', 'progress' => 75], ['name' => 'Grade 10-B', 'completed' => '8 of 12 units', 'progress' => 68], ['name' => 'Grade 9-A', 'completed' => '10 of 12 units', 'progress' => 81]]],
            'timetable' => ['days' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri'], 'slots' => [['time' => '9:00', 'lessons' => ['10-A · Math', '10-B · Math', '9-A · Math', '10-A · Math', '10-B · Math']], ['time' => '10:00', 'lessons' => ['10-B · Math', '10-A · Math', 'Planning', '9-B · Math', '9-A · Math']], ['time' => '11:00', 'lessons' => ['9-A · Math', '9-B · Math', '10-A · Math', 'Planning', '10-B · Math']], ['time' => '12:00', 'lessons' => ['Lunch', 'Lunch', 'Lunch', 'Lunch', 'Lunch']], ['time' => '1:00', 'lessons' => ['9-B · Math', '10-A · Math', '10-B · Math', '9-A · Math', 'Planning']]]],
            'marks-entry' => ['assessment' => 'Term 3 class test', 'class' => 'Grade 10-A', 'subjects' => ['Algebra', 'Geometry', 'Statistics'], 'students' => [['name' => 'Student A', 'roll' => '01', 'marks' => ['18', '16', '19']], ['name' => 'Student B', 'roll' => '02', 'marks' => ['16', '15', '17']], ['name' => 'Student C', 'roll' => '03', 'marks' => ['12', '14', '15']], ['name' => 'Student D', 'roll' => '04', 'marks' => ['19', '18', '18']]], 'max' => '20'],
            'leave' => ['balance' => '14 days remaining', 'requests' => [['type' => 'Personal leave', 'dates' => '04 Nov 2026 · 1 day', 'reason' => 'Family event', 'status' => 'Pending approval', 'tone' => 'pending'], ['type' => 'Medical leave', 'dates' => '12 Sep 2026 · 1 day', 'reason' => 'Medical appointment', 'status' => 'Approved', 'tone' => 'approved'], ['type' => 'Personal leave', 'dates' => '18 Aug 2026 · 2 days', 'reason' => 'Personal commitment', 'status' => 'Approved', 'tone' => 'approved']]],
            'communication' => ['messages' => [['from' => 'Anoma Perera', 'role' => 'Parent · Student A', 'subject' => 'Question about Term 3 preparation', 'time' => 'Today, 09:20', 'unread' => true], ['from' => 'Academic Office', 'role' => 'School administration', 'subject' => 'Marks verification deadline', 'time' => 'Yesterday, 14:12', 'unread' => false], ['from' => 'Mr. Daniel Silva', 'role' => 'Teacher team', 'subject' => 'Shared lesson resource', 'time' => '18 Oct 2026', 'unread' => false]], 'notices' => [['title' => 'Parent-teacher meeting week', 'copy' => 'Meeting slots are open for all Grade 10 families.', 'date' => 'Today', 'tone' => 'purple'], ['title' => 'Staff development session', 'copy' => 'Attendance is required for Friday’s assessment workshop.', 'date' => 'Yesterday', 'tone' => 'green']]],
            'payslips' => ['payslips' => [['month' => 'October 2026', 'gross' => '₹1,45,000', 'net' => '₹1,28,400', 'status' => 'Available'], ['month' => 'September 2026', 'gross' => '₹1,45,000', 'net' => '₹1,28,400', 'status' => 'Available'], ['month' => 'August 2026', 'gross' => '₹1,45,000', 'net' => '₹1,28,400', 'status' => 'Available']]],
            'profile' => ['details' => [['label' => 'Full name', 'value' => 'Ms. Anjali Fernando'], ['label' => 'Employee ID', 'value' => 'EMP-0042'], ['label' => 'Department', 'value' => 'Mathematics'], ['label' => 'Designation', 'value' => 'Senior Teacher'], ['label' => 'Work email', 'value' => 'anjali.fernando@northbridge.edu'], ['label' => 'Joining date', 'value' => '06 January 2022']], 'access' => 'Your employee record is managed by HR. Contact HR to request a correction.'],
        ];
    }

    private function portals(): array
    {
        return [
            'parent' => [
                'portalLabel' => 'Parent Portal',
                'portalDescription' => 'A simple view of your child’s school day.',
                'eyebrow' => 'Family space',
                'name' => 'Anoma Perera',
                'greeting' => 'Welcome back',
                'welcomeCopy' => 'Stay connected with Student A’s school day.',
                'initials' => 'AP',
                'accent' => 'purple',
                'child' => ['name' => 'Student A', 'class' => 'Class 10 – Section A', 'initials' => 'SA'],
                'stats' => [
                    ['value' => '96%', 'label' => 'Attendance', 'hint' => 'This academic year', 'icon' => 'chart', 'tone' => 'purple'],
                    ['value' => '₹5,000', 'label' => 'Fees due', 'hint' => 'Due 31 Oct 2026', 'icon' => 'calculator', 'tone' => 'orange'],
                    ['value' => '4', 'label' => 'Homework', 'hint' => 'Needs attention', 'icon' => 'book', 'tone' => 'blue'],
                    ['value' => 'A', 'label' => 'Latest grade', 'hint' => 'Term 2 results', 'icon' => 'graduation', 'tone' => 'green'],
                ],
                'quickAccess' => [
                    ['label' => 'Fees', 'hint' => 'View balance', 'icon' => 'calculator'],
                    ['label' => 'Results', 'hint' => 'Latest report', 'icon' => 'graduation'],
                    ['label' => 'Bus', 'hint' => 'Route 04', 'icon' => 'branch'],
                    ['label' => 'Leave', 'hint' => 'Request leave', 'icon' => 'calendar'],
                    ['label' => 'Notices', 'hint' => '3 new updates', 'icon' => 'bell'],
                    ['label' => 'Store', 'hint' => 'School essentials', 'icon' => 'store'],
                ],
                'activity' => [
                    ['title' => 'Term 2 report card published', 'copy' => 'Student A received an A grade in the latest assessment.', 'time' => 'Today, 09:42', 'icon' => 'graduation', 'tone' => 'purple'],
                    ['title' => 'Science homework due tomorrow', 'copy' => 'Build a simple model and upload a photo before 5:00 PM.', 'time' => 'Yesterday, 16:10', 'icon' => 'book', 'tone' => 'blue'],
                    ['title' => 'Bus route reminder', 'copy' => 'Route 04 pickup is scheduled for 07:10 tomorrow morning.', 'time' => '18 Oct 2026', 'icon' => 'branch', 'tone' => 'green'],
                ],
                'nav' => [
                    ['label' => 'Home', 'icon' => 'school', 'screen' => 'dashboard'],
                    ['label' => 'Activity', 'icon' => 'chart', 'screen' => 'attendance'],
                    ['label' => 'Inbox', 'icon' => 'bell', 'screen' => 'communication'],
                    ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile'],
                ],
                'screenNav' => [
                    ['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard'],
                    ['label' => 'Child profile', 'icon' => 'student', 'screen' => 'child-profile'],
                    ['label' => 'Attendance', 'icon' => 'chart', 'screen' => 'attendance'],
                    ['label' => 'Fees', 'icon' => 'calculator', 'screen' => 'fees'],
                    ['label' => 'Examination', 'icon' => 'graduation', 'screen' => 'examination'],
                    ['label' => 'Homework', 'icon' => 'book', 'screen' => 'homework'],
                    ['label' => 'Transport', 'icon' => 'branch', 'screen' => 'transport'],
                    ['label' => 'Leave', 'icon' => 'calendar', 'screen' => 'leave'],
                    ['label' => 'Communication', 'icon' => 'bell', 'screen' => 'communication'],
                    ['label' => 'Marketplace', 'icon' => 'store', 'screen' => 'marketplace'],
                    ['label' => 'Profile', 'icon' => 'settings', 'screen' => 'profile'],
                ],
            ],
            'student' => [
                'portalLabel' => 'Student Portal',
                'portalDescription' => 'Your classes, learning and school updates in one place.',
                'eyebrow' => 'Learner space',
                'name' => 'Student A',
                'greeting' => 'Welcome back',
                'welcomeCopy' => 'Ready to learn?',
                'initials' => 'SA',
                'accent' => 'blue',
                'child' => ['name' => 'Student A', 'class' => 'Class 10 – Section A', 'initials' => 'SA'],
                'stats' => [
                    ['value' => '96%', 'label' => 'Attendance', 'hint' => 'Great consistency', 'icon' => 'chart', 'tone' => 'purple'],
                    ['value' => '4', 'label' => 'Homework', 'hint' => 'Due this week', 'icon' => 'book', 'tone' => 'blue'],
                    ['value' => 'A', 'label' => 'Latest grade', 'hint' => 'Term 2 results', 'icon' => 'graduation', 'tone' => 'green'],
                ],
                'classes' => [
                    ['subject' => 'Mathematics', 'time' => '9:00 AM', 'teacher' => 'Mr. Daniel', 'room' => 'Room B-204', 'icon' => 'chart', 'tone' => 'purple'],
                    ['subject' => 'Science', 'time' => '10:00 AM', 'teacher' => 'Ms. Perera', 'room' => 'Lab 2', 'icon' => 'report', 'tone' => 'green'],
                    ['subject' => 'English', 'time' => '11:00 AM', 'teacher' => 'Mrs. Silva', 'room' => 'Room B-204', 'icon' => 'book', 'tone' => 'blue'],
                ],
                'learning' => [
                    ['label' => 'Homework', 'hint' => '4 due this week', 'icon' => 'book', 'tone' => 'purple'],
                    ['label' => 'Courses', 'hint' => '6 active courses', 'icon' => 'graduation', 'tone' => 'blue'],
                    ['label' => 'Exams', 'hint' => 'Next exam in 12 days', 'icon' => 'calendar', 'tone' => 'orange'],
                    ['label' => 'Library', 'hint' => '2 books issued', 'icon' => 'store', 'tone' => 'green'],
                ],
                'nav' => [
                    ['label' => 'Home', 'icon' => 'school', 'screen' => 'dashboard'],
                    ['label' => 'Classes', 'icon' => 'calendar', 'screen' => 'timetable'],
                    ['label' => 'Inbox', 'icon' => 'bell', 'screen' => 'notifications'],
                    ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile'],
                ],
                'screenNav' => [
                    ['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard'],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'screen' => 'timetable'],
                    ['label' => 'Homework', 'icon' => 'book', 'screen' => 'homework'],
                    ['label' => 'Assignment submission', 'icon' => 'upload', 'screen' => 'assignment-submission'],
                    ['label' => 'Courses', 'icon' => 'graduation', 'screen' => 'courses'],
                    ['label' => 'Study materials', 'icon' => 'report', 'screen' => 'study-materials'],
                    ['label' => 'Online examination', 'icon' => 'clock', 'screen' => 'online-examination'],
                    ['label' => 'Results', 'icon' => 'chart', 'screen' => 'results'],
                    ['label' => 'Library', 'icon' => 'book', 'screen' => 'library'],
                    ['label' => 'Calendar', 'icon' => 'calendar', 'screen' => 'calendar'],
                    ['label' => 'Notifications', 'icon' => 'bell', 'screen' => 'notifications'],
                    ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile'],
                ],
            ],
            'teacher' => [
                'portalLabel' => 'Teacher Portal',
                'portalDescription' => 'Plan lessons, support learners and stay on top of today.',
                'eyebrow' => 'Teaching space',
                'name' => 'Ms. Anjali Fernando',
                'greeting' => 'Good morning',
                'welcomeCopy' => 'Your classes are ready for today.',
                'initials' => 'AF',
                'accent' => 'green',
                'child' => ['name' => 'Ms. Anjali Fernando', 'class' => 'Mathematics · Grade 10', 'initials' => 'AF'],
                'stats' => [
                    ['value' => '5', 'label' => 'Classes today', 'hint' => 'First class at 9:00 AM', 'icon' => 'calendar', 'tone' => 'purple'],
                    ['value' => '168', 'label' => 'Students', 'hint' => 'Across 5 sections', 'icon' => 'users', 'tone' => 'blue'],
                    ['value' => '12', 'label' => 'Pending tasks', 'hint' => 'Marks and homework', 'icon' => 'report', 'tone' => 'orange'],
                    ['value' => '3', 'label' => 'New messages', 'hint' => 'Since yesterday', 'icon' => 'bell', 'tone' => 'green'],
                ],
                'classes' => [
                    ['subject' => 'Mathematics', 'time' => '9:00 AM', 'teacher' => 'Class 10-A', 'room' => 'Room B-204', 'icon' => 'chart', 'tone' => 'purple'],
                    ['subject' => 'Mathematics', 'time' => '10:00 AM', 'teacher' => 'Class 10-B', 'room' => 'Room B-205', 'icon' => 'chart', 'tone' => 'blue'],
                    ['subject' => 'Mathematics', 'time' => '1:00 PM', 'teacher' => 'Class 9-A', 'room' => 'Room B-103', 'icon' => 'chart', 'tone' => 'green'],
                ],
                'learning' => [
                    ['label' => 'Attendance', 'hint' => 'Mark today’s classes', 'icon' => 'check', 'tone' => 'purple'],
                    ['label' => 'Homework', 'hint' => 'Review 8 submissions', 'icon' => 'book', 'tone' => 'blue'],
                    ['label' => 'Marks', 'hint' => '12 entries pending', 'icon' => 'report', 'tone' => 'orange'],
                    ['label' => 'Messages', 'hint' => '3 unread messages', 'icon' => 'bell', 'tone' => 'green'],
                ],
                'nav' => [
                    ['label' => 'Home', 'icon' => 'school', 'screen' => 'dashboard'],
                    ['label' => 'Classes', 'icon' => 'calendar', 'screen' => 'timetable'],
                    ['label' => 'Inbox', 'icon' => 'bell', 'screen' => 'communication'],
                    ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile'],
                ],
                'screenNav' => [
                    ['label' => 'Dashboard', 'icon' => 'school', 'screen' => 'dashboard'],
                    ['label' => 'My classes', 'icon' => 'school', 'screen' => 'my-classes'],
                    ['label' => 'Student list', 'icon' => 'student', 'screen' => 'student-list'],
                    ['label' => 'Attendance', 'icon' => 'check', 'screen' => 'attendance'],
                    ['label' => 'Homework', 'icon' => 'book', 'screen' => 'homework'],
                    ['label' => 'Lesson planning', 'icon' => 'calendar', 'screen' => 'lesson-planning'],
                    ['label' => 'Timetable', 'icon' => 'calendar', 'screen' => 'timetable'],
                    ['label' => 'Marks entry', 'icon' => 'report', 'screen' => 'marks-entry'],
                    ['label' => 'Leave', 'icon' => 'calendar', 'screen' => 'leave'],
                    ['label' => 'Communication', 'icon' => 'bell', 'screen' => 'communication'],
                    ['label' => 'Payslips', 'icon' => 'calculator', 'screen' => 'payslips'],
                    ['label' => 'Profile', 'icon' => 'student', 'screen' => 'profile'],
                ],
            ],
        ];
    }
}
