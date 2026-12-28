<?php

namespace Tests\Unit;

use App\Services\SchoolAdmin\ReportService;
use App\Support\TenantCache;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReportServiceTest extends TestCase
{
    public function test_report_filters_are_normalised_for_queries_and_schedules(): void
    {
        $service = $this->service();

        $this->assertSame([
            'date_from' => '2026-01-01',
            'date_to' => '2026-01-31',
            'branch_id' => 4,
            'academic_year_id' => 8,
            'class_name' => 'Grade 8',
            'section' => 'A',
            'status' => 'paid',
            'search' => 'student',
        ], $service->normaliseReportFilters([
            'date_from' => '2026-01-01',
            'date_to' => '2026-01-31',
            'branch_id' => '4',
            'academic_year_id' => '8',
            'class_name' => ' Grade 8 ',
            'section' => ' A ',
            'status' => 'PAID',
            'search' => ' student ',
        ]));
    }

    public function test_invalid_report_dates_are_validation_errors(): void
    {
        $this->expectException(ValidationException::class);

        $this->service()->normaliseReportFilters(['date_from' => 'not-a-date']);
    }

    private function service(): ReportService
    {
        return new ReportService(
            Request::create('/reports', 'GET'),
            new TenantCache(new TenantContext),
        );
    }
}
