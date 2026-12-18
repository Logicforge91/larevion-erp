<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Concerns\RespondsWithApi;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateReportCardPdfJob;
use App\Models\Exam;
use App\Models\ExamType;
use App\Models\GradingSystem;
use App\Models\ReportCard;
use App\Models\School;
use App\Services\BackgroundTaskService;
use App\Services\ExaminationService;
use App\Services\GuardianService;
use App\Services\ReportCardPdfService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExaminationManagementController extends Controller
{
    use RespondsWithApi;

    public function __construct(
        private readonly ExaminationService $examinationService,
        private readonly GuardianService $guardianService,
        private readonly ReportCardPdfService $reportCardPdfService,
        private readonly TenantContext $tenantContext,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $query = Exam::query()->with(['examType', 'gradingSystem', 'subjects.subject'])->where('school_id', $school->getKey());
        $query->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')->value()));
        $query->when($request->filled('academic_year_id'), fn ($builder) => $builder->where('academic_year_id', $request->integer('academic_year_id')));
        $query->when($request->filled('search'), fn ($builder) => $builder->where(function ($searchQuery) use ($request): void {
            $search = '%'.$request->string('search')->value().'%';
            $searchQuery->where('name', 'like', $search)->orWhere('code', 'like', $search);
        }));

        return response()->json(['data' => $query->latest()->paginate($this->apiPerPage($request))]);
    }

    public function examTypes(Request $request): JsonResponse
    {
        $school = $this->school($request);

        return $this->paginatedQuery(
            ExamType::query()->where('school_id', $school->getKey())->where('is_active', true),
            $request,
            ['search' => ['name', 'code'], 'sortable' => ['name', 'code'], 'default_sort' => 'name'],
            null,
            $this->lookupPerPage($request),
        );
    }

    public function storeExamType(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string'],
            'is_supplementary' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        return response()->json(['data' => $this->examinationService->createExamType($this->school($request), $data)], 201);
    }

    public function store(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'academic_term_id' => ['nullable', 'integer', Rule::exists('academic_terms', 'id')->where('school_id', $school->getKey())],
            'exam_type_id' => ['nullable', 'integer', Rule::exists('exam_types', 'id')->where('school_id', $school->getKey())],
            'grading_system_id' => ['nullable', 'integer', Rule::exists('grading_systems', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*.subject_id' => ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'subjects.*.academic_class_id' => ['required', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())],
            'subjects.*.academic_section_id' => ['nullable', 'integer', Rule::exists('academic_sections', 'id')->where('school_id', $school->getKey())],
            'subjects.*.maximum_marks' => ['required', 'numeric', 'gt:0'],
            'subjects.*.minimum_marks' => ['nullable', 'numeric', 'min:0'],
            'subjects.*.sort_order' => ['nullable', 'integer', 'min:0'],
            'subjects.*.assessments' => ['sometimes', 'array', 'min:1'],
            'subjects.*.assessments.*.name' => ['required_with:subjects.*.assessments', 'string', 'max:100'],
            'subjects.*.assessments.*.code' => ['required_with:subjects.*.assessments', 'string', 'max:40'],
            'subjects.*.assessments.*.assessment_type' => ['nullable', 'string', 'max:30'],
            'subjects.*.assessments.*.maximum_marks' => ['required_with:subjects.*.assessments', 'numeric', 'gt:0'],
            'subjects.*.assessments.*.minimum_marks' => ['nullable', 'numeric', 'min:0'],
            'subjects.*.assessments.*.weightage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'subjects.*.assessments.*.is_required' => ['nullable', 'boolean'],
            'subjects.*.assessments.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return response()->json(['data' => $this->examinationService->createExam($school, $request->user(), $data)], 201);
    }

    public function schedules(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $exam = Exam::query()->with(['schedules.examSubject.subject', 'subjects.assessments'])->where('school_id', $school->getKey())->findOrFail($id);

        return response()->json(['data' => ['exam' => $exam, 'schedules' => $exam->schedules]]);
    }

    public function storeSchedule(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate([
            'exam_subject_id' => ['required', 'integer'],
            'exam_date' => ['required', 'date'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:1'],
            'room' => ['nullable', 'string', 'max:80'],
            'instructions' => ['nullable', 'string'],
        ]);

        return response()->json(['data' => $this->examinationService->createSchedule($school, $id, $data)], 201);
    }

    public function gradingSystems(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $systems = GradingSystem::query()->with('gradeRanges')->where('school_id', $school->getKey())->latest()->limit(20)->get();

        return response()->json(['data' => $systems]);
    }

    public function storeGradingSystem(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:40'],
            'pass_percentage' => ['nullable', 'numeric', 'between:0,100'],
            'is_default' => ['nullable', 'boolean'],
            'grades' => ['required', 'array', 'min:1'],
            'grades.*.minimum_percentage' => ['required', 'numeric', 'between:0,100'],
            'grades.*.maximum_percentage' => ['required', 'numeric', 'between:0,100'],
            'grades.*.grade' => ['required', 'string', 'max:20'],
            'grades.*.grade_point' => ['nullable', 'numeric', 'min:0'],
            'grades.*.result_status' => ['nullable', Rule::in(['pass', 'fail'])],
            'grades.*.sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        return response()->json(['data' => $this->examinationService->createGradingSystem($school, $data)], 201);
    }

    public function bulkMarks(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate([
            'correction_reason' => ['nullable', 'string', 'max:1000'],
            'marks' => ['required', 'array', 'min:1'],
            'marks.*.exam_subject_id' => ['required', 'integer'],
            'marks.*.exam_assessment_id' => ['required', 'integer'],
            'marks.*.student_id' => ['required', 'integer'],
            'marks.*.marks' => ['nullable', 'numeric', 'min:0'],
            'marks.*.status' => ['nullable', Rule::in(['entered', 'missing', 'absent', 'exempted'])],
            'marks.*.remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json(['data' => $this->examinationService->bulkMarks($school, $request->user(), $id, $data)], 201);
    }

    public function verifyMarks(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate([
            'exam_subject_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['verified', 'rejected'])],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json(['data' => $this->examinationService->verifyMarks($school, $request->user(), $id, $data)]);
    }

    public function calculateResults(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);

        return response()->json(['data' => $this->examinationService->calculateResults($school, $request->user(), $id)]);
    }

    public function previewResults(Request $request, int $id): JsonResponse
    {
        abort_unless(! in_array($request->user()->role, ['student', 'parent'], true), 403, 'Results are not available through the private preview endpoint.');
        $school = $this->school($request);
        $exam = Exam::query()->with(['subjects.subject', 'results.student', 'results.items.subject'])->where('school_id', $school->getKey())->findOrFail($id);

        return response()->json(['data' => ['exam' => $exam, 'results' => $exam->results]]);
    }

    public function approveResults(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);

        return response()->json(['data' => $this->examinationService->approveResults($school, $request->user(), $id)]);
    }

    public function publishResults(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);

        return response()->json(['data' => $this->examinationService->publishResults($school, $request->user(), $id)]);
    }

    public function performance(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->examinationService->performanceReport($this->school($request), $id)]);
    }

    public function studentResults(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $this->authorizeStudentPortalAccess($request, $school, $id);
        $includePrivate = ! in_array($request->user()->role, ['student', 'parent'], true);

        return response()->json(['data' => $this->examinationService->studentResults($school, $id, $includePrivate)]);
    }

    public function studentReportCards(Request $request, int $id): JsonResponse
    {
        $school = $this->school($request);
        $this->authorizeStudentPortalAccess($request, $school, $id);
        $includePrivate = ! in_array($request->user()->role, ['student', 'parent'], true);

        return response()->json(['data' => $this->examinationService->studentReportCards($school, $id, $includePrivate)]);
    }

    public function studentReportCardPdf(Request $request, int $id, int $reportCard): mixed
    {
        $school = $this->school($request);
        $this->authorizeStudentPortalAccess($request, $school, $id);
        $query = ReportCard::query()->where('school_id', $school->getKey())->where('student_id', $id)->whereKey($reportCard);
        if (in_array($request->user()->role, ['student', 'parent'], true)) {
            $query->where('status', 'published');
        }
        $record = $query->with(['exam', 'studentResult.items.subject'])->firstOrFail();

        if ($request->boolean('async') || $request->routeIs('api.v1.examinations.student-report-card-pdf.queue')) {
            $task = app(BackgroundTaskService::class)->create('report_card_pdf', $request->user(), $school->tenant_id, $school->getKey(), 1);
            GenerateReportCardPdfJob::dispatch($school->getKey(), $record->getKey(), $task->getKey(), $school->tenant_id)->afterCommit();

            return response()->json(['data' => ['task_id' => $task->getKey(), 'status_url' => route('api.v1.background-tasks.show', ['task' => $task->getKey()])]], 202);
        }

        return response($this->reportCardPdfService->render($record), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="report-card-'.$record->getKey().'.pdf"',
        ]);
    }

    public function createRevaluationRequest(Request $request): JsonResponse
    {
        $school = $this->school($request);
        $data = $request->validate([
            'student_result_id' => ['required', 'integer'],
            'result_item_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'max:2000'],
            'requested_marks' => ['nullable', 'numeric', 'min:0'],
        ]);

        return response()->json(['data' => $this->examinationService->createRevaluationRequest($school, $request->user(), $data)], 201);
    }

    public function reviewRevaluationRequest(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
        ]);

        return response()->json(['data' => $this->examinationService->reviewRevaluationRequest($this->school($request), $request->user(), $id, $data)]);
    }

    private function authorizeStudentPortalAccess(Request $request, School $school, int $studentId): void
    {
        $student = $school->students()->findOrFail($studentId);
        if ($request->user()->role === 'parent') {
            abort_unless($this->guardianService->canAccess($request->user(), $student), 403, 'This student is not linked to the current parent.');
        }
        if ($request->user()->role === 'student') {
            abort_unless((int) $student->user_id === (int) $request->user()->getAuthIdentifier(), 403, 'This student record does not belong to the current account.');
        }
    }

    private function school(Request $request): School
    {
        $tenant = $this->tenantContext->get();
        abort_unless($tenant, 404, 'Tenant context is required.');
        if ($request->user()->school_id) {
            return $tenant->schools()->whereKey($request->user()->school_id)->firstOrFail();
        }

        abort_unless($tenant->schools()->count() === 1, 409, 'This user must have a school assigned when the tenant has multiple schools.');

        return $tenant->schools()->firstOrFail();
    }
}
