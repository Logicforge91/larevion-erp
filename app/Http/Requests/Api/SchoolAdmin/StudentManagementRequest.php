<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use App\Models\School;
use App\Services\CustomFieldService;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StudentManagementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $school = $this->school();
        $schoolId = $school->id;
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'branch_id' => ['sometimes', 'nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $schoolId)],
            'academic_year_id' => ['sometimes', 'nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'first_name' => [$required, 'string', 'max:100'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
            'gender' => ['sometimes', 'nullable', 'string', 'max:30'],
            'blood_group' => ['sometimes', 'nullable', 'string', 'max:10'],
            'admission_date' => ['sometimes', 'nullable', 'date'],
            'class_name' => ['sometimes', 'nullable', 'string', 'max:80'],
            'section' => ['sometimes', 'nullable', 'string', 'max:30'],
            'guardian_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'guardian_phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'guardian_email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'metadata' => ['sometimes', 'nullable', 'array'],
            'custom_fields' => ['sometimes', 'array'],
            'profile' => ['sometimes', 'array'],
            'profile.national_id' => ['nullable', 'string', 'max:80'],
            'profile.preferred_name' => ['nullable', 'string', 'max:120'],
            'profile.religion' => ['nullable', 'string', 'max:80'],
            'profile.nationality' => ['nullable', 'string', 'max:80'],
            'profile.metadata' => ['nullable', 'array'],
            'addresses' => ['sometimes', 'array', 'max:5'],
            'addresses.*.type' => ['required', Rule::in(['home', 'mailing', 'emergency'])],
            'addresses.*.line_1' => ['required', 'string', 'max:190'],
            'addresses.*.line_2' => ['nullable', 'string', 'max:190'],
            'addresses.*.city' => ['nullable', 'string', 'max:100'],
            'addresses.*.region' => ['nullable', 'string', 'max:100'],
            'addresses.*.postal_code' => ['nullable', 'string', 'max:30'],
            'addresses.*.country' => ['nullable', 'string', 'max:100'],
            'addresses.*.is_primary' => ['sometimes', 'boolean'],
        ] + app(CustomFieldService::class)->validationRules(app(CustomFieldService::class)->definitions($school, 'student'));
    }

    private function school(): School
    {
        $schoolRoute = $this->route('school');
        if ($schoolRoute) {
            return School::query()->findOrFail(data_get($schoolRoute, 'id', $schoolRoute));
        }

        $tenant = app(TenantContext::class)->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        $schoolQuery = $tenant->schools();
        if ($this->user()?->school_id) {
            $schoolQuery->whereKey($this->user()->school_id);
        } else {
            abort_unless($tenant->schools()->count() === 1, 409, 'Select a school workspace before managing students.');
        }

        return $schoolQuery->firstOrFail();
    }
}
