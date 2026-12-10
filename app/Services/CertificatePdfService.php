<?php

namespace App\Services;

use App\Models\Certificate;

class CertificatePdfService
{
    public function render(Certificate $certificate): string
    {
        $payload = $certificate->payload;
        $lines = [
            $payload['school_name'] ?? 'School',
            $payload['template']['title'] ?? 'Certificate',
            'Certificate number: '.$certificate->certificate_number,
            'This is to certify that',
            $payload['student_name'] ?? 'Student',
            'Admission number: '.($payload['admission_number'] ?? ''),
            'Class: '.($payload['class_name'] ?? ''),
            'Issued on: '.$certificate->issued_on->format('d M Y'),
            $payload['template']['body'] ?? '',
            $payload['template']['footer'] ?? '',
        ];

        return $this->textPdf($lines);
    }

    /** @param array<int, string> $lines */
    private function textPdf(array $lines): string
    {
        $escaped = array_map(static fn (string $line): string => str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $line), $lines);
        $commands = "BT\n/F1 18 Tf\n72 740 Td\n";
        foreach ($escaped as $index => $line) {
            if ($index === 1) {
                $commands .= "/F1 24 Tf\n";
            }
            if ($index > 1) {
                $commands .= "0 -42 Td\n/F1 12 Tf\n";
            }
            $commands .= '('.$line.") Tj\n";
        }
        $commands .= 'ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($commands).">>\nstream\n{$commands}\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n{$object}\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
    }
}
