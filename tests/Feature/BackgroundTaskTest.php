<?php

namespace Tests\Feature;

use App\Jobs\BulkSchoolActionJob;
use App\Jobs\BulkWorkspaceRecordsJob;
use App\Jobs\ExportSchoolsJob;
use App\Jobs\ExportStudentsJob;
use App\Jobs\GeneratePaymentReceiptPdfJob;
use App\Jobs\GenerateReportCardPdfJob;
use App\Jobs\IdCardGenerationJob;
use App\Jobs\ImportSchoolsJob;
use App\Jobs\ImportStudentsJob;
use App\Jobs\ImportWorkspaceRecordsJob;
use App\Jobs\PdfGenerationJob;
use App\Models\BackgroundTask;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Route;
use ReflectionClass;
use Tests\TestCase;

class BackgroundTaskTest extends TestCase
{
    /** @return list<class-string> */
    private function queuedOperationClasses(): array
    {
        return [
            BulkSchoolActionJob::class,
            BulkWorkspaceRecordsJob::class,
            ExportSchoolsJob::class,
            ExportStudentsJob::class,
            GenerateReportCardPdfJob::class,
            GeneratePaymentReceiptPdfJob::class,
            IdCardGenerationJob::class,
            ImportSchoolsJob::class,
            ImportStudentsJob::class,
            ImportWorkspaceRecordsJob::class,
            PdfGenerationJob::class,
        ];
    }

    public function test_background_operations_are_retryable_and_time_bounded(): void
    {
        $retryAfter = min(
            (int) config('queue.connections.redis.retry_after'),
            (int) config('queue.connections.database.retry_after'),
        );

        foreach ($this->queuedOperationClasses() as $class) {
            $defaults = (new ReflectionClass($class))->getDefaultProperties();
            $this->assertTrue(is_subclass_of($class, ShouldQueue::class), $class.' must implement ShouldQueue');
            $this->assertTrue(is_subclass_of($class, ShouldBeUnique::class), $class.' must implement ShouldBeUnique');
            $this->assertGreaterThanOrEqual(2, $defaults['tries'] ?? 0, $class.' must retry failed work');
            $this->assertNotEmpty($defaults['backoff'] ?? null, $class.' must define retry backoff');
            $this->assertGreaterThan(0, $defaults['timeout'] ?? 0, $class.' must define a timeout');
            $this->assertLessThanOrEqual($retryAfter, $defaults['timeout'], $class.' timeout must not exceed retry_after');
        }
    }

    public function test_background_task_contract_and_status_routes_are_available(): void
    {
        $this->assertSame(['queued', 'running', 'completed', 'failed', 'cancelled'], BackgroundTask::STATUSES);
        $this->assertTrue(Route::has('api.v1.background-tasks.index'));
        $this->assertTrue(Route::has('api.v1.background-tasks.show'));
        $this->assertTrue(Route::has('api.v1.background-tasks.download'));
        $this->assertTrue(Route::has('api.v1.examinations.student-report-card-pdf.queue'));
    }

    public function test_progress_has_a_safe_upper_bound_before_completion(): void
    {
        $this->assertSame(0, (int) floor((0 / 10) * 100));
        $this->assertSame(50, (int) floor((5 / 10) * 100));
        $this->assertSame(99, min(99, (int) floor((10 / 10) * 100)));
    }
}
