<?php

namespace App\Services;

use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class StudentImportService
{
    /**
     * @return array{headers: list<string>, rows: list<array<string, string|null>>}
     */
    public function read(UploadedFile $file, int $maxRows = 1000): array
    {
        $extension = Str::lower((string) $file->getClientOriginalExtension());

        return match ($extension) {
            'xlsx' => $this->readXlsx($file, $maxRows),
            'csv', 'txt' => $this->readCsv($file, $maxRows),
            default => throw new RuntimeException('Only CSV and XLSX files are supported.'),
        };
    }

    /**
     * @return array{headers: list<string>, rows: list<array<string, string|null>>}
     */
    private function readCsv(UploadedFile $file, int $maxRows): array
    {
        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            throw new RuntimeException('The import file could not be read.');
        }

        try {
            $headerRow = fgetcsv($stream);
            if (! is_array($headerRow)) {
                throw new RuntimeException('The import file does not contain a header row.');
            }

            $headers = $this->normaliseHeaders($headerRow);
            $rows = [];
            while (($row = fgetcsv($stream)) !== false) {
                if ($this->isBlankRow($row)) {
                    continue;
                }
                if (count($rows) >= $maxRows) {
                    throw new RuntimeException("The import cannot contain more than {$maxRows} data rows.");
                }

                $rows[] = $this->mapRow($headers, $row);
            }

            return ['headers' => $headers, 'rows' => $rows];
        } finally {
            fclose($stream);
        }
    }

    /**
     * @return array{headers: list<string>, rows: list<array<string, string|null>>}
     */
    private function readXlsx(UploadedFile $file, int $maxRows): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('XLSX imports are not available on this server.');
        }

        $archive = new ZipArchive;
        if ($archive->open($file->getRealPath()) !== true) {
            throw new RuntimeException('The XLSX file could not be opened.');
        }

        try {
            $sharedStrings = $this->sharedStrings($archive);
            $sheetXml = $archive->getFromName('xl/worksheets/sheet1.xml');
            if (! is_string($sheetXml)) {
                throw new RuntimeException('The XLSX file does not contain a readable first worksheet.');
            }

            $sheet = simplexml_load_string($sheetXml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if (! $sheet instanceof SimpleXMLElement) {
                throw new RuntimeException('The XLSX worksheet is invalid.');
            }

            $rawRows = [];
            foreach ($sheet->sheetData->row as $row) {
                $values = [];
                foreach ($row->c as $cell) {
                    $reference = (string) ($cell['r'] ?? '');
                    preg_match('/^([A-Z]+)/', $reference, $matches);
                    $column = $this->columnNumber($matches[1] ?? '');
                    if ($column < 1) {
                        continue;
                    }
                    $values[$column - 1] = $this->cellValue($cell, $sharedStrings);
                }
                $rawRows[] = $values;
            }

            $headerRow = array_shift($rawRows);
            if (! is_array($headerRow) || $this->isBlankRow($headerRow)) {
                throw new RuntimeException('The import file does not contain a header row.');
            }

            $headers = $this->normaliseHeaders($headerRow);
            $rows = [];
            foreach ($rawRows as $row) {
                if ($this->isBlankRow($row)) {
                    continue;
                }
                if (count($rows) >= $maxRows) {
                    throw new RuntimeException("The import cannot contain more than {$maxRows} data rows.");
                }

                $mapped = $this->mapRow($headers, $row);
                foreach (['date_of_birth', 'admission_date'] as $dateColumn) {
                    if (isset($mapped[$dateColumn]) && is_numeric($mapped[$dateColumn])) {
                        $mapped[$dateColumn] = $this->excelDate((float) $mapped[$dateColumn]);
                    }
                }
                $rows[] = $mapped;
            }

            return ['headers' => $headers, 'rows' => $rows];
        } finally {
            $archive->close();
        }
    }

    /**
     * @return list<string>
     */
    private function sharedStrings(ZipArchive $archive): array
    {
        $xml = $archive->getFromName('xl/sharedStrings.xml');
        if (! is_string($xml)) {
            return [];
        }

        $document = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if (! $document instanceof SimpleXMLElement) {
            throw new RuntimeException('The XLSX shared strings are invalid.');
        }

        $strings = [];
        foreach ($document->si as $item) {
            $texts = $item->xpath('.//*[local-name()="t"]') ?: [];
            $strings[] = implode('', array_map(static fn (SimpleXMLElement $text): string => (string) $text, $texts));
        }

        return $strings;
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    private function cellValue(SimpleXMLElement $cell, array $sharedStrings): ?string
    {
        $type = (string) ($cell['t'] ?? '');
        if ($type === 'inlineStr') {
            $texts = $cell->is->xpath('.//*[local-name()="t"]') ?: [];

            return implode('', array_map(static fn (SimpleXMLElement $text): string => (string) $text, $texts));
        }

        $value = (string) ($cell->v ?? '');
        if ($type === 's' && isset($sharedStrings[(int) $value])) {
            return $sharedStrings[(int) $value];
        }

        return $value === '' ? null : $value;
    }

    /**
     * @param  array<int, mixed>  $headerRow
     * @return list<string>
     */
    private function normaliseHeaders(array $headerRow): array
    {
        $headers = array_map(static function (mixed $header): string {
            return Str::of((string) $header)
                ->trim()
                ->lower()
                ->replaceMatches('/[^a-z0-9]+/', '_')
                ->trim('_')
                ->toString();
        }, $headerRow);

        if (isset($headers[0])) {
            $headers[0] = ltrim($headers[0], "\xEF\xBB\xBF");
        }

        if (count($headers) !== count(array_unique($headers)) || in_array('', $headers, true)) {
            throw new RuntimeException('The import header row contains duplicate or empty columns.');
        }

        return array_values($headers);
    }

    /**
     * @param  list<string>  $headers
     * @param  array<int, mixed>  $row
     * @return array<string, string|null>
     */
    private function mapRow(array $headers, array $row): array
    {
        if ($row !== [] && (int) array_key_last($row) >= count($headers)) {
            throw new RuntimeException('A row contains more values than the header.');
        }

        $values = [];
        foreach (range(0, count($headers) - 1) as $index) {
            $values[] = $row[$index] ?? null;
        }

        return array_combine($headers, array_map(static fn (mixed $value): ?string => $value === null ? null : trim((string) $value), $values)) ?: [];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function isBlankRow(array $row): bool
    {
        return collect($row)->every(static fn (mixed $value): bool => $value === null || trim((string) $value) === '');
    }

    private function columnNumber(string $letters): int
    {
        $number = 0;
        foreach (str_split($letters) as $letter) {
            $number = ($number * 26) + (ord($letter) - 64);
        }

        return $number;
    }

    private function excelDate(float $serial): string
    {
        return (new DateTimeImmutable('1899-12-30'))->modify('+'.(int) floor($serial).' days')->format('Y-m-d');
    }
}
