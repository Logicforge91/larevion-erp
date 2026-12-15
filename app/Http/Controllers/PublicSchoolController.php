<?php

namespace App\Http\Controllers;

use App\Models\AdmissionEnquiry;
use App\Models\School;
use App\Models\SchoolBranding;
use App\Models\Scopes\TenantScope;
use App\Services\SchoolAdmin\AuditService;
use App\Support\SchoolWorkspace;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class PublicSchoolController extends Controller
{
    public function __construct(private readonly SchoolWorkspace $workspace) {}

    public function index(Request $request, ?string $slug = null): View
    {
        $school = $this->school($slug);
        abort_if($slug && ! $school->exists, 404, 'This school is not available.');
        $data = $this->pageData($school, $slug);
        $section = $request->string('section')->toString();

        $data['activeSection'] = in_array($section, ['about', 'learning', 'branches', 'contact'], true)
            ? $section
            : 'home';

        return view('public-school.index', $data);
    }

    public function enquiry(?string $slug = null): View
    {
        $school = $this->school($slug);
        abort_if($slug && ! $school->exists, 404, 'This school is not available.');

        return view('public-school.enquiry', $this->pageData($school, $slug));
    }

    public function storeEnquiry(Request $request, AuditService $audit, ?string $slug = null): RedirectResponse
    {
        $school = $this->school($slug);
        abort_unless($school->exists, 404, 'This school is not available for enquiries.');

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_email' => ['nullable', 'email', 'max:150', 'required_without:guardian_phone'],
            'guardian_phone' => ['nullable', 'string', 'max:40', 'required_without:guardian_email'],
            'class_name' => ['required', 'string', 'max:80'],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where(fn ($query) => $query
                    ->where('school_id', $school->getKey())
                    ->where('is_active', true)),
            ],
            'message' => ['nullable', 'string', 'max:2000'],
            'privacy' => ['accepted'],
            'website' => ['prohibited'],
        ]);

        $enquiry = DB::transaction(function () use ($school, $data): AdmissionEnquiry {
            return $school->admissionEnquiries()->create([
                'branch_id' => $data['branch_id'] ?? null,
                'name' => trim($data['first_name'].' '.($data['last_name'] ?? '')),
                'guardian_name' => $data['guardian_name'],
                'contact' => collect([$data['guardian_email'] ?? null, $data['guardian_phone'] ?? null])
                    ->filter()
                    ->implode(' · '),
                'class_name' => $data['class_name'],
                'source' => 'public_website',
                'status' => 'new',
                'notes' => $data['message'] ?? null,
            ]);
        });

        $audit->record($school, 'admission_enquiry.created', AdmissionEnquiry::class, $enquiry->getKey(), [
            'source' => 'public_website',
        ]);

        $route = $slug ? 'school.public.enquiry.slug' : 'school.public.enquiry';
        $parameters = $slug ? ['slug' => $slug] : [];

        return redirect()
            ->route($route, $parameters)
            ->with('status', 'Thanks — your enquiry is with the admissions team.');
    }

    private function school(?string $slug): School
    {
        if ($slug) {
            try {
                $school = School::withoutGlobalScope(TenantScope::class)
                    ->where('slug', $slug)
                    ->where('status', 'active')
                    ->first();

                if ($school) {
                    return $school->loadCount([
                        'branches' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                        'students' => fn ($query) => $query->withoutGlobalScope(TenantScope::class),
                    ]);
                }
            } catch (Throwable) {
                // Fall back to the workspace selected by the application.
            }

            return new School;
        }

        return $this->workspace->current();
    }

    /** @return array<string, mixed> */
    private function pageData(School $school, ?string $slug): array
    {
        [$branches, $academicYear] = $this->schoolResources($school);
        $branding = null;
        $primaryContact = null;

        try {
            if ($school->exists) {
                $branding = SchoolBranding::withoutGlobalScope(TenantScope::class)
                    ->where('school_id', $school->getKey())
                    ->first();
                $primaryContact = $school->contacts()
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('is_primary', true)
                    ->orderBy('id')
                    ->first();
            }
        } catch (Throwable) {
            // Keep the public website useful during provisioning or maintenance.
        }

        $settings = is_array($branding?->settings) ? $branding->settings : [];
        $schoolName = trim((string) $school->name);
        $schoolName = $schoolName && $schoolName !== 'School workspace'
            ? $schoolName
            : config('app.name', 'EduNexa').' Academy';
        $schoolSlug = $slug ?: $school->slug;

        return [
            'school' => $school,
            'schoolName' => $schoolName,
            'schoolSlug' => $schoolSlug,
            'branches' => $branches,
            'academicYear' => $academicYear,
            'branding' => $branding,
            'brandingSettings' => $settings,
            'logoPath' => $branding?->logo_path ?: $school->logo_path,
            'primaryColor' => $this->safeColor($branding?->primary_color, '#5a52f5'),
            'secondaryColor' => $this->safeColor($branding?->secondary_color, '#0b1630'),
            'contactEmail' => $school->email ?: $primaryContact?->email,
            'contactPhone' => $school->phone ?: $primaryContact?->phone,
            'contactAddress' => $school->address ?: ($branches->first()?->address ?? null),
            'studentCount' => max(0, (int) ($school->students_count ?? 0)),
            'branchCount' => $branches->count(),
            'activeBranchCount' => $branches->count(),
        ];
    }

    /** @return array{0: Collection<int, mixed>, 1: mixed} */
    private function schoolResources(School $school): array
    {
        $branches = collect();
        $academicYear = null;

        try {
            if ($school->exists) {
                $branches = $school->branches()
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get();
                $academicYear = $school->academicYears()
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('is_current', true)
                    ->first();
            }
        } catch (Throwable) {
            // The public website remains renderable while the database is unavailable.
        }

        return [$branches, $academicYear];
    }

    private function safeColor(?string $value, string $fallback): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1
            ? $value
            : $fallback;
    }
}
