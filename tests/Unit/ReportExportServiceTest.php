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
}
