<?php

namespace Tests\Unit;

use App\Events\AssignmentEvaluated;
use App\Events\AssignmentPublished;
use App\Events\AssignmentSubmitted;
use App\Jobs\SendAssignmentEvaluatedNotifications;
use App\Jobs\SendAssignmentPublishedNotifications;
use App\Jobs\SendAssignmentSubmittedNotification;
use App\Listeners\HandleAssignmentEvaluated;
use App\Listeners\HandleAssignmentPublished;
use App\Listeners\HandleAssignmentSubmitted;
use App\Models\Assignment;
use App\Models\AssignmentEvaluation;
use App\Models\AssignmentSubmission;
use App\Models\Branch;
use App\Models\Concerns\BelongsToSchool;
use App\Models\SchoolSetting;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Repositories\TenantRepository;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class ArchitectureBoundariesTest extends TestCase
{
    public function test_school_owned_models_use_the_shared_school_concern(): void
    {
        $this->assertContains(BelongsToSchool::class, class_uses_recursive(Branch::class));
        $this->assertContains(BelongsToSchool::class, class_uses_recursive(SchoolSetting::class));

        $query = (new Branch)->newQuery()->forSchool(42);

        $this->assertSame([42], $query->getBindings());
    }

    public function test_repository_contract_resolves_to_the_default_implementation(): void
    {
        $this->assertInstanceOf(TenantRepository::class, app(TenantRepositoryInterface::class));
    }

    public function test_assignment_event_listeners_dispatch_their_queue_jobs(): void
    {
        Bus::fake();

        $assignment = new Assignment;
        $assignment->setRawAttributes(['id' => 101, 'tenant_id' => 7]);
        $submission = new AssignmentSubmission;
        $submission->setRawAttributes(['id' => 202, 'tenant_id' => 7]);
        $evaluation = new AssignmentEvaluation;
        $evaluation->setRawAttributes(['id' => 303, 'tenant_id' => 7]);

        (new HandleAssignmentPublished)->handle(new AssignmentPublished($assignment));
        (new HandleAssignmentSubmitted)->handle(new AssignmentSubmitted($submission));
        (new HandleAssignmentEvaluated)->handle(new AssignmentEvaluated($evaluation));

        Bus::assertDispatched(SendAssignmentPublishedNotifications::class, fn ($job): bool => $job->assignmentId === 101 && $job->tenantId === 7);
        Bus::assertDispatched(SendAssignmentSubmittedNotification::class, fn ($job): bool => $job->submissionId === 202 && $job->tenantId === 7);
        Bus::assertDispatched(SendAssignmentEvaluatedNotifications::class, fn ($job): bool => $job->evaluationId === 303 && $job->tenantId === 7);
    }
}
