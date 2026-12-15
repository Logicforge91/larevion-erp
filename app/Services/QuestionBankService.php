<?php

namespace App\Services;

use App\Models\Question;
use App\Models\QuestionBank;
use App\Models\School;
use App\Models\User;
use App\Services\SchoolAdmin\AuditService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

class QuestionBankService
{
    public function __construct(private readonly AuditService $auditService) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginateForViewer(School $school, User $viewer, array $filters): LengthAwarePaginator
    {
        $this->authorizeStaff($viewer);

        return QuestionBank::query()
            ->with(['subject:id,code,name', 'academicClass:id,name'])
            ->withCount('questions')
            ->where('school_id', $school->getKey())
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->when($filters['subject_id'] ?? null, fn (Builder $query, int $subjectId): Builder => $query->where('subject_id', $subjectId))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search): Builder => $query->where(function (Builder $searchQuery) use ($search): void {
                $searchQuery->where('name', 'like', '%'.$search.'%')->orWhere('code', 'like', '%'.$search.'%');
            }))
            ->latest('id')
            ->paginate(min(max((int) ($filters['per_page'] ?? 25), 1), 100));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(School $school, User $actor, array $payload): QuestionBank
    {
        $this->authorizeStaff($actor);

        return DB::transaction(function () use ($school, $actor, $payload): QuestionBank {
            $bank = QuestionBank::query()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'created_by' => $actor->getKey(),
                'subject_id' => $payload['subject_id'] ?? null,
                'academic_class_id' => $payload['academic_class_id'] ?? null,
                'name' => $payload['name'],
                'code' => $payload['code'],
                'description' => $payload['description'] ?? null,
                'status' => $payload['status'] ?? 'active',
                'metadata' => $payload['metadata'] ?? null,
            ]);
            $this->createQuestions($bank, $school, $payload['questions']);
            $this->auditService->record($school, 'question_bank.created', QuestionBank::class, $bank->getKey(), [
                'question_count' => count($payload['questions']),
            ]);

            return $bank->load(['subject', 'academicClass', 'questions.options']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function addQuestions(School $school, User $actor, int $bankId, array $payload): EloquentCollection
    {
        $this->authorizeStaff($actor);
        $bank = QuestionBank::query()->where('school_id', $school->getKey())->findOrFail($bankId);

        return DB::transaction(function () use ($school, $bank, $payload, $actor): EloquentCollection {
            $questions = $this->createQuestions($bank, $school, $payload['questions']);
            $this->auditService->record($school, 'question_bank.questions_added', QuestionBank::class, $bank->getKey(), [
                'question_count' => $questions->count(),
                'actor_id' => $actor->getKey(),
            ]);

            return $questions;
        });
    }

    public function findForViewer(School $school, User $viewer, int $bankId): QuestionBank
    {
        $this->authorizeStaff($viewer);

        return QuestionBank::query()
            ->with(['subject', 'academicClass', 'questions.options'])
            ->where('school_id', $school->getKey())
            ->findOrFail($bankId);
    }

    /**
     * @param  array<int, array<string, mixed>>  $questionPayloads
     * @return EloquentCollection<int, Question>
     */
    private function createQuestions(QuestionBank $bank, School $school, array $questionPayloads): EloquentCollection
    {
        $nextSortOrder = ((int) $bank->questions()->max('sort_order')) + 1;
        $questions = new EloquentCollection;

        foreach ($questionPayloads as $index => $questionData) {
            $question = $bank->questions()->create([
                'tenant_id' => $school->tenant_id,
                'school_id' => $school->getKey(),
                'question_type' => $questionData['question_type'] ?? 'single_choice',
                'prompt' => $questionData['prompt'],
                'marks' => $questionData['marks'] ?? 1,
                'sort_order' => $questionData['sort_order'] ?? ($nextSortOrder + $index),
                'evaluation_mode' => $questionData['evaluation_mode'] ?? 'automatic',
                'answer_key' => $questionData['answer_key'] ?? null,
            ]);

            foreach ($questionData['options'] ?? [] as $optionIndex => $optionData) {
                $question->options()->create([
                    'tenant_id' => $school->tenant_id,
                    'school_id' => $school->getKey(),
                    'option_text' => $optionData['option_text'],
                    'sort_order' => $optionData['sort_order'] ?? ($optionIndex + 1),
                    'is_correct' => $optionData['is_correct'] ?? false,
                ]);
            }

            $questions->push($question->load('options'));
        }

        return $questions;
    }

    private function authorizeStaff(User $actor): void
    {
        abort_unless(in_array($actor->role, ['super_admin', 'school_admin', 'principal', 'teacher'], true), 403, 'Only authorized staff can manage question banks.');
    }
}
