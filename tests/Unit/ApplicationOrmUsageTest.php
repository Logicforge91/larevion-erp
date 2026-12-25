<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class ApplicationOrmUsageTest extends TestCase
{
    public function test_application_code_uses_eloquent_and_limits_raw_sql_to_approved_aggregates(): void
    {
        $forbiddenPatterns = [
            'DB::table(',
            'DB::raw(',
            'DB::select(',
            'DB::insert(',
            'DB::update(',
            'DB::delete(',
            'DB::statement(',
            'whereRaw(',
            'orWhereRaw(',
            'havingRaw(',
            'orderByRaw(',
            'groupByRaw(',
        ];
        $approvedSelectRawExpressions = [
            'Http/Controllers/Api/V1/LibraryManagementController.php' => [
                'COALESCE(SUM(CASE WHEN fine_amount > fine_paid_amount',
            ],
            'Services/Operations/ScreenRowsService.php' => [
                'COUNT(*) AS total, SUM(CASE WHEN',
                'selectRaw(implode(', ', $expressions))',
            ],
            'Services/RoleDashboardService.php' => [
                'COALESCE(SUM(amount_paid), 0) AS collected_all',
                "SUM(CASE WHEN screen IN ('catalogue', 'add-book', 'book-copies')",
                "SUM(CASE WHEN screen = 'route-builder'",
            ],
            'Services/SchoolAdmin/ReportService.php' => [
                'selectRaw("TRIM(CONCAT(COALESCE(students.first_name',
                'selectRaw("TRIM(CONCAT(COALESCE(students.class_name',
                'selectRaw("COALESCE(exams.name,',
                'selectRaw("COALESCE(years.name,',
                "selectRaw('COALESCE(results.result_status",
                'selectRaw("CONCAT(period_year,',
                'selectRaw("COALESCE(routes.name,',
                'selectRaw("COALESCE(vehicles.registration_number,',
                'selectRaw("COALESCE(stops.name,',
                'selectRaw("COALESCE(categories.name,',
                'selectRaw("COALESCE(warehouses.name,',
                "selectRaw('COALESCE((SELECT SUM(m.quantity)",
                'selectRaw("CASE WHEN items.is_active',
                "selectRaw('vendor_orders.subtotal_minor / 100",
                "selectRaw('vendor_orders.commission_minor / 100",
                "selectRaw('vendor_orders.vendor_total_minor / 100",
            ],
        ];
        $backupCommand = base_path('app/Console/Commands/BackupDatabase.php');
        $violations = [];

        foreach (File::allFiles(base_path('app')) as $file) {
            if ($file->getRealPath() === $backupCommand) {
                continue;
            }

            $relativePath = $file->getRelativePathname();
            $lines = preg_split('/\R/', File::get($file->getRealPath())) ?: [];
            foreach ($lines as $lineNumber => $line) {
                foreach ($forbiddenPatterns as $pattern) {
                    if (str_contains($line, $pattern)) {
                        $violations[] = $relativePath.':'.($lineNumber + 1).' contains '.$pattern;
                    }
                }

                if (str_contains($line, 'selectRaw(')
                    && ! $this->isApprovedSelectRawUsage($relativePath, $line, $approvedSelectRawExpressions)) {
                    $violations[] = $relativePath.':'.($lineNumber + 1).' contains an unapproved selectRaw() expression';
                }
            }
        }

        self::assertSame([], $violations, implode(PHP_EOL, $violations));
    }

    /**
     * @param  array<string, list<string>>  $approvedSelectRawExpressions
     */
    private function isApprovedSelectRawUsage(string $relativePath, string $line, array $approvedSelectRawExpressions): bool
    {
        foreach ($approvedSelectRawExpressions[$relativePath] ?? [] as $expression) {
            if (str_contains($line, $expression)) {
                return true;
            }
        }

        return false;
    }
}
