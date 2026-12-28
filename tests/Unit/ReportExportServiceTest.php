<?php

namespace Tests\Unit;

use App\Models\School;
use App\Services\SchoolAdmin\ReportExportService;
use PHPUnit\Framework\TestCase;

class ReportExportServiceTest extends TestCase
{
    public function test_report_exports_have_real_pdf_and_excel_payloads(): void
    {
        $school = (new School)->forceFill(['name' => 'Greenwood Academy']);
        $definition = [
            'title' => 'Inventory Reports',
            'columns' => ['SKU', 'Item', 'Category', 'Warehouse', 'On hand', 'Reorder level', 'Unit cost', 'Stock value', 'Status'],
        ];
        $rows = [[
            'sku' => 'PEN-001',
            'name' => 'Blue pen',
            'category' => 'Stationery',
            'warehouse' => 'Main',
            'on_hand' => 20,
            'reorder_level' => 5,
            'unit_cost' => '1.50',
            'stock_value' => '30.00',
            'status' => 'active',
        ]];
        $service = new ReportExportService;

        $pdf = $service->renderPdf($school, $definition, $rows);
        $excel = $service->renderExcel($school, $definition, $rows);

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('Greenwood Academy', $pdf);
        $this->assertStringContainsString('<table>', $excel);
        $this->assertStringContainsString('PEN-001', $excel);
    }

    public function test_pdf_export_keeps_rows_after_the_first_page(): void
    {
        $school = (new School)->forceFill(['name' => 'Greenwood Academy']);
        $definition = [
            'title' => 'Inventory Reports',
            'columns' => ['SKU', 'Item', 'Category', 'Warehouse', 'On hand', 'Reorder level', 'Unit cost', 'Stock value', 'Status'],
        ];
        $rows = array_map(fn (int $index): array => [
            'sku' => 'PEN-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
            'name' => 'Item '.$index,
            'category' => 'Stationery',
            'warehouse' => 'Main',
            'on_hand' => $index,
            'reorder_level' => 5,
            'unit_cost' => '1.50',
            'stock_value' => (string) ($index * 1.5),
            'status' => 'active',
        ], range(1, 45));

        $pdf = (new ReportExportService)->renderPdf($school, $definition, $rows);

        $this->assertStringContainsString('PEN-001', $pdf);
        $this->assertStringContainsString('PEN-036', $pdf);
        $this->assertStringContainsString('PEN-045', $pdf);
        $this->assertSame(2, substr_count($pdf, '/Type /Page '));
    }

    public function test_attendance_report_exports_use_attendance_columns(): void
    {
        $values = (new ReportExportService)->values([
            'id' => 42,
            'student' => 'Asha Perera',
            'admission_number' => 'ADM-42',
            'date' => '2026-12-28',
            'class' => 'Grade 8',
            'section' => 'A',
            'period' => 'full-day',
            'status' => 'PRESENT',
            'remarks' => 'On time',
        ], [
            'title' => 'Attendance Reports',
            'columns' => ['Student', 'Admission number', 'Date', 'Class', 'Section', 'Period', 'Status', 'Remarks'],
        ]);

        $this->assertSame(['Asha Perera', 'ADM-42', '2026-12-28', 'Grade 8', 'A', 'full-day', 'PRESENT', 'On time'], $values);
    }
}
