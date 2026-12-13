<?php

namespace App\Http\Controllers;

use App\Models\ClinicVisit;
use App\Models\EmergencyContact;
use App\Models\HealthIncident;
use App\Models\School;
use App\Models\Student;
use App\Services\HealthService;
use App\Support\SchoolWorkspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HealthController extends Controller
{
    public function __construct(
        private readonly HealthService $health,
        private readonly SchoolWorkspace $workspace,
    ) {}

    public function storeMedicalRecord(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->medicalRules() + [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
        ]);
        $student = Student::query()->where('school_id', $school->getKey())->whereKey($data['student_id'])->firstOrFail();
        $this->health->recordMedical($school, $student, $data, $request->user());

        return back()->with('status', 'Medical record saved.');
    }

    public function storeEmergencyContact(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->contactRules($school));
        $this->health->createEmergencyContact($school, $data, $request->user());

        return back()->with('status', 'Emergency contact added.');
    }

    public function updateEmergencyContact(Request $request, int $contact): RedirectResponse
    {
        $school = $this->school();
        $model = EmergencyContact::query()->where('school_id', $school->getKey())->whereKey($contact)->firstOrFail();
        $data = $request->validate($this->contactRules($school, updating: true));
        $this->health->updateEmergencyContact($school, $model, $data);

        return back()->with('status', 'Emergency contact updated.');
    }

    public function destroyEmergencyContact(Request $request, int $contact): RedirectResponse
    {
        $school = $this->school();
        $model = EmergencyContact::query()->where('school_id', $school->getKey())->whereKey($contact)->firstOrFail();
        $this->health->deleteEmergencyContact($school, $model);

        return back()->with('status', 'Emergency contact deleted.');
    }

    public function storeClinicVisit(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->visitRules($school));
        $this->health->createClinicVisit($school, $data, $request->user());

        return back()->with('status', 'Clinic visit recorded.');
    }

    public function updateClinicVisit(Request $request, int $visit): RedirectResponse
    {
        $school = $this->school();
        $model = ClinicVisit::query()->where('school_id', $school->getKey())->whereKey($visit)->firstOrFail();
        $data = $request->validate($this->visitRules($school, updating: true));
        $this->health->updateClinicVisit($school, $model, $data);

        return back()->with('status', 'Clinic visit updated.');
    }

    public function dischargeVisit(Request $request, int $visit): RedirectResponse
    {
        $school = $this->school();
        $model = ClinicVisit::query()->where('school_id', $school->getKey())->whereKey($visit)->firstOrFail();
        $this->health->dischargeVisit($school, $model);

        return back()->with('status', 'Clinic visit discharged.');
    }

    public function referVisit(Request $request, int $visit): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate(['refer_to' => ['nullable', 'string', 'max:180']]);
        $model = ClinicVisit::query()->where('school_id', $school->getKey())->whereKey($visit)->firstOrFail();
        $this->health->referVisit($school, $model, $data['refer_to'] ?? null);

        return back()->with('status', 'Clinic visit referred.');
    }

    public function storeIncident(Request $request): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate($this->incidentRules($school));
        $this->health->createIncident($school, $data, $request->user());

        return back()->with('status', 'Incident recorded.');
    }

    public function updateIncident(Request $request, int $incident): RedirectResponse
    {
        $school = $this->school();
        $model = HealthIncident::query()->where('school_id', $school->getKey())->whereKey($incident)->firstOrFail();
        $data = $request->validate($this->incidentRules($school, updating: true));
        $this->health->updateIncident($school, $model, $data);

        return back()->with('status', 'Incident updated.');
    }

    public function transitionIncident(Request $request, int $incident): RedirectResponse
    {
        $school = $this->school();
        $data = $request->validate([
            'status' => ['required', Rule::in(HealthIncident::STATUSES)],
            'resolution_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $model = HealthIncident::query()->where('school_id', $school->getKey())->whereKey($incident)->firstOrFail();
        $this->health->transitionIncident($school, $model, $data['status'], $data['resolution_notes'] ?? null);

        return back()->with('status', 'Incident status updated.');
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

    private function school(): School
    {
        $school = $this->workspace->current();
        abort_unless($school->exists, 403, 'Select an active school workspace before using health management.');

        return $school;
    }
}
