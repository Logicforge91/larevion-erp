<?php

namespace App\Services;

use App\Models\PaymentReceipt;
use App\Models\School;

class PaymentReceiptPdfService
{
    public function render(PaymentReceipt $receipt, School $school): string
    {
        $receipt->loadMissing(['payment.student', 'invoice']);
        $lines = [
            $school->name,
            'PAYMENT RECEIPT',
            'Receipt number: '.$receipt->receipt_number,
            'Issued on: '.($receipt->issued_at?->format('d M Y H:i') ?? '-'),
            'Student: '.($receipt->payment?->student?->full_name ?? 'School account'),
            'Invoice: '.($receipt->invoice?->invoice_number ?? '-'),
            'Payment: '.($receipt->payment?->payment_number ?? '-'),
            'Amount: '.$receipt->currency.' '.$receipt->amount(),
            '----------------------------------------',
            'This receipt confirms a recorded payment.',
        ];

        return $this->buildPdf($lines);
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function buildPdf(array $lines): string
    {
        $commands = ['BT', '/F1 16 Tf', '50 750 Td', '('.$this->escapeText($lines[0]).') Tj', '/F1 10 Tf'];
        foreach (array_slice($lines, 1) as $line) {
            $commands[] = '0 -20 Td';
            $commands[] = '('.$this->escapeText($line).') Tj';
        }
        $commands[] = 'ET';
        $stream = implode("\n", $commands);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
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
