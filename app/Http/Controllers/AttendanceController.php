<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\SchoolAdminNavigation;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly SchoolAdminNavigation $navigation)
    {
    }

    public function index(): View
    {
        return $this->render('student');
    }

    public function student(): View
    {
        return $this->render('student');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    private function render(string $screen): View
    {
        return view('attendance.index', [
            'school' => new School([
                'name' => 'Northbridge Academy',
                'branches_count' => 3,
                'students_count' => 1240,
                'staff_count' => 86,
            ]),
            'screen' => $screen,
            'activeSidebarKey' => 'attendance',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'attendanceDate' => '21 October 2026',
            'attendanceDateInput' => '2026-10-21',
            'className' => 'Class 10',
            'section' => 'A',
            'period' => 'Period 1 · Mathematics',
            'workflow' => [
                'status' => 'Draft',
                'tone' => 'pending',
                'lastSaved' => 'Today, 09:36 by Alex Silva',
                'reviewer' => 'Principal · Northbridge Academy',
            ],
            'students' => [
                ['name' => 'Student A', 'initials' => 'SA', 'roll' => '1', 'status' => 'Present', 'tone' => 'active', 'remarks' => ''],
                ['name' => 'Student B', 'initials' => 'SB', 'roll' => '2', 'status' => 'Present', 'tone' => 'active', 'remarks' => ''],
                ['name' => 'Student C', 'initials' => 'SC', 'roll' => '3', 'status' => 'Present', 'tone' => 'active', 'remarks' => ''],
                ['name' => 'Student D', 'initials' => 'SD', 'roll' => '4', 'status' => 'Present', 'tone' => 'active', 'remarks' => ''],
                ['name' => 'Student E', 'initials' => 'SE', 'roll' => '5', 'status' => 'Absent', 'tone' => 'warning', 'remarks' => 'Parent notified'],
                ['name' => 'Student F', 'initials' => 'SF', 'roll' => '6', 'status' => 'Leave', 'tone' => 'information', 'remarks' => 'Medical leave'],
            ],
            'dailyClasses' => [
                ['class' => 'Class 10 · A', 'teacher' => 'Ms. Anjali Fernando', 'students' => '30', 'present' => '28', 'absent' => '1', 'leave' => '1', 'rate' => '93%', 'tone' => 'active'],
                ['class' => 'Class 10 · B', 'teacher' => 'Mr. Daniel Silva', 'students' => '28', 'present' => '27', 'absent' => '1', 'leave' => '0', 'rate' => '96%', 'tone' => 'active'],
                ['class' => 'Class 9 · A', 'teacher' => 'Ms. Priyanka Perera', 'students' => '29', 'present' => '26', 'absent' => '2', 'leave' => '1', 'rate' => '90%', 'tone' => 'warning'],
                ['class' => 'Class 9 · B', 'teacher' => 'Mrs. Maya Silva', 'students' => '28', 'present' => '27', 'absent' => '0', 'leave' => '1', 'rate' => '96%', 'tone' => 'active'],
                ['class' => 'Class 8 · A', 'teacher' => 'Mr. Ruwan Dias', 'students' => '27', 'present' => '25', 'absent' => '1', 'leave' => '1', 'rate' => '93%', 'tone' => 'active'],
            ],
            'monthlyDays' => [
                ['day' => '01', 'weekday' => 'Thu', 'rate' => '96%', 'present' => '1192', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '02', 'weekday' => 'Fri', 'rate' => '94%', 'present' => '1163', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '03', 'weekday' => 'Sat', 'rate' => '—', 'present' => '—', 'status' => 'Weekend', 'tone' => 'weekend'],
                ['day' => '04', 'weekday' => 'Sun', 'rate' => '—', 'present' => '—', 'status' => 'Weekend', 'tone' => 'weekend'],
                ['day' => '05', 'weekday' => 'Mon', 'rate' => '95%', 'present' => '1178', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '06', 'weekday' => 'Tue', 'rate' => '92%', 'present' => '1141', 'status' => 'Watch', 'tone' => 'watch'],
                ['day' => '07', 'weekday' => 'Wed', 'rate' => '94%', 'present' => '1165', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '08', 'weekday' => 'Thu', 'rate' => '93%', 'present' => '1152', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '09', 'weekday' => 'Fri', 'rate' => '91%', 'present' => '1128', 'status' => 'Watch', 'tone' => 'watch'],
                ['day' => '10', 'weekday' => 'Sat', 'rate' => '—', 'present' => '—', 'status' => 'Weekend', 'tone' => 'weekend'],
                ['day' => '11', 'weekday' => 'Sun', 'rate' => '—', 'present' => '—', 'status' => 'Weekend', 'tone' => 'weekend'],
                ['day' => '12', 'weekday' => 'Mon', 'rate' => '95%', 'present' => '1178', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '13', 'weekday' => 'Tue', 'rate' => '97%', 'present' => '1203', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '14', 'weekday' => 'Wed', 'rate' => '94%', 'present' => '1166', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '15', 'weekday' => 'Thu', 'rate' => '93%', 'present' => '1152', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '16', 'weekday' => 'Fri', 'rate' => '90%', 'present' => '1116', 'status' => 'Watch', 'tone' => 'watch'],
                ['day' => '17', 'weekday' => 'Sat', 'rate' => '—', 'present' => '—', 'status' => 'Weekend', 'tone' => 'weekend'],
                ['day' => '18', 'weekday' => 'Sun', 'rate' => '—', 'present' => '—', 'status' => 'Weekend', 'tone' => 'weekend'],
                ['day' => '19', 'weekday' => 'Mon', 'rate' => '95%', 'present' => '1178', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '20', 'weekday' => 'Tue', 'rate' => '96%', 'present' => '1190', 'status' => 'Good', 'tone' => 'good'],
                ['day' => '21', 'weekday' => 'Wed', 'rate' => '95%', 'present' => '1173', 'status' => 'Today', 'tone' => 'today'],
                ['day' => '22', 'weekday' => 'Thu', 'rate' => '—', 'present' => '—', 'status' => 'Upcoming', 'tone' => 'upcoming'],
                ['day' => '23', 'weekday' => 'Fri', 'rate' => '—', 'present' => '—', 'status' => 'Upcoming', 'tone' => 'upcoming'],
            ],
            'staffAttendance' => [
                ['name' => 'Alex Silva', 'initials' => 'AS', 'role' => 'School administrator', 'department' => 'Administration', 'checkIn' => '07:42', 'status' => 'Present', 'tone' => 'active'],
                ['name' => 'Anjali Fernando', 'initials' => 'AF', 'role' => 'Class teacher · Grade 10', 'department' => 'Academics', 'checkIn' => '07:48', 'status' => 'Present', 'tone' => 'active'],
                ['name' => 'Daniel Silva', 'initials' => 'DS', 'role' => 'Class teacher · Grade 10', 'department' => 'Academics', 'checkIn' => '08:11', 'status' => 'Late', 'tone' => 'warning'],
                ['name' => 'Priyanka Perera', 'initials' => 'PP', 'role' => 'Science teacher', 'department' => 'Academics', 'checkIn' => '07:39', 'status' => 'Present', 'tone' => 'active'],
                ['name' => 'Maya Silva', 'initials' => 'MS', 'role' => 'English teacher', 'department' => 'Academics', 'checkIn' => '—', 'status' => 'On leave', 'tone' => 'information'],
                ['name' => 'Ruwan Dias', 'initials' => 'RD', 'role' => 'Transport coordinator', 'department' => 'Operations', 'checkIn' => '08:04', 'status' => 'Present', 'tone' => 'active'],
            ],
            'correctionRequests' => [
                ['number' => 'COR-1024', 'requester' => 'Ms. Anjali Fernando', 'subject' => 'Student E · Class 10-A', 'date' => '21 Oct 2026', 'change' => 'Absent → Present', 'reason' => 'Attendance marked before late arrival', 'status' => 'Pending review', 'tone' => 'pending'],
                ['number' => 'COR-1023', 'requester' => 'Mr. Daniel Silva', 'subject' => 'Student B · Class 10-B', 'date' => '20 Oct 2026', 'change' => 'Absent → Leave', 'reason' => 'Medical note received after submission', 'status' => 'Pending review', 'tone' => 'pending'],
                ['number' => 'COR-1022', 'requester' => 'Ms. Priyanka Perera', 'subject' => 'Student C · Class 9-A', 'date' => '18 Oct 2026', 'change' => 'Leave → Present', 'reason' => 'Student attended the afternoon session', 'status' => 'Approved', 'tone' => 'approved'],
                ['number' => 'COR-1021', 'requester' => 'Mrs. Maya Silva', 'subject' => 'Student F · Class 9-B', 'date' => '17 Oct 2026', 'change' => 'Present → Absent', 'reason' => 'Duplicate marking corrected', 'status' => 'Rejected', 'tone' => 'inactive'],
            ],
            'leaveApprovals' => [
                ['name' => 'Student F', 'initials' => 'SF', 'role' => 'Class 10-A · Student', 'type' => 'Medical leave', 'dates' => '21–22 Oct 2026', 'days' => '2 days', 'requestedBy' => 'Anoma Perera', 'status' => 'Pending', 'tone' => 'pending'],
                ['name' => 'Maya Silva', 'initials' => 'MS', 'role' => 'English teacher', 'type' => 'Personal leave', 'dates' => '21 Oct 2026', 'days' => '1 day', 'requestedBy' => 'Maya Silva', 'status' => 'Pending', 'tone' => 'pending'],
                ['name' => 'Student C', 'initials' => 'SC', 'role' => 'Class 9-A · Student', 'type' => 'Medical leave', 'dates' => '18 Oct 2026', 'days' => '1 day', 'requestedBy' => 'Ruwan Perera', 'status' => 'Approved', 'tone' => 'approved'],
                ['name' => 'Daniel Silva', 'initials' => 'DS', 'role' => 'Class teacher', 'type' => 'Emergency leave', 'dates' => '16 Oct 2026', 'days' => '1 day', 'requestedBy' => 'Daniel Silva', 'status' => 'Approved', 'tone' => 'approved'],
                ['name' => 'Student D', 'initials' => 'SD', 'role' => 'Class 8-A · Student', 'type' => 'Family event', 'dates' => '15–16 Oct 2026', 'days' => '2 days', 'requestedBy' => 'Shan Perera', 'status' => 'Rejected', 'tone' => 'inactive'],
            ],
            'reportRows' => [
                ['label' => 'Overall attendance', 'value' => '94.6%', 'change' => '+1.8%', 'copy' => 'Compared with September', 'tone' => 'green'],
                ['label' => 'Students below 85%', 'value' => '38', 'change' => '−6', 'copy' => 'Needs class teacher follow-up', 'tone' => 'orange'],
                ['label' => 'Unapproved absences', 'value' => '24', 'change' => '−12%', 'copy' => 'Across all branches', 'tone' => 'blue'],
                ['label' => 'Staff attendance', 'value' => '95.3%', 'change' => '+0.6%', 'copy' => '86 staff members', 'tone' => 'purple'],
            ],
            'notificationHistory' => [
                ['title' => 'Daily absence alert', 'recipient' => 'Parents of 42 students', 'channel' => 'SMS + push', 'sent' => '21 Oct 2026 · 10:15', 'delivered' => '41 / 42 delivered', 'status' => 'Delivered', 'tone' => 'approved'],
                ['title' => 'Leave request update', 'recipient' => 'Anoma Perera', 'channel' => 'Email', 'sent' => '21 Oct 2026 · 09:48', 'delivered' => 'Opened 09:52', 'status' => 'Delivered', 'tone' => 'approved'],
                ['title' => 'Monthly attendance summary', 'recipient' => 'All parents · 1,240', 'channel' => 'Email + app', 'sent' => '01 Oct 2026 · 08:00', 'delivered' => '1,235 delivered', 'status' => 'Delivered', 'tone' => 'approved'],
                ['title' => 'Correction request update', 'recipient' => 'Anjali Fernando', 'channel' => 'In-app', 'sent' => '30 Sep 2026 · 16:22', 'delivered' => 'Awaiting read', 'status' => 'Pending', 'tone' => 'pending'],
                ['title' => 'Attendance alert', 'recipient' => 'Parents of Student D', 'channel' => 'SMS', 'sent' => '29 Sep 2026 · 09:12', 'delivered' => 'Number unreachable', 'status' => 'Failed', 'tone' => 'warning'],
            ],
        ]);
    }
}
