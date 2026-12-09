<?php

namespace App\Services;

use App\Models\ReportCard;

class ReportCardPdfService
{
    public function render(ReportCard $reportCard): string
    {
        $reportCard->loadMissing(['exam', 'student', 'studentResult.items.subject']);
        $result = $reportCard->studentResult;
        $lines = [
            'REPORT CARD',
            'Examination: '.($reportCard->exam?->name ?? 'Examination'),
            'Student: '.($reportCard->student?->full_name ?? 'Student'),
            'Admission number: '.($reportCard->student?->admission_number ?? '-'),
            'Status: '.strtoupper((string) ($result?->result_status ?? 'pending')),
            '----------------------------------------',
            'Subject                         Marks / Maximum      Grade',
        ];

        foreach ($result?->items ?? [] as $item) {
            $subject = str_pad(substr((string) ($item->subject?->name ?? 'Subject'), 0, 28), 30);
            $marks = ($item->marks ?? '-').' / '.$item->maximum_marks;
            $lines[] = $subject.str_pad($marks, 21).($item->grade ?? '-');
        }

        $lines[] = '----------------------------------------';
        $lines[] = 'Total: '.($result?->total_marks ?? '-').' / '.($result?->maximum_marks ?? '-');
        $lines[] = 'Percentage: '.($result?->percentage ?? '-');
        $lines[] = 'Grade: '.($result?->grade ?? '-').'    GPA: '.($result?->gpa ?? '-');

        return $this->buildPdf($lines);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildPdf(array $lines): string
    {
        $commands = ['BT', '/F1 16 Tf', '50 750 Td', '('.$this->escapeText($lines[0]).') Tj', '/F1 10 Tf'];
        foreach (array_slice($lines, 1) as $line) {
            $commands[] = '0 -18 Td';
            $commands[] = '('.$this->escapeText($line).') Tj';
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
            $objectNumber = $index + 1;
            $offsets[$objectNumber] = strlen($pdf);
            $pdf .= $objectNumber." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        for ($index = 1; $index <= count($objects); $index++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$index]);
        }
        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    private function escapeText(string $text): string
    {
        $text = preg_replace('/[^\\x20-\\x7E]/', '?', $text) ?? '';

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }
}
