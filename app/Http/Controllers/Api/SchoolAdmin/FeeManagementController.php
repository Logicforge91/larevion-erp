<?php

namespace App\Http\Controllers\Api\SchoolAdmin;

use App\Http\Requests\Api\SchoolAdmin\FeeCategoryFilterRequest;
use App\Http\Resources\FeeInvoiceResource;
use App\Models\FeeCategory;
use App\Models\FeeInvoice;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\Scholarship;
use App\Models\School;
use App\Models\Student;
use App\Services\FeeManagementService;
use App\Services\GuardianService;
use App\Services\PermissionService;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class FeeManagementController extends ApiController
{
    public function categories(FeeCategoryFilterRequest $request, School $school): JsonResponse
    {
        $validated = $request->validated();
        $categories = FeeCategory::query()
            ->where('school_id', $school->getKey())
            ->when(data_get($validated, 'active') !== null, fn ($query) => $query->where('is_active', data_get($validated, 'active')))
            ->withCount('feeTypes')
            ->orderBy('name')
            ->get();

        return response()->json(['data' => $categories]);
    }

    public function storeCategory(Request $request, School $school, FeeManagementService $fees): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('fee_categories', 'code')->where('school_id', $school->getKey())],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json(['data' => $fees->createCategory($school, $data)], 201);
    }

    public function updateCategory(Request $request, School $school, int $category, FeeManagementService $fees, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('fee_categories', 'code')->where('school_id', $school->getKey())->ignore($category)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $record = $fees->updateCategory($school, $category, $data);
        $audit->record($school, 'fee_category.updated', FeeCategory::class, $record->getKey(), ['code' => $record->code]);

        return response()->json(['data' => $record]);
    }

    public function types(School $school, FeeManagementService $fees): JsonResponse
    {
        $types = $fees->feeTypes($school)->map(fn (FeeType $type): array => [
            'id' => $type->id,
            'name' => $type->name,
            'code' => $type->code,
            'category' => $type->category?->name,
            'billing_cycle' => $type->billing_cycle,
            'default_amount' => $type->default_amount,
            'is_optional' => $type->is_optional,
            'is_active' => $type->is_active,
        ])->values();

        return response()->json(['data' => $types]);
    }

    public function storeType(Request $request, School $school, FeeManagementService $fees): JsonResponse
    {
        $data = $request->validate([
            'fee_category_id' => ['nullable', 'integer', Rule::exists('fee_categories', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:50', Rule::unique('fee_types', 'code')->where('school_id', $school->getKey())],
            'billing_cycle' => ['required', Rule::in(['one_time', 'monthly', 'term', 'annual'])],
            'default_amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'is_optional' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json(['data' => $fees->createFeeType($school, $data)], 201);
    }

    public function structures(School $school, FeeManagementService $fees): JsonResponse
    {
        $structures = $fees->structures($school)->map(fn ($structure): array => [
            'id' => $structure->id,
            'name' => $structure->name,
            'code' => $structure->code,
            'academic_year' => $structure->academicYear?->name,
            'academic_class' => $structure->academicClass?->name,
            'branch' => $structure->branch?->name,
            'billing_cycle' => $structure->billing_cycle,
            'status' => $structure->status,
            'published_at' => $structure->published_at?->toISOString(),
            'items' => $structure->items->map(fn ($item): array => [
                'id' => $item->id,
                'fee_type_id' => $item->fee_type_id,
                'name' => $item->name,
                'amount' => $item->amount,
                'is_optional' => $item->is_optional,
            ])->values(),
            'installments' => $structure->installments->map(fn ($installment): array => [
                'id' => $installment->id,
                'name' => $installment->name,
                'due_date' => $installment->due_date?->toDateString(),
                'amount' => $installment->amount,
                'percentage' => $installment->percentage,
            ])->values(),
        ]);

        return response()->json(['data' => $structures]);
    }

    public function storeStructure(Request $request, School $school, FeeManagementService $fees): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'academic_class_id' => ['nullable', 'integer', Rule::exists('academic_classes', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:50', Rule::unique('fee_structures', 'code')->where('school_id', $school->getKey())],
            'billing_cycle' => ['required', Rule::in(['monthly', 'term', 'annual'])],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
            'items' => ['required', 'array', 'min:1'],
            'items.*.fee_type_id' => ['required', 'integer', 'distinct', Rule::exists('fee_types', 'id')->where('school_id', $school->getKey())],
            'items.*.name' => ['nullable', 'string', 'max:120'],
            'items.*.amount' => ['nullable', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.is_optional' => ['sometimes', 'boolean'],
            'items.*.sort_order' => ['sometimes', 'integer', 'min:0'],
            'items.*.metadata' => ['nullable', 'array'],
            'installments' => ['sometimes', 'array'],
            'installments.*.name' => ['required_with:installments', 'string', 'max:80'],
            'installments.*.due_date' => ['required_with:installments', 'date'],
            'installments.*.amount' => ['nullable', 'required_without:installments.*.percentage', 'numeric', 'min:0', 'decimal:0,2'],
            'installments.*.percentage' => ['nullable', 'required_without:installments.*.amount', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'installments.*.sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        return response()->json(['data' => $fees->createStructure($school, $data, $request->user()?->getAuthIdentifier())], 201);
    }

    public function updateStructure(Request $request, School $school, int $structure, FeeManagementService $fees, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('fee_structures', 'code')->where('school_id', $school->getKey())->ignore($structure)],
            'billing_cycle' => ['sometimes', Rule::in(['monthly', 'term', 'annual'])],
            'status' => ['sometimes', Rule::in(['draft', 'published'])],
        ]);
        $record = $fees->updateStructure($school, $structure, $data, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'fee_structure.updated', FeeStructure::class, $record->getKey(), ['status' => $record->status]);

        return response()->json(['data' => $record]);
    }

    public function publishStructure(Request $request, School $school, int $structure, FeeManagementService $fees, AuditService $audit): JsonResponse
    {
        $record = $fees->publishStructure($school, $structure, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'fee_structure.published', FeeStructure::class, $record->getKey(), []);

        return response()->json(['data' => $record]);
    }

    public function assign(Request $request, School $school, int $structure, FeeManagementService $fees, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'discount_amount' => ['sometimes', 'numeric', 'min:0', 'decimal:0,2'],
            'scholarship_amount' => ['sometimes', 'numeric', 'min:0', 'decimal:0,2'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'status' => ['sometimes', Rule::in(['active', 'paused', 'closed'])],
            'metadata' => ['nullable', 'array'],
        ]);
        $data['fee_structure_id'] = $structure;
        $this->authorizeStudentScope($request, $school, (int) $data['student_id'], $permissions);

        $assignment = $fees->assignStructure($school, $data, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'fee_structure.assigned', get_class($assignment), $assignment->getKey(), ['student_id' => $assignment->student_id, 'fee_structure_id' => $structure]);

        return response()->json(['data' => $assignment], 201);
    }

    public function generateInvoice(Request $request, School $school, FeeManagementService $fees, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'student_fee_assignment_id' => ['nullable', 'integer', Rule::exists('student_fee_assignments', 'id')->where('school_id', $school->getKey())],
            'fee_structure_id' => ['nullable', 'integer', Rule::exists('fee_structures', 'id')->where('school_id', $school->getKey())],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'academic_term_id' => ['nullable', 'integer', Rule::exists('academic_terms', 'id')->where('school_id', $school->getKey())],
            'idempotency_key' => ['nullable', 'string', 'max:150', 'alpha_dash'],
            'invoice_number' => ['nullable', 'string', 'max:50', Rule::unique('fee_invoices', 'invoice_number')->where('school_id', $school->getKey())],
            'due_date' => ['required', 'date'],
            'discount' => ['sometimes', 'numeric', 'min:0', 'decimal:0,2'],
            'late_fee_amount' => ['sometimes', 'numeric', 'min:0', 'decimal:0,2'],
            'advance_adjustment_amount' => ['sometimes', 'numeric', 'min:0', 'decimal:0,2'],
            'sibling_concession_percent' => ['sometimes', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'sibling_concession_amount' => ['sometimes', 'numeric', 'min:0', 'decimal:0,2'],
            'currency' => ['nullable', 'string', 'size:3'],
            'status' => ['sometimes', Rule::in(['draft', 'issued'])],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.fee_type_id' => ['nullable', 'integer', Rule::exists('fee_types', 'id')->where('school_id', $school->getKey())],
            'items.*.fee_structure_item_id' => ['nullable', 'integer', Rule::exists('fee_structure_items', 'id')->where('school_id', $school->getKey())],
            'items.*.fee_installment_id' => ['nullable', 'integer', Rule::exists('fee_installments', 'id')->where('school_id', $school->getKey())],
            'items.*.description' => ['required', 'string', 'max:150'],
            'items.*.amount' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.discount_amount' => ['sometimes', 'numeric', 'min:0', 'decimal:0,2'],
            'items.*.metadata' => ['nullable', 'array'],
        ]);
        $this->authorizeStudentScope($request, $school, (int) $data['student_id'], $permissions);

        $invoice = $fees->generateInvoice($school, $data, $request->user()?->getAuthIdentifier());
        if ($invoice->wasRecentlyCreated) {
            $audit->record($school, 'fee_invoice.generated', get_class($invoice), $invoice->getKey(), ['invoice_number' => $invoice->invoice_number]);
        }

        return (new FeeInvoiceResource($invoice))->response()->setStatusCode($invoice->wasRecentlyCreated ? 201 : 200);
    }

    public function studentFees(Request $request, School $school, int $student, FeeManagementService $fees, GuardianService $guardians): AnonymousResourceCollection
    {
        $record = $school->students()->findOrFail($student);
        if ($request->user()?->role === 'parent') {
            abort_unless($guardians->canAccess($request->user(), $record), 404, 'Student fee records were not found.');
        }

        return FeeInvoiceResource::collection($fees->studentInvoices($school, $student));
    }

    public function storeDiscount(Request $request, School $school, FeeManagementService $fees, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $data = $request->validate([
            'student_id' => ['nullable', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'fee_invoice_id' => ['nullable', 'integer', Rule::exists('fee_invoices', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:120'],
            'discount_type' => ['required', Rule::in(['fixed', 'percent'])],
            'value' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected'])],
        ]);
        abort_unless($data['student_id'] ?? $data['fee_invoice_id'] ?? null, 422, 'A student or invoice is required for a discount.');
        $studentId = $data['student_id'] ?? FeeInvoice::query()->where('school_id', $school->getKey())->findOrFail($data['fee_invoice_id'])->student_id;
        $this->authorizeStudentScope($request, $school, (int) $studentId, $permissions);

        $discount = $fees->createDiscount($school, $data, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'fee_discount.created', get_class($discount), $discount->getKey(), ['amount' => $discount->amount]);

        return response()->json(['data' => $discount], 201);
    }

    public function storeScholarship(Request $request, School $school, FeeManagementService $fees, AuditService $audit, PermissionService $permissions): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('school_id', $school->getKey())],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('school_id', $school->getKey())],
            'name' => ['required', 'string', 'max:120'],
            'eligibility_criteria' => ['nullable', 'string', 'max:2000'],
            'discount_type' => ['required', Rule::in(['fixed', 'percent'])],
            'discount_value' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected'])],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);
        $this->authorizeStudentScope($request, $school, (int) $data['student_id'], $permissions);

        $scholarship = $fees->createScholarship($school, $data, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'scholarship.created', get_class($scholarship), $scholarship->getKey(), ['student_id' => $scholarship->student_id]);

        return response()->json(['data' => $scholarship], 201);
    }

    public function reviewScholarship(Request $request, School $school, int $scholarship, FeeManagementService $fees, AuditService $audit): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);
        $record = $fees->reviewScholarship($school, $scholarship, $data['status'], $request->user()?->getAuthIdentifier());
        $audit->record($school, 'scholarship.reviewed', Scholarship::class, $record->getKey(), ['status' => $record->status]);

        return response()->json(['data' => $record]);
    }

    public function storeAdjustment(Request $request, School $school, int $invoice, FeeManagementService $fees, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'adjustment_type' => ['required', Rule::in(['discount', 'penalty', 'credit', 'advance', 'write_off'])],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'reason' => ['required', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(['pending', 'approved', 'rejected'])],
        ]);

        $adjustment = $fees->addAdjustment($school, $invoice, $data, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'fee_adjustment.created', get_class($adjustment), $adjustment->getKey(), ['invoice_id' => $invoice, 'amount' => $adjustment->amount]);

        return response()->json(['data' => $adjustment], 201);
    }

    public function storePenalty(Request $request, School $school, int $invoice, FeeManagementService $fees, AuditService $audit): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'applied_on' => ['nullable', 'date'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $penalty = $fees->applyPenalty($school, $invoice, $data, $request->user()?->getAuthIdentifier());
        $audit->record($school, 'fee_penalty.applied', get_class($penalty), $penalty->getKey(), ['invoice_id' => $invoice, 'amount' => $penalty->amount]);

        return response()->json(['data' => $penalty], 201);
    }

    public function cancelInvoice(Request $request, School $school, int $invoice, FeeManagementService $fees, AuditService $audit): FeeInvoiceResource
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $record = $fees->cancelInvoice($school, $invoice, $data['reason'], $request->user()?->getAuthIdentifier());
        $audit->record($school, 'fee_invoice.cancelled', get_class($record), $record->getKey(), ['reason' => $data['reason']]);

        return new FeeInvoiceResource($record);
    }

    public function outstanding(Request $request, School $school, FeeManagementService $fees): JsonResponse
    {
        abort_unless($request->user()?->role !== 'parent', 403, 'School-wide fee summaries are not available to parent accounts.');

        return response()->json(['data' => $fees->outstanding($school)]);
    }

    public function collectionSummary(Request $request, School $school, FeeManagementService $fees): JsonResponse
    {
        abort_unless($request->user()?->role !== 'parent', 403, 'School-wide fee summaries are not available to parent accounts.');

        return response()->json(['data' => $fees->collectionSummary($school)]);
    }

    private function authorizeStudentScope(Request $request, School $school, int $studentId, PermissionService $permissions): void
    {
        $student = Student::query()->where('school_id', $school->getKey())->findOrFail($studentId);
        abort_unless($request->user() && $permissions->allowsResourceForAction($request->user(), __CLASS__.'::authorizeStudentScope / fees collect', $student, 'branch'), 403, 'Permission denied for this student scope.');
    }
}
