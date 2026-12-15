<?php

namespace App\Http\Controllers;

use App\Models\AcademicClass;
use App\Models\AdmissionApplication;
use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Models\User;
use App\Services\AdmissionManagementService;
use App\Services\SchoolAdmin\AuditService;
use App\Support\AdmissionFormConfiguration;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdmissionController extends Controller
{
    public function __construct(
        private readonly AdmissionFormConfiguration $formConfiguration,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function index(): View
    {
        return $this->render('applications');
    }

    public function show(string $screen): View
    {
        return $this->render($screen);
    }

    public function create(): View
    {
        return $this->render('create');
    }

    public function storeApplication(Request $request, AdmissionManagementService $admissions, AuditService $audit): RedirectResponse
    {
        $school = $this->workspace->current();
        $actor = $request->user();
        abort_unless($school->exists && $actor instanceof User, 422, 'Select an active school workspace before saving an application.');

        $action = $request->input('_action', 'submit');
        abort_unless(in_array($action, ['draft', 'submit'], true), 422, 'The application action is invalid.');
        $request->merge([
            'class_name' => $request->input('class'),
            'form_data' => $this->formData($request, $school),
        ]);

        $rules = $this->formConfiguration->applicationRules($school);
        $rules['class_name'][] = Rule::exists('academic_classes', 'name')
            ->where('school_id', $school->getKey())
            ->where('is_active', true);
        foreach ($this->documentFields($school) as $field) {
            $rules[$field['name']] = [
                $action === 'submit' && $field['required'] ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:10240',
            ];
        }
        if ($action === 'draft') {
            $rules = collect($rules)->map(fn (array $fieldRules): array => array_map(
                fn ($rule): mixed => $rule === 'required' ? 'nullable' : $rule,
                $fieldRules,
            ))->all();
        }

        $data = $request->validate($rules);
        unset($data['admission_date']);
        $data['branch_id'] = $school->branches()->where('is_active', true)->value('id');
        $data['academic_year_id'] = $school->academicYears()->where('is_current', true)->value('id');
        $data['documents'] = collect($this->documentFields($school))
            ->map(fn (array $field): ?array => $request->file($field['name']) instanceof UploadedFile
                ? ['type' => $field['name'], 'file' => $request->file($field['name'])]
                : null)
            ->filter()
            ->values()
            ->all();

        $application = $admissions->createApplication($school, $data, $actor);
        if ($action === 'submit') {
            $application = $admissions->submit($school, $application->getKey(), $actor);
        }
        $audit->record($school, $action === 'submit' ? 'admission_application.submitted' : 'admission_application.created', AdmissionApplication::class, $application->getKey(), ['application_number' => $application->application_number]);

        return redirect()
            ->route('school-admin.admissions.details', ['application' => $application->application_number])
            ->with('status', $action === 'submit' ? 'Application submitted for review.' : 'Application draft saved.');
    }

    public function approveApplication(string $application, Request $request, AdmissionManagementService $admissions, AuditService $audit): RedirectResponse
    {
        return $this->decideApplication($application, $request, $admissions, $audit, true);
    }

    public function rejectApplication(string $application, Request $request, AdmissionManagementService $admissions, AuditService $audit): RedirectResponse
    {
        return $this->decideApplication($application, $request, $admissions, $audit, false);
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

            'formSections' => $this->formSections($school),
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

    private function formSections(School $school): array
    {
        $classOptions = $school->exists
            ? $school->academicClasses()->where('is_active', true)->orderBy('name')->pluck('name')->all()
            : [];
        $sectionOptions = $school->exists
            ? $school->academicClasses()->with('sections:id,academic_class_id,name')->get()->flatMap(fn ($class) => $class->sections->pluck('name'))->filter()->unique()->sort()->values()->all()
            : [];

        return collect($this->formConfiguration->sections($school))->map(function (array $section) use ($classOptions, $sectionOptions): array {
            $section['fields'] = collect($section['fields'])->map(function (array $field) use ($classOptions, $sectionOptions): array {
                if ($field['name'] === 'class' && $classOptions !== []) {
                    $field['options'] = $classOptions;
                }
                if ($field['name'] === 'class' && $classOptions === []) {
                    $field['options'] = [];
                }
                if ($field['name'] === 'section' && $sectionOptions !== []) {
                    $field['options'] = $sectionOptions;
                }

                return $field;
            })->all();

            return $section;
        })->all();
    }

    /**
     * @return array<int, array{name: string, required: bool, type: string}>
     */
    private function documentFields(School $school): array
    {
        return collect($this->formConfiguration->sections($school))
            ->flatMap(fn (array $section): array => $section['fields'])
            ->filter(fn (array $field): bool => ($field['type'] ?? null) === 'file' && ($field['visible'] ?? false))
            ->map(fn (array $field): array => [
                'name' => $field['name'],
                'required' => (bool) ($field['required'] ?? false),
                'type' => $field['type'],
            ])
            ->values()
            ->all();
    }

    private function formData(Request $request, School $school): array
    {
        $builtIn = ['first_name', 'last_name', 'date_of_birth', 'gender', 'blood_group', 'admission_date', 'class', 'class_name', 'guardian_name', 'guardian_phone', 'guardian_email'];

        return collect($this->formConfiguration->sections($school))
            ->flatMap(fn (array $section): array => $section['fields'])
            ->filter(fn (array $field): bool => ($field['type'] ?? null) !== 'file' && ! in_array($field['name'], $builtIn, true))
            ->mapWithKeys(fn (array $field): array => [$field['name'] => $request->input($field['name'])])
            ->filter(fn ($value): bool => $value !== null && $value !== '')
            ->all();
    }

    private function decideApplication(string $applicationNumber, Request $request, AdmissionManagementService $admissions, AuditService $audit, bool $approve): RedirectResponse
    {
        $school = $this->workspace->current();
        $actor = $request->user();
        abort_unless($school->exists && $actor instanceof User, 422, 'Select an active school workspace before reviewing an application.');
        $data = $request->validate(['reason' => [$approve ? 'nullable' : 'required', 'string', 'max:2000']]);
        $application = $school->admissionApplications()->where('application_number', $applicationNumber)->firstOrFail();

        if ($approve) {
            $updated = $admissions->approve($school, $application->getKey(), $actor, $data['reason'] ?? null);
            $message = $updated->status === 'waitlisted' ? 'Application approved to the waiting list.' : 'Application approved.';
            $action = 'admission_application.approved';
        } else {
            $updated = $admissions->reject($school, $application->getKey(), $actor, $data['reason']);
            $message = 'Application rejected.';
            $action = 'admission_application.rejected';
        }
        $audit->record($school, $action, AdmissionApplication::class, $updated->getKey(), ['application_number' => $updated->application_number]);

        return redirect()->route('school-admin.admissions.screen', ['screen' => 'approvals'])->with('status', $message);
    }

    private function pipeline(School $school): array
    {
        $enquiries = $school->exists ? $school->admissionEnquiries()->count() : 0;
        $statusCounts = $school->exists
            ? $school->admissionApplications()->selectRaw('status, COUNT(*) as aggregate_count')->groupBy('status')->pluck('aggregate_count', 'status')
            : collect();
        $applications = (int) $statusCounts->sum();
        $underReview = (int) ($statusCounts['submitted'] ?? 0) + (int) ($statusCounts['under_review'] ?? 0);
        $confirmed = (int) ($statusCounts['approved'] ?? 0);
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
        $enquiryCount = $school->exists ? $school->admissionEnquiries()->count() : 0;
        $statusCounts = $school->exists
            ? $school->admissionApplications()->selectRaw('status, COUNT(*) as aggregate_count')->groupBy('status')->pluck('aggregate_count', 'status')
            : collect();
        $classCount = $school->exists ? $school->academicClasses()->count() : 0;

        return [
            ['icon' => 'users', 'tone' => 'blue', 'value' => $enquiryCount, 'label' => 'Total enquiries', 'change' => 'Live records'],
            ['icon' => 'report', 'tone' => 'purple', 'value' => (int) $statusCounts->sum(), 'label' => 'Applications', 'change' => 'Live records'],
            ['icon' => 'graduation', 'tone' => 'green', 'value' => (int) ($statusCounts['approved'] ?? 0), 'label' => 'Admissions confirmed', 'change' => 'Approved applications'],
            ['icon' => 'school', 'tone' => 'orange', 'value' => $classCount, 'label' => 'Configured classes', 'change' => 'From academic setup'],
        ];
    }

    private function enquiries(School $school): array
    {
        if (! $school->exists) {
            return [];
        }

        return $school->admissionEnquiries()->latest()->limit(10)->get()->map(fn (AdmissionEnquiry $enquiry): array => [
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

        return $school->admissionApplications()->latest()->limit(10)->get()->map(fn (AdmissionApplication $application): array => [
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

        return $school->admissionApplications()->whereIn('status', ['submitted', 'under_review'])->latest()->limit(10)->get()->map(fn (AdmissionApplication $application): array => [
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

        $classes = $school->academicClasses()->withCount('sections')->get();
        $enrolledByClass = $classes->isEmpty() ? collect() : $school->students()
            ->whereIn('class_name', $classes->pluck('name'))
            ->selectRaw('class_name, COUNT(*) as aggregate_count')
            ->groupBy('class_name')
            ->pluck('aggregate_count', 'class_name');

        return $classes->map(function (AcademicClass $class) use ($enrolledByClass): array {
            $enrolled = (int) ($enrolledByClass[$class->name] ?? 0);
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
        $record = $school->exists ? $school->admissionApplications()->with('statusHistory')->where('application_number', $number)->first() : null;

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
            'class' => $record->class_name ?: '—', 'section' => data_get($record->form_data, 'section', data_get($record->metadata, 'section', '—')),
            'date_of_birth' => $record->date_of_birth?->format('d F Y') ?: '—', 'gender' => $record->gender ?: '—',
            'admission_date' => data_get($record->form_data, 'admission_date', data_get($record->metadata, 'admission_date', '—')), 'guardian' => $record->guardian_name ?: '—',
            'relationship' => data_get($record->form_data, 'relationship', data_get($record->metadata, 'guardian_relationship', 'Guardian')), 'phone' => $record->guardian_phone ?: '—',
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
            'timeline' => $this->applicationTimeline($record),
        ];
    }

    /**
     * @return array<int, array{date: string, title: string, copy: string}>
     */
    private function applicationTimeline(AdmissionApplication $application): array
    {
        if ($application->statusHistory->isEmpty()) {
            return collect(data_get($application->metadata, 'timeline', []))->map(fn (array $event): array => [
                'date' => $event['date'] ?? '—',
                'title' => $event['title'] ?? 'Application update',
                'copy' => $event['copy'] ?? '',
            ])->all();
        }

        return $application->statusHistory
            ->sortBy('created_at')
            ->map(fn ($event): array => [
                'date' => $event->created_at?->format('d M Y H:i') ?: '—',
                'title' => $this->applicationTimelineTitle($event->to_status),
                'copy' => $event->note ?: 'Status updated to '.ucfirst(str_replace('_', ' ', $event->to_status)).'.',
            ])
            ->values()
            ->all();
    }

    private function applicationTimelineTitle(?string $status): string
    {
        return match ($status) {
            'draft' => 'Application draft created',
            'submitted' => 'Application submitted',
            'under_review' => 'Application under review',
            'approved' => 'Application approved',
            'waitlisted' => 'Application waitlisted',
            'enrolled' => 'Student admitted',
            'rejected' => 'Application rejected',
            'cancelled' => 'Application cancelled',
            default => 'Application status updated',
        };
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
