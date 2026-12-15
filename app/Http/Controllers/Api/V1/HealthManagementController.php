<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Models\ClinicVisit;
use App\Models\EmergencyContact;
use App\Models\HealthIncident;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentMedicalRecord;
use App\Services\HealthService;
use App\Services\PermissionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HealthManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(
        private readonly HealthService $health,
        private readonly PermissionService $permissions,
    ) {}

    public function dashboard(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        return response()->json(['data' => $this->health->dashboardStats($school)]);
    }

    public function medicalRecords(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = StudentMedicalRecord::query()->where('school_id', $school->getKey())->with(['student', 'recorder'])->latest();
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeMedicalRecord(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->medicalRules());

        return response()->json(['data' => $this->health->recordMedical($school, $student, $data, $request->user())->load(['student', 'recorder'])], 201);
    }

    public function emergencyContacts(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = EmergencyContact::query()->where('school_id', $school->getKey())->with(['student', 'creator'])->orderByDesc('is_primary')->latest();
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeEmergencyContact(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->contactRules($school));

        return response()->json(['data' => $this->health->createEmergencyContact($school, $data, $request->user())->load(['student', 'creator'])], 201);
    }

    public function updateEmergencyContact(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $contact = EmergencyContact::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->contactRules($school, updating: true));

        return response()->json(['data' => $this->health->updateEmergencyContact($school, $contact, $data)->load(['student', 'creator'])]);
    }

    public function destroyEmergencyContact(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $contact = EmergencyContact::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $this->health->deleteEmergencyContact($school, $contact);

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function clinicVisits(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = ClinicVisit::query()->where('school_id', $school->getKey())->with(['student', 'attendingUser', 'recorder'])->latest('visited_at');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('student_id')) {
            $query->where('student_id', $request->integer('student_id'));
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeClinicVisit(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->visitRules($school));

        return response()->json(['data' => $this->health->createClinicVisit($school, $data, $request->user())->load(['student', 'attendingUser', 'recorder'])], 201);
    }

    public function updateClinicVisit(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $visit = ClinicVisit::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->visitRules($school, updating: true));

        return response()->json(['data' => $this->health->updateClinicVisit($school, $visit, $data)->load(['student', 'attendingUser', 'recorder'])]);
    }

    public function dischargeVisit(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $visit = ClinicVisit::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->health->dischargeVisit($school, $visit)->load(['student', 'attendingUser', 'recorder'])]);
    }

    public function referVisit(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate(['refer_to' => ['nullable', 'string', 'max:180']]);
        $visit = ClinicVisit::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->health->referVisit($school, $visit, $data['refer_to'] ?? null)->load(['student', 'attendingUser', 'recorder'])]);
    }

    public function incidents(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $this->assertViewPermission($request, $school);

        $query = HealthIncident::query()->where('school_id', $school->getKey())->with(['student', 'user', 'reporter'])->latest('incident_at');
        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('severity')) {
            $query->where('severity', $request->string('severity')->toString());
        }

        return response()->json(['data' => $query->paginate($this->perPage($request))]);
    }

    public function storeIncident(Request $request, TenantContext $context): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate($this->incidentRules($school));

        return response()->json(['data' => $this->health->createIncident($school, $data, $request->user())->load(['student', 'user', 'reporter'])], 201);
    }

    public function updateIncident(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $incident = HealthIncident::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();
        $data = $request->validate($this->incidentRules($school, updating: true));

        return response()->json(['data' => $this->health->updateIncident($school, $incident, $data)->load(['student', 'user', 'reporter'])]);
    }

    public function transitionIncident(Request $request, TenantContext $context, int $id): JsonResponse
    {
        $school = $this->school($request, $context);
        $data = $request->validate([
            'status' => ['required', Rule::in(HealthIncident::STATUSES)],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $incident = HealthIncident::query()->where('school_id', $school->getKey())->whereKey($id)->firstOrFail();

        return response()->json(['data' => $this->health->transitionIncident($school, $incident, $data['status'], $data['resolution_notes'] ?? null)->load(['student', 'user', 'reporter'])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function medicalRules(): array
    {
        return [
            'conditions' => ['nullable', 'string', 'max:5000'],
            'allergies' => ['nullable', 'string', 'max:5000'],
            'medications' => ['nullable', 'string', 'max:5000'],
            'emergency_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function contactRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'student_id' => [$required, 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'name' => [$required, 'string', 'max:120'],
            'relationship' => ['nullable', 'string', 'max:60'],
            'phone' => [$required, 'string', 'max:30'],
            'alternate_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'is_primary' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function visitRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'student_id' => [$required, 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'visited_at' => [$required, 'date'],
            'reason' => [$required, 'string', 'max:255'],
            'symptoms' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'treatment' => ['nullable', 'string', 'max:5000'],
            'refer_to' => ['nullable', 'string', 'max:180'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'attending_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function incidentRules(School $school, bool $updating = false): array
    {
        $required = $updating ? 'sometimes' : 'required';

        return [
            'subject_type' => ['sometimes', Rule::in(HealthIncident::TYPES)],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())],
            'incident_at' => [$required, 'date'],
            'location' => ['nullable', 'string', 'max:180'],
            'description' => [$required, 'string', 'max:10000'],
            'severity' => ['sometimes', Rule::in(HealthIncident::SEVERITIES)],
            'action_taken' => ['nullable', 'string', 'max:5000'],
        ];
    }

    private function assertViewPermission(Request $request, School $school): void
    {
        abort_unless($this->permissions->allows($request->user(), 'health.view', 'school', (int) $school->getKey()), 403, 'Permission denied.');
    }

    private function school(Request $request, TenantContext $context): School
    {
        $tenant = $context->get();
        abort_unless($tenant, 404, 'Tenant context is required.');

        if ($request->user()?->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }
        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned to manage health records.');

        return $tenant->schools()->firstOrFail();
    }

    private function perPage(Request $request): int
    {
        return $this->apiPerPage($request);
    }
}
