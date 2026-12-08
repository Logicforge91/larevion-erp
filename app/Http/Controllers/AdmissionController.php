<?php

namespace App\Http\Controllers;

use App\Models\School;
use App\Support\AdmissionFormConfiguration;
use App\Support\SchoolAdminNavigation;
use Illuminate\View\View;

class AdmissionController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly AdmissionFormConfiguration $formConfiguration,
    ) {
    }

    public function index(): View
    {
        return $this->render('dashboard');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    public function create(): View
    {
        return $this->render('create');
    }

    public function createEnquiry(): View
    {
        return $this->render('create-enquiry');
    }

    public function details(string $application): View
    {
        return $this->render('details', ['application' => $this->application($application)]);
    }

    public function receipt(string $application): View
    {
        return $this->render('receipt', ['application' => $this->application($application)]);
    }

    private function render(string $screen, array $extra = []): View
    {
        $school = new School([
            'name' => 'Northbridge Academy',
            'branches_count' => 3,
            'students_count' => 1240,
            'staff_count' => 86,
        ]);

        return view('admission.index', array_merge([
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'admission',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'formSections' => $this->formConfiguration->sections(),
            'metrics' => [
                ['icon' => 'users', 'tone' => 'blue', 'value' => '186', 'label' => 'Total enquiries', 'change' => '+12 this month'],
                ['icon' => 'report', 'tone' => 'purple', 'value' => '74', 'label' => 'Applications', 'change' => '18 under review'],
                ['icon' => 'graduation', 'tone' => 'green', 'value' => '42', 'label' => 'Admissions confirmed', 'change' => '+8 this term'],
                ['icon' => 'school', 'tone' => 'orange', 'value' => '28', 'label' => 'Open vacancies', 'change' => 'Across 6 classes'],
            ],
            'enquiries' => [
                ['name' => 'Amelia Perera', 'initials' => 'AP', 'contact' => '+94 77 314 8291', 'class' => 'Year 4', 'source' => 'Website', 'follow_up' => 'Today, 14:30', 'status' => 'Follow-up due', 'tone' => 'pending'],
                ['name' => 'Dilan Fernando', 'initials' => 'DF', 'contact' => 'dilan.family@example.com', 'class' => 'Year 8', 'source' => 'Referral', 'follow_up' => 'Tomorrow', 'status' => 'Contacted', 'tone' => 'active'],
                ['name' => 'Sofia Wijesinghe', 'initials' => 'SW', 'contact' => '+94 71 802 4412', 'class' => 'Year 1', 'source' => 'Open day', 'follow_up' => '24 Oct 2026', 'status' => 'New', 'tone' => 'information'],
                ['name' => 'Noah Silva', 'initials' => 'NS', 'contact' => 'silva.family@example.com', 'class' => 'Year 6', 'source' => 'Marketplace', 'follow_up' => '25 Oct 2026', 'status' => 'Qualified', 'tone' => 'approved'],
            ],
            'applications' => [
                ['number' => 'APP-2026-0042', 'name' => 'Maya Fernando', 'initials' => 'MF', 'guardian' => 'Nadeesha Fernando', 'class' => 'Year 7', 'submitted' => 'Today, 09:42', 'status' => 'Under review', 'tone' => 'pending'],
                ['number' => 'APP-2026-0041', 'name' => 'Leo Perera', 'initials' => 'LP', 'guardian' => 'Shan Perera', 'class' => 'Year 3', 'submitted' => 'Yesterday', 'status' => 'Approved', 'tone' => 'approved'],
                ['number' => 'APP-2026-0040', 'name' => 'Aisha Khan', 'initials' => 'AK', 'guardian' => 'Farah Khan', 'class' => 'Year 5', 'submitted' => '20 Oct 2026', 'status' => 'Documents needed', 'tone' => 'warning'],
                ['number' => 'APP-2026-0039', 'name' => 'Ethan Dias', 'initials' => 'ED', 'guardian' => 'Ruwan Dias', 'class' => 'Year 2', 'submitted' => '19 Oct 2026', 'status' => 'Rejected', 'tone' => 'inactive'],
                ['number' => 'APP-2026-0038', 'name' => 'Kiara Jayasinghe', 'initials' => 'KJ', 'guardian' => 'Mihiri Jayasinghe', 'class' => 'Year 8', 'submitted' => '18 Oct 2026', 'status' => 'Approved', 'tone' => 'approved'],
            ],
            'approvalRequests' => [
                ['number' => 'APP-2026-0042', 'name' => 'Maya Fernando', 'class' => 'Year 7', 'submitted' => 'Today, 09:42', 'documents' => '4 / 4', 'status' => 'Ready for review', 'tone' => 'pending'],
                ['number' => 'APP-2026-0037', 'name' => 'Arjun de Silva', 'class' => 'Year 6', 'submitted' => '21 Oct 2026', 'documents' => '3 / 4', 'status' => 'Missing document', 'tone' => 'warning'],
                ['number' => 'APP-2026-0034', 'name' => 'Ella Roberts', 'class' => 'Year 2', 'submitted' => '20 Oct 2026', 'documents' => '4 / 4', 'status' => 'Ready for review', 'tone' => 'pending'],
            ],
            'vacancies' => [
                ['class' => 'Year 1', 'section' => 'A · B', 'capacity' => '60', 'enrolled' => '52', 'available' => '8', 'tone' => 'green'],
                ['class' => 'Year 4', 'section' => 'A · B', 'capacity' => '60', 'enrolled' => '55', 'available' => '5', 'tone' => 'blue'],
                ['class' => 'Year 6', 'section' => 'A · B · C', 'capacity' => '90', 'enrolled' => '84', 'available' => '6', 'tone' => 'purple'],
                ['class' => 'Year 8', 'section' => 'A · B', 'capacity' => '60', 'enrolled' => '51', 'available' => '9', 'tone' => 'orange'],
            ],
            'waitingList' => [
                ['priority' => '01', 'name' => 'Aarav Senanayake', 'initials' => 'AS', 'class' => 'Year 5', 'score' => '92 / 100', 'added' => '18 Oct 2026', 'availability' => 'Next opening', 'tone' => 'approved'],
                ['priority' => '02', 'name' => 'Nethmi Rodrigo', 'initials' => 'NR', 'class' => 'Year 4', 'score' => '88 / 100', 'added' => '17 Oct 2026', 'availability' => 'Next opening', 'tone' => 'approved'],
                ['priority' => '03', 'name' => 'Oliver Joseph', 'initials' => 'OJ', 'class' => 'Year 8', 'score' => '84 / 100', 'added' => '15 Oct 2026', 'availability' => 'Review in 2 weeks', 'tone' => 'pending'],
                ['priority' => '04', 'name' => 'Hana Malik', 'initials' => 'HM', 'class' => 'Year 6', 'score' => '81 / 100', 'added' => '12 Oct 2026', 'availability' => 'Review in 2 weeks', 'tone' => 'pending'],
            ],
        ], $extra));
    }

    private function application(string $number): array
    {
        return [
            'number' => $number,
            'name' => 'Maya Fernando',
            'initials' => 'MF',
            'class' => 'Year 7',
            'section' => 'A',
            'date_of_birth' => '14 March 2014',
            'gender' => 'Female',
            'admission_date' => '04 January 2027',
            'guardian' => 'Nadeesha Fernando',
            'relationship' => 'Mother',
            'phone' => '+94 77 458 2109',
            'email' => 'nadeesha.fernando@example.com',
            'payment' => '₹2,500 · Paid',
            'status' => 'Under review',
            'tone' => 'pending',
            'documents' => [
                ['label' => 'Birth certificate', 'status' => 'Verified', 'tone' => 'approved'],
                ['label' => 'Student photo', 'status' => 'Verified', 'tone' => 'approved'],
                ['label' => 'Previous report card', 'status' => 'Received', 'tone' => 'information'],
                ['label' => 'Transfer certificate', 'status' => 'Pending review', 'tone' => 'pending'],
            ],
            'timeline' => [
                ['date' => 'Today, 09:42', 'title' => 'Application submitted', 'copy' => 'Nadeesha Fernando completed the online application.'],
                ['date' => 'Today, 10:05', 'title' => 'Documents verified', 'copy' => 'Three required documents passed the initial check.'],
                ['date' => 'Next step', 'title' => 'Admission approval', 'copy' => 'A reviewer will complete the verification checklist.'],
            ],
        ];
    }
}
