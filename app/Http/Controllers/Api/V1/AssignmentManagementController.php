<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\School;
use App\Services\AssignmentService;
use App\Services\EvaluationService;
use App\Services\SubmissionService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssignmentManagementController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function index(Request $request, AssignmentService $assignments): JsonResponse
    {
        $school = $this->school($request);
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['draft', 'published', 'closed', 'archived'])],
            'assignment_type' => ['nullable', 'string', 'max:30'],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'per_page' => ['nullable', 'integer', 'between:10,100'],
        ]);

        return response()->json(['data' => $assignments->paginateForViewer($school, $request->user(), $filters)]);
    }

    public function store(Request $request, AssignmentService $assignments): JsonResponse
    {
        $school = $this->school($request);
        $data = $this->assignmentPayload($request, $school);
        $assignment = $assignments->create($school, $request->user(), $data);
        $attachments = $assignments->attachFiles($school, $assignment, $request->user(), $this->files($request));

        return response()->json(['data' => $assignment->load('attachments'), 'attachments' => $attachments], 201);
    }

    public function show(Request $request, int $id, AssignmentService $assignments): JsonResponse
    {
        $studentId = $request->filled('student_id') ? $request->integer('student_id') : null;

        return response()->json(['data' => $assignments->findForViewer($this->school($request), $request->user(), $id, $studentId)]);
    }

    public function update(Request $request, int $id, AssignmentService $assignments): JsonResponse
    {
        $school = $this->school($request);
        $assignment = $assignments->update($school, $request->user(), $id, $this->assignmentUpdatePayload($request, $school));
        $attachments = $assignments->attachFiles($school, $assignment, $request->user(), $this->files($request));

        return response()->json(['data' => $assignment->load('attachments'), 'attachments' => $attachments]);
    }

    public function destroy(Request $request, int $id, AssignmentService $assignments): JsonResponse
    {
        $assignments->delete($this->school($request), $request->user(), $id);

        return response()->json(['message' => 'Assignment deleted.']);
    }

    public function downloadAttachment(Request $request, int $assignment, int $attachment, AssignmentService $assignments): StreamedResponse
    {
        return $assignments->downloadAttachment($this->school($request), $request->user(), $assignment, $attachment);
    }

    public function publish(Request $request, int $id, AssignmentService $assignments): JsonResponse
    {
        return response()->json(['data' => $assignments->publish($this->school($request), $request->user(), $id)]);
    }

    public function submit(Request $request, int $id, SubmissionService $submissions): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate([
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'content' => ['nullable', 'string', 'max:20000', 'required_without:attachments'],
            'late_reason' => ['nullable', 'string', 'max:1000'],
            'metadata' => ['nullable', 'array'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'extensions:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ]);

        $submission = $submissions->submit($school, $request->user(), $id, $data, $this->files($request));

        return response()->json(['data' => $submission], 201);
    }

    public function evaluate(Request $request, int $id, EvaluationService $evaluations): JsonResponse
    {
        $data = $request->validate([
            'submission_id' => ['required', 'integer'],
            'marks' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:10000'],
            'publish_feedback' => ['sometimes', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ]);

        return response()->json(['data' => $evaluations->evaluate($this->school($request), $request->user(), $id, $data)]);
    }

    public function evaluateSubmission(Request $request, int $id, EvaluationService $evaluations): JsonResponse
    {
        $school = $this->school($request);
        $submission = AssignmentSubmission::query()->where('school_id', $school->getKey())->with('assignment')->findOrFail($id);
        $data = $request->validate([
            'marks' => ['required', 'numeric', 'min:0'],
            'feedback' => ['nullable', 'string', 'max:10000'],
            'publish_feedback' => ['sometimes', 'boolean'],
            'metadata' => ['nullable', 'array'],
        ]);
        $data['submission_id'] = $submission->getKey();

        return response()->json(['data' => $evaluations->evaluate($school, $request->user(), $submission->assignment_id, $data)]);
    }

    public function storeAttachments(Request $request, int $id, AssignmentService $assignments): JsonResponse
    {
        $school = $this->school($request);
        $assignment = $school->assignments()->findOrFail($id);
        $request->validate([
            'attachments' => ['required', 'array', 'min:1', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'extensions:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ]);
        $attachments = $assignments->attachFiles($school, $assignment, $request->user(), $this->files($request));

        return response()->json(['data' => $attachments], 201);
    }

    /** @return array<string, mixed> */
    private function assignmentPayload(Request $request, School $school): array
    {
        return $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())],
            'academic_section_id' => ['nullable', 'integer', Rule::exists('academic_sections', 'id')->where('school_id', $school->getKey())],
            'subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())->where('role', 'teacher')],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:20000'],
            'instructions' => ['nullable', 'string', 'max:20000'],
            'assignment_type' => ['nullable', 'string', 'max:30'],
            'due_at' => ['required', 'date'],
            'allow_late_submissions' => ['sometimes', 'boolean'],
            'late_submission_until' => ['nullable', 'date', 'after:due_at'],
            'max_marks' => ['nullable', 'numeric', 'gt:0'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'extensions:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ]);
    }

    /** @return array<string, mixed> */
    private function assignmentUpdatePayload(Request $request, School $school): array
    {
        return $request->validate([
            'branch_id' => ['sometimes', 'nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['sometimes', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'academic_class_id' => ['sometimes', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())],
            'academic_section_id' => ['sometimes', 'nullable', 'integer', Rule::exists('academic_sections', 'id')->where('school_id', $school->getKey())],
            'subject_id' => ['sometimes', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'teacher_id' => ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('school_id', $school->getKey())->where('role', 'teacher')],
            'title' => ['sometimes', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'instructions' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'assignment_type' => ['sometimes', 'string', 'max:30'],
            'due_at' => ['sometimes', 'date'],
            'allow_late_submissions' => ['sometimes', 'boolean'],
            'late_submission_until' => ['sometimes', 'nullable', 'date'],
            'max_marks' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,jpg,jpeg,png,zip', 'extensions:pdf,doc,docx,jpg,jpeg,png,zip', 'max:10240'],
        ]);
    }

    /** @return array<int, UploadedFile> */
    private function files(Request $request): array
    {
        $files = $request->file('attachments', []);
        if ($files instanceof UploadedFile) {
            return [$files];
        }

        return is_array($files) ? array_values(array_filter($files, fn (mixed $file): bool => $file instanceof UploadedFile)) : [];
    }

    private function school(Request $request): School
    {
        $tenant = $this->tenantContext->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        if ($request->user()->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }

        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned for assignment management.');

        return $tenant->schools()->firstOrFail();
    }
}
