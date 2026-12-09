<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\AdmissionApplication;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Services\SchoolAdmin\AuditService;
use App\Support\AdmissionFormConfiguration;
use App\Support\SchoolAdminNavigation;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdmissionController extends Controller
{
    public function __construct(
        private readonly SchoolAdminNavigation $navigation,
        private readonly AdmissionFormConfiguration $formConfiguration,
        private readonly SchoolWorkspace $workspace,
    ) {}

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

    public function storeEnquiry(Request $request, AuditService $audit): RedirectResponse
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 422, 'Select an active school workspace before saving an enquiry.');

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'guardian_contact' => ['required', 'string', 'max:80'],
            'class_name' => ['required', 'string', 'max:80'],
            'source' => ['required', 'string', 'max:50'],
            'follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $enquiry = DB::transaction(function () use ($school, $data): AdmissionEnquiry {
            return $school->admissionEnquiries()->create([
                'name' => trim($data['first_name'].' '.($data['last_name'] ?? '')),
                'contact' => $data['guardian_contact'],
                'class_name' => $data['class_name'],
                'source' => $data['source'],
                'follow_up_at' => $data['follow_up_at'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'new',
            ]);
        });

        $audit->record($school, 'admission_enquiry.created', AdmissionEnquiry::class, $enquiry->getKey());

        return redirect()
            ->route('school-admin.admissions.screen', ['screen' => 'enquiries'])
            ->with('status', 'Enquiry saved to the admissions queue.');
    }

    public function details(string $application): View
    {
        return $this->render('details', ['application' => $this->application($this->workspace->current(), $application)]);
    }

    public function receipt(string $application): View
    {
        return $this->render('receipt', ['application' => $this->application($this->workspace->current(), $application)]);
    }

    private function render(string $screen, array $extra = []): View
    {
        $school = $this->workspace->current();

        return view('admission.index', array_merge([
            'school' => $school,
            'screen' => $screen,
            'activeSidebarKey' => 'admission',
            'sidebarGroups' => $this->navigation->visibleGroups($this->navigation->groups()),
            'formSections' => $this->formConfiguration->sections($school),
            'metrics' => $this->metrics($school),
            'enquiries' => $this->enquiries($school),
            'applications' => $this->applications($school),
            'approvalRequests' => $this->approvalRequests($school),
            'vacancies' => $this->vacancies($school),
            'waitingList' => [],
            'pipeline' => $this->pipeline($school),
            'academicYear' => $this->academicYear($school),
            'classOptions' => $school->exists ? $school->academicClasses()->orderBy('name')->pluck('name')->all() : [],
        ], $extra));
    }

    private function pipeline(School $school): array
    {
        $enquiries = $school->exists ? $school->admissionEnquiries()->count() : 0;
        $applications = $school->exists ? $school->admissionApplications()->count() : 0;
        $underReview = $school->exists ? $school->admissionApplications()->whereIn('status', ['submitted', 'under_review'])->count() : 0;
        $confirmed = $school->exists ? $school->admissionApplications()->where('status', 'approved')->count() : 0;
        $maximum = max($enquiries, $applications, $underReview, $confirmed, 1);

        return [
            ['label' => 'Enquiries', 'value' => $enquiries, 'tone' => 'blue', 'icon' => 'users', 'width' => round(($enquiries / $maximum) * 100)],
            ['label' => 'Applications', 'value' => $applications, 'tone' => 'purple', 'icon' => 'report', 'width' => round(($applications / $maximum) * 100)],
            ['label' => 'Under review', 'value' => $underReview, 'tone' => 'orange', 'icon' => 'clock', 'width' => round(($underReview / $maximum) * 100)],
            ['label' => 'Confirmed', 'value' => $confirmed, 'tone' => 'green', 'icon' => 'check', 'width' => round(($confirmed / $maximum) * 100)],
        ];
    }

    private function academicYear(School $school): string
    {
        return $school->exists
            ? ($school->academicYears()->where('is_current', true)->value('name') ?: 'No academic year configured')
            : 'No academic year configured';
    }

    private function metrics(School $school): array
    {
        $enquiries = $school->exists ? $school->admissionEnquiries() : null;
        $applications = $school->exists ? $school->admissionApplications() : null;
        $classes = $school->exists ? $school->academicClasses() : null;

        return [
            ['icon' => 'users', 'tone' => 'blue', 'value' => $enquiries?->count() ?? 0, 'label' => 'Total enquiries', 'change' => 'Live records'],
            ['icon' => 'report', 'tone' => 'purple', 'value' => $applications?->count() ?? 0, 'label' => 'Applications', 'change' => 'Live records'],
            ['icon' => 'graduation', 'tone' => 'green', 'value' => $applications?->where('status', 'approved')->count() ?? 0, 'label' => 'Admissions confirmed', 'change' => 'Approved applications'],
            ['icon' => 'school', 'tone' => 'orange', 'value' => $classes?->count() ?? 0, 'label' => 'Configured classes', 'change' => 'From academic setup'],
        ];
    }

    private function enquiries(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return $school->admissionEnquiries()->latest()->get()->map(fn (AdmissionEnquiry $enquiry): array => [
            'name' => $enquiry->name,
            'initials' => $this->initials($enquiry->name),
            'contact' => $enquiry->contact ?: '—',
            'class' => $enquiry->class_name ?: '—',
            'source' => $enquiry->source ?: '—',
            'follow_up' => $enquiry->follow_up_at?->format('d M Y H:i') ?: 'Not scheduled',
            'status' => ucfirst(str_replace('_', ' ', $enquiry->status)),
            'tone' => $this->tone($enquiry->status),
        ])->all();
    }

    private function applications(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return $school->admissionApplications()->latest()->get()->map(fn (AdmissionApplication $application): array => [
            'number' => $application->application_number,
            'name' => trim($application->first_name.' '.($application->last_name ?? '')),
            'initials' => $this->initials($application->first_name.' '.($application->last_name ?? '')),
            'guardian' => $application->guardian_name ?: '—',
            'class' => $application->class_name ?: '—',
            'submitted' => $application->submitted_at?->format('d M Y H:i') ?: 'Draft',
            'status' => ucfirst(str_replace('_', ' ', $application->status)),
            'tone' => $this->tone($application->status),
        ])->all();
    }

    private function approvalRequests(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return $school->admissionApplications()->whereIn('status', ['submitted', 'under_review'])->latest()->get()->map(fn (AdmissionApplication $application): array => [
            'number' => $application->application_number,
            'name' => trim($application->first_name.' '.($application->last_name ?? '')),
            'initials' => $this->initials($application->first_name.' '.($application->last_name ?? '')),
            'class' => $application->class_name ?: '—',
            'submitted' => $application->submitted_at?->format('d M Y H:i') ?: '—',
            'documents' => count($application->documents ?? []).' files',
            'status' => ucfirst(str_replace('_', ' ', $application->status)),
            'tone' => 'pending',
        ])->all();
    }

    private function vacancies(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return $school->academicClasses()->withCount('sections')->get()->map(function (AcademicClass $class): array {
            $enrolled = $class->school->students()->where('class_name', $class->name)->count();
            $available = max((int) $class->capacity - $enrolled, 0);

            return [
                'class' => $class->name,
                'section' => $class->sections_count.' sections',
                'capacity' => (string) $class->capacity,
                'enrolled' => (string) $enrolled,
                'available' => (string) $available,
                'tone' => $available > 0 ? 'active' : 'warning',
            ];
        })->all();
    }

    private function application(School $school, string $number): array
    {
        $record = $school->exists ? $school->admissionApplications()->where('application_number', $number)->first() : null;

        if (! $record) {
            return [
                'number' => $number, 'name' => 'Application record', 'initials' => '—', 'class' => '—', 'section' => '—',
                'date_of_birth' => '—', 'gender' => '—', 'admission_date' => '—', 'guardian' => '—', 'relationship' => '—',
                'phone' => '—', 'email' => '—', 'payment' => '—', 'payment_method' => '—', 'payment_reference' => '—', 'payment_amount' => '—',
                'receipt_number' => '—', 'submitted_at' => '—', 'status' => 'Unavailable', 'tone' => 'inactive',
                'documents' => [], 'timeline' => [],
            ];
        }

        return [
            'number' => $record->application_number,
            'name' => trim($record->first_name.' '.($record->last_name ?? '')),
            'initials' => $this->initials($record->first_name.' '.($record->last_name ?? '')),
            'class' => $record->class_name ?: '—', 'section' => data_get($record->metadata, 'section', '—'),
            'date_of_birth' => $record->date_of_birth?->format('d F Y') ?: '—', 'gender' => $record->gender ?: '—',
            'admission_date' => data_get($record->metadata, 'admission_date', '—'), 'guardian' => $record->guardian_name ?: '—',
            'relationship' => data_get($record->metadata, 'guardian_relationship', 'Guardian'), 'phone' => $record->guardian_phone ?: '—',
            'email' => $record->guardian_email ?: '—', 'payment' => ucfirst($record->payment_status),
            'payment_method' => data_get($record->metadata, 'payment_method', 'Not recorded'),
            'payment_reference' => data_get($record->metadata, 'payment_reference', 'Not recorded'),
            'payment_amount' => data_get($record->metadata, 'payment_amount', 'Not recorded'),
            'receipt_number' => data_get($record->metadata, 'receipt_number', '—'),
            'submitted_at' => $record->submitted_at?->format('d M Y H:i') ?: 'Not submitted',
            'status' => ucfirst(str_replace('_', ' ', $record->status)), 'tone' => $this->tone($record->status),
            'documents' => collect($record->documents ?? [])->map(fn ($document): array => [
                'label' => $document['label'] ?? $document['name'] ?? 'Document',
                'status' => $document['status'] ?? 'Received', 'tone' => 'information',
            ])->all(),
            'timeline' => collect(data_get($record->metadata, 'timeline', []))->map(fn ($item): array => [
                'date' => $item['date'] ?? '—', 'title' => $item['title'] ?? 'Application update', 'copy' => $item['copy'] ?? '',
            ])->all(),
        ];
    }

    private function initials(string $name): string
    {
        return collect(explode(' ', trim($name)))->filter()->map(fn (string $part): string => strtoupper($part[0]))->take(2)->implode('') ?: '—';
    }

    private function tone(?string $status): string
    {
        return match ($status) {
            'approved', 'qualified', 'converted' => 'approved',
            'rejected', 'lost' => 'inactive',
            'under_review', 'submitted', 'pending' => 'pending',
            default => 'information',
        };
    }
}
