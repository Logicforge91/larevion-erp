<?php

namespace Tests\Feature;

use App\Models\PerformanceMetric;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PerformanceTelemetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_exposes_query_count_time_and_duplicate_query_headers(): void
    {
        Route::middleware('web')->get('/testing/performance-telemetry', function (): string {
            event(new QueryExecuted('select * from users where id = ?', [1], 12.5, DB::connection()));
            event(new QueryExecuted('select  *  from users where id = ?', [2], 12.5, DB::connection()));

            return 'ok';
        });

        $response = $this->get('/testing/performance-telemetry');

        $response->assertOk()
            ->assertHeader('X-DB-Query-Count', '2')
            ->assertHeader('X-DB-Query-Time-ms', '25')
            ->assertHeader('X-DB-Duplicate-Query-Count', '1')
            ->assertHeader('Server-Timing', 'db;dur=25');

        $this->assertDatabaseHas('performance_metrics', [
            'environment' => 'testing',
            'method' => 'GET',
            'status' => 200,
            'duplicate_query_count' => 1,
        ]);

        self::assertSame(1, PerformanceMetric::query()->count());
    }
}
