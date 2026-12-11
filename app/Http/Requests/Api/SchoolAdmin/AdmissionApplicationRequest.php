<?php

namespace App\Http\Requests\Api\SchoolAdmin;

use App\Models\School;
use App\Support\AdmissionFormConfiguration;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdmissionApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $schoolId = data_get($this->route('school'), 'id', $this->route('school'));
        if ($schoolId) {
            $school = School::query()->findOrFail($schoolId);
        } else {
            $tenant = app(TenantContext::class)->get();
            abort_unless($tenant, 404, 'Tenant context is required.');
            $schoolQuery = $tenant->schools();
            if ($this->user()?->school_id) {
                $schoolQuery->whereKey($this->user()->school_id);
            } else {
                abort_unless($tenant->schools()->count() === 1, 409, 'Select a school workspace before creating admissions.');
            }
            $school = $schoolQuery->firstOrFail();
        }
        $schoolId = $school->id;

        return app(AdmissionFormConfiguration::class)->applicationRules($school) + [
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $schoolId)],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $schoolId)],
            'guardian_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $schoolId)->where('role', 'parent')],
            'student_user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $schoolId)->where('role', 'student')],
            'guardians' => ['sometimes', 'array', 'min:1', 'max:5'],
            'guardians.*.name' => ['required', 'string', 'max:150'],
            'guardians.*.relationship' => ['nullable', 'string', 'max:80'],
            'guardians.*.phone' => ['nullable', 'string', 'max:40'],
            'guardians.*.email' => ['nullable', 'email', 'max:150'],
            'guardians.*.address' => ['nullable', 'string', 'max:2000'],
            'guardians.*.is_primary' => ['sometimes', 'boolean'],
            'documents' => ['sometimes', 'array', 'max:10'],
            'documents.*.type' => ['required', 'string', 'max:80', 'alpha_dash'],
            'documents.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
