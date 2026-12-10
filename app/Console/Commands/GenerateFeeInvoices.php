<?php

namespace App\Console\Commands;

use App\Models\FeeInvoiceItem;
use App\Models\School;
use App\Models\StudentFeeAssignment;
use App\Services\FeeManagementService;
use App\Support\Money;
use App\Support\TenantContext;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

#[Signature('fees:generate-invoices {--school= : Limit generation to one school ID}')]
#[Description('Generate due fee invoices from active installment assignments.')]
class GenerateFeeInvoices extends Command
{
    public function handle(FeeManagementService $fees): int
    {
        $today = today();
        $query = StudentFeeAssignment::withoutGlobalScopes()
            ->where('status', 'active')
            ->where(function (Builder $assignmentQuery) use ($today): void {
                $assignmentQuery->whereNull('starts_on')->orWhereDate('starts_on', '<=', $today);
            })
            ->where(function (Builder $assignmentQuery) use ($today): void {
                $assignmentQuery->whereNull('ends_on')->orWhereDate('ends_on', '>=', $today);
            });
        if ($this->option('school')) {
            $query->where('school_id', (int) $this->option('school'));
        }

        $generated = 0;
        $query->chunkById(100, function (Collection $assignments) use ($fees, $today, &$generated): void {
            foreach ($assignments as $assignmentRecord) {
                $school = School::withoutGlobalScopes()->with('tenant')->findOrFail($assignmentRecord->school_id);
                abort_unless($school->tenant, 500, 'The school tenant could not be resolved.');
                $context = app(TenantContext::class);
                $context->push();
                $context->set($school->tenant);

                try {
                    $assignment = StudentFeeAssignment::query()
                        ->with(['student', 'structure.installments'])
                        ->findOrFail($assignmentRecord->getKey());
                    foreach ($assignment->structure?->installments ?? [] as $installment) {
                        if ($installment->due_date?->isAfter($today) || Money::toMinor($installment->amount) <= 0) {
                            continue;
                        }
                        if (FeeInvoiceItem::query()
                            ->where('school_id', $assignment->school_id)
                            ->where('student_fee_assignment_id', $assignment->getKey())
                            ->where('fee_installment_id', $installment->getKey())
                            ->exists()) {
                            continue;
                        }

                        $fees->generateInvoice($school, [
                            'student_id' => $assignment->student_id,
                            'student_fee_assignment_id' => $assignment->getKey(),
                            'due_date' => $installment->due_date->toDateString(),
                            'currency' => $school->currency ?? 'INR',
                            'items' => [[
                                'fee_installment_id' => $installment->getKey(),
                                'description' => $installment->name,
                                'amount' => $installment->amount,
                            ]],
                        ]);
                        $generated++;
                    }
                } finally {
                    $context->restore();
                }
            }
        });

        $this->info("{$generated} fee invoices generated.");

        return self::SUCCESS;
    }
}
