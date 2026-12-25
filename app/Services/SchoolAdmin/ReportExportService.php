<?php

namespace App\Services\SchoolAdmin;

use App\Models\School;

class ReportExportService
{
    /** @param array<string, mixed> $definition
     * @param  iterable<int, array<string, mixed>>  $rows
     */
    public function renderExcel(School $school, array $definition, iterable $rows): string
    {
        $schoolName = (string) $school->getAttribute('name');
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>table{border-collapse:collapse}th,td{border:1px solid #999;padding:5px}th{background:#e8eef7}</style></head><body>';
        $html .= '<h1>'.$this->escape($schoolName.' — '.$definition['title']).'</h1><table><thead><tr>';
        foreach ($definition['columns'] as $column) {
            $html .= '<th>'.$this->escape((string) $column).'</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($this->values($row, $definition) as $value) {
                $html .= '<td>'.$this->escape($value).'</td>';
            }
            $html .= '</tr>';
        }

        return $html.'</tbody></table></body></html>';
    }

    /** @param array<string, mixed> $definition
     * @param  iterable<int, array<string, mixed>>  $rows
     */
    public function renderPdf(School $school, array $definition, iterable $rows): string
    {
        $lines = [(string) $school->getAttribute('name').' — '.$definition['title'], 'Generated '.now()->format('d M Y H:i')];
        foreach ($rows as $row) {
            $lines[] = implode(' | ', $this->values($row, $definition));
        }

        return $this->buildPdf($lines);
    }

    /** @param array<string, mixed> $definition
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    public function values(array $row, array $definition): array
    {
        $keys = match ($definition['title']) {
            'Academic Reports' => ['student', 'admission_number', 'class', 'exam', 'academic_year', 'percentage', 'grade', 'status'],
            'HR & Payroll' => ['period', 'employee_count', 'gross_total', 'deductions_total', 'net_total', 'status', 'paid_at'],
            'Transport Reports' => ['student', 'admission_number', 'route', 'vehicle', 'stop', 'starts_on', 'ends_on', 'status'],
            'Inventory Reports' => ['sku', 'name', 'category', 'warehouse', 'on_hand', 'reorder_level', 'unit_cost', 'stock_value', 'status'],
            'Vendor Reports' => ['order', 'vendor', 'status', 'subtotal', 'commission', 'vendor_total', 'created'],
            default => array_keys($row),
        };

        return array_map(function (string $key) use ($row): string {
            $value = $row[$key] ?? '—';
            if ($value instanceof \DateTimeInterface) {
                return $value->format('Y-m-d H:i');
            }

            return is_scalar($value) && (string) $value !== '' ? (string) $value : '—';
        }, $keys);
    }

    /** @param list<string> $lines */
    private function buildPdf(array $lines): string
    {
        $commands = ['BT', '/F1 14 Tf', '50 750 Td', '('.$this->escapePdf($lines[0] ?? 'Report').') Tj', '/F1 9 Tf'];
        foreach (array_slice($lines, 1, 38) as $line) {
            $commands[] = '0 -18 Td';
            $commands[] = '('.$this->escapePdf(mb_substr($line, 0, 120)).') Tj';
        }
        $commands[] = 'ET';
        $stream = implode("\n", $commands);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($stream).' >>'."\nstream\n".$stream."\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];

        foreach ($objects as $index => $object) {
            $number = $index + 1;
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($index = 1; $index <= count($objects); $index++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$index]);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function escapePdf(string $value): string
    {
        $value = preg_replace('/[^\x20-\x7E]/', '?', $value) ?? '';

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
    }
}
