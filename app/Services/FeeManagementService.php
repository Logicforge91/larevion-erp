<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\FeeAdjustment;
use App\Models\FeeCategory;
use App\Models\FeeCreditNote;
use App\Models\FeeDiscount;
use App\Models\FeeInvoice;
use App\Models\FeePenalty;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\Scholarship;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentFeeAssignment;
use App\Models\StudentGuardian;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FeeManagementService
{
    public function feeTypes(School $school): EloquentCollection
    {
        return FeeType::query()->with('category')->where('school_id', $school->getKey())->orderBy('name')->get();
    }

    public function createCategory(School $school, array $data): FeeCategory
    {
        return FeeCategory::query()->create([
            'school_id' => $school->getKey(),
            'branch_id' => $data['branch_id'] ?? null,
            'name' => $data['name'],
            'code' => Str::upper($data['code']),
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function updateCategory(School $school, int $categoryId, array $data): FeeCategory
    {
        $category = $school->feeCategories()->findOrFail($categoryId);
        $category->update([
            'branch_id' => $data['branch_id'] ?? $category->branch_id,
            'name' => $data['name'],
            'code' => Str::upper($data['code']),
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? $category->is_active,
        ]);

        return $category->refresh()->loadCount('feeTypes');
    }

    public function createFeeType(School $school, array $data): FeeType
    {
        if (! empty($data['fee_category_id'])) {
            FeeCategory::query()->where('school_id', $school->getKey())->findOrFail($data['fee_category_id']);
        }

        return FeeType::query()->create([
            'school_id' => $school->getKey(),
            'fee_category_id' => $data['fee_category_id'] ?? null,
            'name' => $data['name'],
            'code' => Str::upper($data['code']),
            'billing_cycle' => $data['billing_cycle'] ?? 'one_time',
            'default_amount' => Money::fromMinor(Money::toMinor($data['default_amount'] ?? 0)),
            'is_optional' => $data['is_optional'] ?? false,
            'is_active' => $data['is_active'] ?? true,
        ]);
    }

    public function structures(School $school): EloquentCollection
    {
        return FeeStructure::query()->with(['academicYear', 'academicClass', 'branch', 'items.feeType', 'installments'])
            ->where('school_id', $school->getKey())
            ->latest()
            ->get();
    }

    public function createStructure(School $school, array $data, ?int $actorId = null): FeeStructure
    {
        return DB::transaction(function () use ($school, $data, $actorId): FeeStructure {
            $structure = FeeStructure::query()->create([
                'school_id' => $school->getKey(),
                'branch_id' => $data['branch_id'] ?? null,
                'academic_year_id' => $data['academic_year_id'],
                'academic_class_id' => $data['academic_class_id'] ?? null,
                'name' => $data['name'],
                'code' => Str::upper($data['code']),
                'billing_cycle' => $data['billing_cycle'] ?? 'annual',
                'status' => $data['status'] ?? 'draft',
                'published_at' => ($data['status'] ?? 'draft') === 'published' ? now() : null,
                'created_by' => $actorId,
            ]);
            if (! empty($data['academic_class_id'])) {
                $academicClass = AcademicClass::query()->where('school_id', $school->getKey())->findOrFail($data['academic_class_id']);
                abort_if((int) $academicClass->academic_year_id !== (int) $data['academic_year_id'], 422, 'Fee structure class must belong to the selected academic year.');
            }

            $totalMinor = 0;
            foreach ($data['items'] ?? [] as $position => $item) {
                $feeType = FeeType::query()->where('school_id', $school->getKey())->findOrFail($item['fee_type_id']);
                $amountMinor = Money::toMinor($item['amount'] ?? $feeType->default_amount);
                $totalMinor += $amountMinor;
                $structure->items()->create([
                    'school_id' => $school->getKey(),
                    'fee_type_id' => $feeType->getKey(),
                    'name' => $item['name'] ?? $feeType->name,
                    'amount' => Money::fromMinor($amountMinor),
                    'is_optional' => $item['is_optional'] ?? $feeType->is_optional,
                    'sort_order' => $item['sort_order'] ?? $position,
                    'metadata' => $item['metadata'] ?? null,
                ]);
            }

            foreach ($data['installments'] ?? [] as $position => $installment) {
                $amountMinor = array_key_exists('amount', $installment)
                    ? Money::toMinor($installment['amount'])
                    : Money::percentage($totalMinor, $installment['percentage'] ?? 0);
                $structure->installments()->create([
                    'school_id' => $school->getKey(),
                    'name' => $installment['name'],
                    'due_date' => $installment['due_date'],
                    'amount' => Money::fromMinor($amountMinor),
                    'percentage' => $installment['percentage'] ?? null,
                    'sort_order' => $installment['sort_order'] ?? $position,
                ]);
            }

            return $structure->refresh()->load(['academicYear', 'academicClass', 'branch', 'items.feeType', 'installments']);
        });
    }

    public function updateStructure(School $school, int $structureId, array $data, ?int $actorId = null): FeeStructure
    {
        $structure = $school->feeStructures()->with(['items', 'installments'])->findOrFail($structureId);
        $status = $data['status'] ?? $structure->status;

        $structure->update([
            'name' => $data['name'] ?? $structure->name,
            'code' => isset($data['code']) ? Str::upper($data['code']) : $structure->code,
            'billing_cycle' => $data['billing_cycle'] ?? $structure->billing_cycle,
            'status' => $status,
            'published_at' => $status === 'published' ? ($structure->published_at ?: now()) : null,
        ]);

        return $structure->refresh()->load(['academicYear', 'academicClass', 'branch', 'items.feeType', 'installments']);
    }

    public function publishStructure(School $school, int $structureId, ?int $actorId = null): FeeStructure
    {
        return $this->updateStructure($school, $structureId, ['status' => 'published'], $actorId);
    }

    public function assignStructure(School $school, array $data, ?int $actorId = null): StudentFeeAssignment
    {
        $student = Student::query()->where('school_id', $school->getKey())->findOrFail($data['student_id']);
        $structure = FeeStructure::query()->where('school_id', $school->getKey())->with(['items', 'academicClass'])->findOrFail($data['fee_structure_id']);
        $branchId = $data['branch_id'] ?? $student->branch_id;

        abort_if((int) $structure->academic_year_id !== (int) $data['academic_year_id'], 422, 'Assignment academic year must match the fee structure.');
        if ($structure->academicClass && $student->class_name) {
            abort_unless($structure->academicClass->name === $student->class_name, 422, 'Fee structure class must match the student class.');
        }

        if ($student->branch_id && $branchId && (int) $student->branch_id !== (int) $branchId) {
            abort(422, 'Assignment branch must match the student branch.');
        }

        return StudentFeeAssignment::query()->updateOrCreate(
            ['student_id' => $student->getKey(), 'fee_structure_id' => $structure->getKey(), 'academic_year_id' => $data['academic_year_id']],
            [
                'school_id' => $school->getKey(),
                'branch_id' => $branchId,
                'status' => $data['status'] ?? 'active',
                'discount_amount' => Money::fromMinor(Money::toMinor($data['discount_amount'] ?? 0)),
                'scholarship_amount' => Money::fromMinor(Money::toMinor($data['scholarship_amount'] ?? 0)),
                'starts_on' => $data['starts_on'] ?? null,
                'ends_on' => $data['ends_on'] ?? null,
                'assigned_by' => $actorId,
                'metadata' => $data['metadata'] ?? null,
            ],
        )->load(['student', 'structure.items', 'academicYear']);
    }

    public function generateInvoice(School $school, array $data, ?int $actorId = null): FeeInvoice
    {
        return DB::transaction(function () use ($school, $data): FeeInvoice {
            School::query()->whereKey($school->getKey())->lockForUpdate()->firstOrFail();
            if (! empty($data['idempotency_key'])) {
                $existing = $school->feeInvoices()->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    abort_unless((int) $existing->student_id === (int) $data['student_id'], 409, 'The invoice idempotency key was already used for another student.');

                    return $existing->load(['student', 'lineItems', 'transactions']);
                }
            }

            $student = Student::query()->where('school_id', $school->getKey())->findOrFail($data['student_id']);
            $assignment = ! empty($data['student_fee_assignment_id'])
                ? StudentFeeAssignment::query()->where('school_id', $school->getKey())->with(['structure.academicClass', 'structure.items.feeType'])->findOrFail($data['student_fee_assignment_id'])
                : null;
            if ($assignment) {
                abort_if((int) $assignment->student_id !== (int) $student->getKey(), 422, 'The fee assignment must belong to the selected student.');
            }
            $structure = $assignment?->structure;
            if (! $structure && ! empty($data['fee_structure_id'])) {
                $structure = FeeStructure::query()->where('school_id', $school->getKey())->with(['academicClass', 'items.feeType'])->findOrFail($data['fee_structure_id']);
            }
            if ($assignment && ! empty($data['fee_structure_id'])) {
                abort_if((int) $assignment->fee_structure_id !== (int) $data['fee_structure_id'], 422, 'The fee assignment and fee structure must match.');
            }
            $academicYearId = $data['academic_year_id'] ?? $assignment?->academic_year_id ?? $student->academic_year_id;
            if ($structure) {
                abort_if((int) $structure->academic_year_id !== (int) $academicYearId, 422, 'Invoice academic year must match the fee structure.');
                if ($structure->academicClass && $student->class_name) {
                    abort_unless($structure->academicClass->name === $student->class_name, 422, 'Fee structure class must match the student class.');
                }
            }
            $invoiceBranchId = $data['branch_id'] ?? $student->branch_id;
            if ($student->branch_id && $invoiceBranchId && (int) $student->branch_id !== (int) $invoiceBranchId) {
                abort(422, 'Invoice branch must match the student branch.');
            }

            $rawItems = $data['items'] ?? $structure?->items?->map(fn ($item): array => [
                'fee_type_id' => $item->fee_type_id,
                'fee_structure_item_id' => $item->id,
                'description' => $item->name,
                'amount' => $item->amount,
            ])->all() ?? [];
            abort_if($rawItems === [], 422, 'At least one fee item is required to generate an invoice.');

            $subtotalMinor = 0;
            $lineDiscountMinorTotal = 0;
            $legacyItems = [];
            $lineItems = [];
            foreach ($rawItems as $item) {
                $amountMinor = Money::toMinor($item['amount'] ?? 0);
                $lineDiscountMinor = Money::toMinor($item['discount_amount'] ?? 0);
                abort_if($lineDiscountMinor > $amountMinor, 422, 'A line-item discount cannot exceed its amount.');
                $netMinor = $amountMinor - $lineDiscountMinor;
                $subtotalMinor += $amountMinor;
                $lineDiscountMinorTotal += $lineDiscountMinor;
                $legacyItems[] = ['name' => $item['description'] ?? 'Fee item', 'amount' => Money::fromMinor($netMinor)];
                $lineItems[] = [
                    'school_id' => $school->getKey(),
                    'fee_type_id' => $item['fee_type_id'] ?? null,
                    'fee_structure_item_id' => $item['fee_structure_item_id'] ?? null,
                    'student_fee_assignment_id' => $assignment?->getKey(),
                    'fee_installment_id' => $item['fee_installment_id'] ?? null,
                    'description' => $item['description'] ?? 'Fee item',
                    'amount' => Money::fromMinor($amountMinor),
                    'discount_amount' => Money::fromMinor($lineDiscountMinor),
                    'net_amount' => Money::fromMinor($netMinor),
                    'metadata' => $item['metadata'] ?? null,
                ];
            }

            $discountMinor = $lineDiscountMinorTotal
                + Money::toMinor($data['discount'] ?? 0)
                + Money::toMinor($assignment?->discount_amount)
                + Money::toMinor($assignment?->scholarship_amount)
                + $this->approvedScholarshipDiscount($school, $student, $academicYearId, $data['due_date'], $subtotalMinor)
                + $this->siblingConcessionDiscount($school, $student, $data['sibling_concession_percent'] ?? null, $subtotalMinor)
                + Money::toMinor($data['sibling_concession_amount'] ?? 0);
            abort_if($discountMinor > $subtotalMinor, 422, 'Total discount cannot exceed the invoice subtotal.');
            $lateFeeMinor = Money::toMinor($data['late_fee_amount'] ?? 0);
            $advanceMinor = Money::toMinor($data['advance_adjustment_amount'] ?? 0);
            abort_if($advanceMinor > ($subtotalMinor - $discountMinor + $lateFeeMinor), 422, 'Advance adjustment cannot exceed the invoice balance.');
            $totalMinor = max(0, $subtotalMinor - $discountMinor + $lateFeeMinor - $advanceMinor);
            $status = $data['status'] ?? 'issued';
            if ($status !== 'draft' && $totalMinor > 0 && Carbon::parse($data['due_date'])->isBefore(today())) {
                $status = 'overdue';
            }
            $invoiceNumber = $data['invoice_number'] ?? $this->nextInvoiceNumber($school);

            $invoice = $school->feeInvoices()->create([
                'branch_id' => $invoiceBranchId,
                'academic_year_id' => $academicYearId,
                'academic_term_id' => $data['academic_term_id'] ?? null,
                'student_id' => $student->getKey(),
                'fee_structure_id' => $structure?->getKey(),
                'student_fee_assignment_id' => $assignment?->getKey(),
                'invoice_number' => $invoiceNumber,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'due_date' => $data['due_date'],
                'subtotal' => Money::fromMinor($subtotalMinor),
                'discount' => Money::fromMinor($discountMinor),
                'total' => Money::fromMinor($totalMinor),
                'amount_paid' => '0.00',
                'late_fee_amount' => Money::fromMinor($lateFeeMinor),
                'advance_adjustment_amount' => Money::fromMinor($advanceMinor),
                'currency' => $data['currency'] ?? $school->currency ?? 'INR',
                'status' => $status,
                'issued_at' => $status === 'draft' ? null : now(),
                'items' => $legacyItems,
            ]);
            $invoice->lineItems()->createMany($lineItems);

            return $invoice->refresh()->load(['student', 'lineItems', 'transactions']);
        });
    }

    public function studentInvoices(School $school, int $studentId): EloquentCollection
    {
        Student::query()->where('school_id', $school->getKey())->findOrFail($studentId);

        return FeeInvoice::query()->with(['lineItems', 'transactions'])
            ->where('school_id', $school->getKey())
            ->where('student_id', $studentId)
            ->latest('due_date')
            ->get();
    }

    public function createDiscount(School $school, array $data, ?int $actorId = null): FeeDiscount
    {
        $invoice = ! empty($data['fee_invoice_id'])
            ? $school->feeInvoices()->findOrFail($data['fee_invoice_id'])
            : null;
        if ($invoice && ! empty($data['student_id'])) {
            abort_if((int) $invoice->student_id !== (int) $data['student_id'], 422, 'The discount student must match the invoice student.');
        }
        $valueMinor = Money::toMinor($data['value']);
        abort_if(($data['discount_type'] ?? 'fixed') === 'percent' && $valueMinor > Money::toMinor('100.00'), 422, 'Percentage discounts cannot exceed 100 percent.');
        $amountMinor = ($data['discount_type'] ?? 'fixed') === 'percent'
            ? Money::percentage(Money::toMinor($invoice?->subtotal ?? 0), $data['value'])
            : $valueMinor;
        if ($invoice) {
            abort_if($amountMinor > Money::toMinor($invoice->subtotal), 422, 'Discount cannot exceed invoice subtotal.');
        }

        return FeeDiscount::query()->create([
            'school_id' => $school->getKey(),
            'student_id' => $data['student_id'] ?? $invoice?->student_id,
            'fee_invoice_id' => $invoice?->getKey(),
            'name' => $data['name'],
            'discount_type' => $data['discount_type'] ?? 'fixed',
            'value' => Money::fromMinor($valueMinor),
            'amount' => Money::fromMinor($amountMinor),
            'reason' => $data['reason'] ?? null,
            'status' => $data['status'] ?? 'pending',
            'created_by' => $actorId,
        ]);
    }

    public function createScholarship(School $school, array $data, ?int $actorId = null): Scholarship
    {
        $student = Student::query()->where('school_id', $school->getKey())->findOrFail($data['student_id']);
        $branchId = $data['branch_id'] ?? $student->branch_id;
        if ($student->branch_id && $branchId && (int) $student->branch_id !== (int) $branchId) {
            abort(422, 'Scholarship branch must match the student branch.');
        }
        abort_if(($data['discount_type'] ?? 'fixed') === 'percent' && Money::toMinor($data['discount_value']) > Money::toMinor('100.00'), 422, 'Percentage scholarships cannot exceed 100 percent.');

        return Scholarship::query()->create([
            'school_id' => $school->getKey(),
            'branch_id' => $branchId,
            'academic_year_id' => $data['academic_year_id'],
            'student_id' => $student->getKey(),
            'name' => $data['name'],
            'eligibility_criteria' => $data['eligibility_criteria'] ?? null,
            'discount_type' => $data['discount_type'] ?? 'fixed',
            'discount_value' => Money::fromMinor(Money::toMinor($data['discount_value'])),
            'status' => $data['status'] ?? 'pending',
            'starts_on' => $data['starts_on'] ?? null,
            'ends_on' => $data['ends_on'] ?? null,
            'created_by' => $actorId,
        ])->load('student');
    }

    public function reviewScholarship(School $school, int $scholarshipId, string $status, ?int $actorId = null): Scholarship
    {
        $scholarship = $school->scholarships()->findOrFail($scholarshipId);
        abort_if($scholarship->status !== 'pending', 409, 'Only pending scholarships can be reviewed.');

        $scholarship->update([
            'status' => $status,
            'approved_by' => $status === 'approved' ? $actorId : null,
            'approved_at' => $status === 'approved' ? now() : null,
        ]);

        return $scholarship->refresh()->load('student');
    }

    public function addAdjustment(School $school, int $invoiceId, array $data, ?int $actorId = null): FeeAdjustment
    {
        $invoice = $school->feeInvoices()->findOrFail($invoiceId);
        $amountMinor = Money::toMinor($data['amount']);
        abort_if($amountMinor === 0, 422, 'Adjustment amount must be greater than zero.');

        return FeeAdjustment::query()->create([
            'school_id' => $school->getKey(),
            'fee_invoice_id' => $invoice->getKey(),
            'adjustment_type' => $data['adjustment_type'],
            'amount' => Money::fromMinor($amountMinor),
            'reason' => $data['reason'],
            'status' => $data['status'] ?? 'pending',
            'created_by' => $actorId,
        ])->load('invoice');
    }

    public function applyPenalty(School $school, int $invoiceId, array $data, ?int $actorId = null): FeePenalty
    {
        return DB::transaction(function () use ($school, $invoiceId, $data, $actorId): FeePenalty {
            $invoice = $school->feeInvoices()->lockForUpdate()->findOrFail($invoiceId);
            abort_if(in_array($invoice->status, ['cancelled', 'paid'], true), 422, 'A penalty cannot be applied to this invoice.');

            $amountMinor = Money::toMinor($data['amount']);
            abort_if($amountMinor === 0, 422, 'Penalty amount must be greater than zero.');

            $penalty = FeePenalty::query()->create([
                'school_id' => $school->getKey(),
                'fee_invoice_id' => $invoice->getKey(),
                'name' => $data['name'],
                'amount' => Money::fromMinor($amountMinor),
                'applied_on' => $data['applied_on'] ?? today(),
                'reason' => $data['reason'] ?? null,
                'status' => 'applied',
                'created_by' => $actorId,
            ]);

            $newTotalMinor = Money::toMinor($invoice->total) + $amountMinor;
            $isPastDue = $invoice->due_date?->isBefore(today()) === true;
            $invoice->update([
                'total' => Money::fromMinor($newTotalMinor),
                'late_fee_amount' => Money::fromMinor(Money::toMinor($invoice->late_fee_amount) + $amountMinor),
                'status' => $isPastDue ? 'overdue' : (Money::toMinor($invoice->amount_paid) > 0 ? 'partially_paid' : 'issued'),
            ]);

            return $penalty->load('invoice');
        });
    }

    public function cancelInvoice(School $school, int $invoiceId, string $reason, ?int $actorId = null): FeeInvoice
    {
        return DB::transaction(function () use ($school, $invoiceId, $reason, $actorId): FeeInvoice {
            $invoice = $school->feeInvoices()->lockForUpdate()->findOrFail($invoiceId);
            abort_if($invoice->status === 'cancelled', 409, 'This invoice is already cancelled.');

            $creditMinor = max(0, Money::toMinor($invoice->total) - Money::toMinor($invoice->amount_paid));
            if ($creditMinor > 0) {
                FeeCreditNote::query()->create([
                    'school_id' => $school->getKey(),
                    'fee_invoice_id' => $invoice->getKey(),
                    'credit_note_number' => $this->nextCreditNoteNumber($school),
                    'amount' => Money::fromMinor($creditMinor),
                    'reason' => $reason,
                    'status' => 'issued',
                    'issued_by' => $actorId,
                ]);
            }

            $invoice->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $actorId, 'cancellation_reason' => $reason]);

            return $invoice->refresh()->load(['student', 'lineItems', 'creditNotes']);
        });
    }

    public function outstanding(School $school): array
    {
        $activeQuery = $this->activeInvoiceQuery($school);
        $openQuery = $this->openInvoiceQuery($school);
        $activeInvoices = (clone $activeQuery)->get(['total', 'amount_paid', 'student_id', 'due_date']);
        $openInvoicesCollection = (clone $openQuery)->get(['student_id']);
        $overdueInvoices = $activeInvoices->filter(fn ($invoice): bool => (float) $invoice->amount_paid < (float) $invoice->total && $invoice->due_date?->isBefore(today()));

        return [
            'invoices' => $openInvoicesCollection->count(),
            'students' => $openInvoicesCollection->pluck('student_id')->unique()->count(),
            'billed' => Money::fromMinor(Money::toMinor((string) $activeInvoices->sum(fn ($invoice): float => (float) $invoice->total))),
            'collected' => Money::fromMinor(Money::toMinor((string) $activeInvoices->sum(fn ($invoice): float => (float) $invoice->amount_paid))),
            'outstanding' => Money::fromMinor(Money::toMinor((string) $activeInvoices->sum(fn ($invoice): float => (float) $invoice->total - (float) $invoice->amount_paid))),
            'overdue_invoices' => $overdueInvoices->count(),
            'overdue' => Money::fromMinor(Money::toMinor((string) $overdueInvoices->sum(fn ($invoice): float => (float) $invoice->total - (float) $invoice->amount_paid))),
        ];
    }

    public function collectionSummary(School $school): array
    {
        $summary = $this->outstanding($school);
        $billedMinor = Money::toMinor($summary['billed']);
        $collectedMinor = Money::toMinor($summary['collected']);

        $rateBasis = $billedMinor > 0 ? intdiv($collectedMinor * 10000, $billedMinor) : 0;

        return $summary + ['collection_rate' => intdiv($rateBasis, 100).'.'.str_pad((string) ($rateBasis % 100), 2, '0', STR_PAD_LEFT)];
    }

    private function activeInvoiceQuery(School $school): Builder
    {
        return $school->feeInvoices()->whereNotIn('status', ['cancelled', 'draft']);
    }

    private function openInvoiceQuery(School $school): Builder
    {
        return $this->activeInvoiceQuery($school)->whereColumn('amount_paid', '<', 'total');
    }

    private function approvedScholarshipDiscount(School $school, Student $student, ?int $academicYearId, string $dueDate, int $subtotalMinor): int
    {
        if (! $academicYearId || ! $subtotalMinor) {
            return 0;
        }

        return Scholarship::query()
            ->where('school_id', $school->getKey())
            ->where('student_id', $student->getKey())
            ->where('academic_year_id', $academicYearId)
            ->where('status', 'approved')
            ->where(function (Builder $query) use ($dueDate): void {
                $query->whereNull('starts_on')->orWhereDate('starts_on', '<=', $dueDate);
            })
            ->where(function (Builder $query) use ($dueDate): void {
                $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $dueDate);
            })
            ->get()
            ->sum(fn (Scholarship $scholarship): int => $scholarship->discount_type === 'percent'
                ? Money::percentage($subtotalMinor, $scholarship->discount_value)
                : Money::toMinor($scholarship->discount_value));
    }

    private function siblingConcessionDiscount(School $school, Student $student, string|int|float|null $percentage, int $subtotalMinor): int
    {
        $percentageMinor = Money::toMinor($percentage);
        if (! $percentageMinor || ! $subtotalMinor) {
            return 0;
        }
        abort_if($percentageMinor > Money::toMinor('100.00'), 422, 'Sibling concessions cannot exceed 100 percent.');

        $guardianIds = StudentGuardian::query()
            ->where('school_id', $school->getKey())
            ->where('student_id', $student->getKey())
            ->pluck('guardian_id');
        if ($guardianIds->isEmpty()) {
            return 0;
        }

        $siblingCount = StudentGuardian::query()
            ->where('school_id', $school->getKey())
            ->whereIn('guardian_id', $guardianIds)
            ->where('student_id', '!=', $student->getKey())
            ->distinct('student_id')
            ->count('student_id');

        return $siblingCount > 0 ? Money::percentage($subtotalMinor, $percentage) : 0;
    }

    private function nextInvoiceNumber(School $school): string
    {
        do {
            $number = 'INV-'.now()->format('Ym').'-'.Str::upper(Str::random(8));
        } while ($school->feeInvoices()->where('invoice_number', $number)->exists());

        return $number;
    }

    private function nextCreditNoteNumber(School $school): string
    {
        do {
            $number = 'CN-'.now()->format('Ym').'-'.Str::upper(Str::random(8));
        } while (FeeCreditNote::query()->where('school_id', $school->getKey())->where('credit_note_number', $number)->exists());

        return $number;
    }
}
