<?php

namespace App\Services;

use App\Models\School;
use App\Models\Student;

class IdCardPdfService
{
    /**
     * @param  iterable<Student>  $students
     */
    public function render(School $school, iterable $students): string
    {
        $cards = [];
        foreach ($students as $student) {
            $cards[] = [
                'name' => $student->full_name,
                'admission_number' => $student->admission_number,
                'class_name' => trim(($student->class_name ?? '').' '.($student->section ?? '')) ?: 'Student',
            ];
        }
        abort_if($cards === [], 422, 'Select at least one student.');

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '',
        ];
        $pageReferences = [];
        foreach ($cards as $card) {
            $pageId = count($objects) + 1;
            $objects[] = '';
            $contentId = count($objects) + 1;
            $objects[] = $this->content($school->name, $card);
            $pageReferences[] = ['page' => $pageId, 'content' => $contentId];
        }

        $fontId = count($objects) + 1;
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $kids = [];
        foreach ($pageReferences as $reference) {
            $objects[$reference['page'] - 1] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 '.$fontId.' 0 R >> >> /Contents '.$reference['content'].' 0 R >>';
            $kids[] = $reference['page'].' 0 R';
        }
        $objects[1] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';

        return $this->document($objects);
    }

    /**
     * @param  array{name: string, admission_number: string, class_name: string}  $card
     */
    private function content(string $schoolName, array $card): string
    {
        $lines = [
            $schoolName,
            'STUDENT IDENTIFICATION CARD',
            'Name: '.$card['name'],
            'Admission number: '.$card['admission_number'],
            'Class: '.$card['class_name'],
        ];
        $commands = "q\n0.08 0.17 0.30 rg\n50 590 512 140 re f\nQ\nBT\n1 1 1 rg\n/F1 20 Tf\n72 690 Td\n";
        foreach ($lines as $index => $line) {
            if ($index === 1) {
                $commands .= "/F1 14 Tf\n0 -34 Td\n";
            } elseif ($index > 1) {
                $commands .= "0.08 0.17 0.30 rg\n/F1 13 Tf\n0 -40 Td\n";
            }
            $commands .= '('.$this->escape($line).") Tj\n";
        }
        $commands .= "ET\nBT\n/F1 11 Tf\n72 520 Td\n(".$this->escape('This PDF contains protected student information.').") Tj\nET";

        return '<< /Length '.strlen($commands).">>\nstream\n{$commands}\nendstream";
    }

    private function document(array $objects): string
    {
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

    private function escape(string $value): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) ?: $value;

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $ascii);
    }
}
