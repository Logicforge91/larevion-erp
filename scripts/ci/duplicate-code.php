#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Duplicate Code Detection for Larevion ERP.
 *
 * Line-based copy/paste detector using PHP's built-in tokenizer.
 * Normalizes each code line (strips comments/whitespace, normalizes literals),
 * then finds normalized lines shared across 2+ files. Consecutive shared lines
 * form a duplicate block. Exits non-zero when duplication exceeds threshold.
 *
 * Usage:
 *   php scripts/ci/duplicate-code.php [--min-lines=5] [--threshold=5.0] [--format=text|pmd]
 */
$minLines = 5;
$thresholdPercent = 5.0;
$format = 'text';

$args = array_slice($argv, 1);
foreach ($args as $arg) {
    if (preg_match('/^--min-lines=(\d+)$/', $arg, $m)) {
        $minLines = (int) $m[1];
    } elseif (preg_match('/^--threshold=([\d.]+)$/', $arg, $m)) {
        $thresholdPercent = (float) $m[1];
    } elseif (preg_match('/^--format=(text|pmd)$/', $arg, $m)) {
        $format = $m[1];
    } elseif ($arg === '--help' || $arg === '-h') {
        echo <<<'EOF'
Usage: php scripts/ci/duplicate-code.php [options]

Options:
  --min-lines=N    Minimum number of lines for a duplicate block (default: 5)
  --threshold=P    Max allowed duplication percentage (default: 5.0)
  --format=F       Output format: text or pmd (default: text)

EOF;
        exit(0);
    }
}

/**
 * Normalize a single source line: strip comments, collapse literals/whitespace.
 */
function normalizeLine(string $line): string
{
    $line = preg_replace('/\/\/.*$/', '', $line);
    $line = preg_replace('/\/\*.*?\*\//s', '', $line);
    $line = trim($line);

    if ($line === '' || str_starts_with($line, '*') || str_starts_with($line, '/*')) {
        return '';
    }

    $line = preg_replace('/\'(?:[^\'\\\\]|\\\\.)*\'/', "'str'", $line);
    $line = preg_replace('/"(?:[^"\\\\]|\\\\.)*"/', '"str"', $line);
    $line = preg_replace('/\b\d+(?:\.\d+)?\b/', '0', $line);
    $line = preg_replace('/\s+/', ' ', $line);

    return trim($line);
}

/**
 * Tokenize and normalize a file into an array of [line_number => normalized_line].
 * Skips blank lines and comments-only lines.
 *
 * @return array<int, string>|null
 */
function normalizeFile(string $file): ?array
{
    $code = file_get_contents($file);

    if ($code === false) {
        return null;
    }

    $result = [];

    foreach (explode("\n", $code) as $i => $raw) {
        $normalized = normalizeLine($raw);

        if ($normalized !== '') {
            $result[$i + 1] = $normalized;
        }
    }

    return $result;
}

/**
 * Collect all PHP files under the given paths.
 *
 * @param  array<int, string>  $paths
 * @return array<int, string>
 */
function collectPhpFiles(array $paths): array
{
    $files = [];

    foreach ($paths as $base) {
        if (! is_dir($base)) {
            continue;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($base, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY,
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $path = $file->getPathname();

            if (
                str_contains($path, '/vendor/')
                || str_contains($path, '/storage/')
                || str_contains($path, '/bootstrap/cache/')
                || str_contains($path, '/node_modules/')
                || str_contains($path, '/tests/')
            ) {
                continue;
            }

            $files[] = $path;
        }
    }

    sort($files);

    return $files;
}

/**
 * Find duplicate line blocks across files.
 *
 * @param  array<string, array<int, string>>  $normalizedFiles
 * @return array<int, array{length: int, norms: array<int, string>, locations: array<int, array{file: string, start_line: int, end_line: int}>}>
 */
function findDuplicateBlocks(array $normalizedFiles, int $minLines): array
{
    $lineOccurrences = [];

    foreach ($normalizedFiles as $file => $lines) {
        foreach ($lines as $lineNo => $normalized) {
            $lineOccurrences[$normalized][] = ['file' => $file, 'line' => (int) $lineNo];
        }
    }

    $sharedLines = [];
    foreach ($lineOccurrences as $normalized => $occurrences) {
        $files = array_unique(array_column($occurrences, 'file'));

        if (count($files) > 1) {
            $sharedLines[$normalized] = $occurrences;
        }
    }

    if ($sharedLines === []) {
        return [];
    }

    $sharedByFile = [];
    foreach ($sharedLines as $normalized => $occurrences) {
        foreach ($occurrences as $occurrence) {
            $sharedByFile[$occurrence['file']][$occurrence['line']] = $normalized;
        }
    }

    $blocks = [];
    foreach ($sharedByFile as $file => $lineMap) {
        ksort($lineMap);
        $lineNumbers = array_keys($lineMap);
        $normalizedLines = array_values($lineMap);
        $runStart = 0;
        $runCount = 1;
        $total = count($lineNumbers);

        for ($i = 1; $i < $total; $i++) {
            if ($lineNumbers[$i] === $lineNumbers[$i - 1] + 1) {
                $runCount++;
            } else {
                if ($runCount >= $minLines) {
                    $blocks[] = [
                        'file' => $file,
                        'start' => $lineNumbers[$runStart],
                        'end' => $lineNumbers[$i - 1],
                        'length' => $runCount,
                        'norms' => array_slice($normalizedLines, $runStart, $runCount),
                    ];
                }

                $runStart = $i;
                $runCount = 1;
            }
        }

        if ($runCount >= $minLines) {
            $blocks[] = [
                'file' => $file,
                'start' => $lineNumbers[$runStart],
                'end' => $lineNumbers[$total - 1],
                'length' => $runCount,
                'norms' => array_slice($normalizedLines, $runStart, $runCount),
            ];
        }
    }

    $groups = [];
    foreach ($blocks as $block) {
        $normalizedKey = implode("\n", $block['norms']);

        $groups[$normalizedKey] ??= [
            'length' => $block['length'],
            'norms' => $block['norms'],
            'locations' => [],
        ];

        $groups[$normalizedKey]['locations'][] = [
            'file' => $block['file'],
            'start_line' => $block['start'],
            'end_line' => $block['end'],
        ];
    }

    $duplicates = [];
    foreach ($groups as $group) {
        $files = array_unique(array_column($group['locations'], 'file'));

        if (count($files) > 1) {
            $duplicates[] = $group;
        }
    }

    return $duplicates;
}

$files = collectPhpFiles(['app']);

if ($files === []) {
    fwrite(STDERR, "No PHP files found to scan.\n");

    exit(1);
}

$normalizedFiles = [];
$totalLines = 0;

foreach ($files as $file) {
    $normalized = normalizeFile($file);

    if ($normalized !== null) {
        $normalizedFiles[$file] = $normalized;
        $totalLines += count($normalized);
    }
}

$duplicates = findDuplicateBlocks($normalizedFiles, $minLines);
$duplicateLines = 0;

foreach ($duplicates as $block) {
    $duplicateLines += $block['length'] * (count($block['locations']) - 1);
}

$duplicatePercent = $totalLines > 0 ? ($duplicateLines / max($totalLines, 1)) * 100 : 0;

if ($format === 'pmd') {
    echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    echo '<pmd version="duplicate-code">'."\n";

    foreach ($duplicates as $block) {
        foreach ($block['locations'] as $location) {
            printf(
                '  <duplicate expression="%s" foundat="%s:%d">%d</duplicate>'."\n",
                htmlspecialchars(implode(' ', array_slice($block['norms'], 0, 3)), ENT_XML1 | ENT_SUBSTITUTE),
                htmlspecialchars($location['file'], ENT_XML1 | ENT_SUBSTITUTE),
                $location['start_line'],
                (int) $block['length'],
            );
        }
    }

    echo '</pmd>'."\n";
} else {
    echo "Duplicate Code Detection Results\n";
    echo "==============================\n";
    echo 'Files scanned: '.count($normalizedFiles)."\n";
    echo "Total lines:   {$totalLines}\n";
    echo "Min block:     {$minLines} lines\n";
    echo 'Duplicate groups: '.count($duplicates)."\n";
    echo 'Duplicate %:   '.number_format($duplicatePercent, 2)."%\n\n";

    if ($duplicates !== []) {
        usort($duplicates, static fn (array $a, array $b): int => $b['length'] <=> $a['length']);

        foreach ($duplicates as $block) {
            echo 'Duplicate block ('.$block['length'].' lines, '.count($block['locations'])." occurrences):\n";
            echo '  '.implode(' | ', array_slice($block['norms'], 0, 8))."\n";

            foreach ($block['locations'] as $location) {
                printf("    %s:%d-%d\n", $location['file'], $location['start_line'], $location['end_line']);
            }

            echo "\n";
        }
    }

    echo "Threshold: {$thresholdPercent}%\n";

    if ($duplicatePercent > $thresholdPercent) {
        echo "\nRESULT: FAIL - duplication ({$duplicatePercent}%) exceeds threshold ({$thresholdPercent}%)\n";

        exit(1);
    }

    echo "\nRESULT: PASS - duplication ({$duplicatePercent}%) within threshold ({$thresholdPercent}%)\n";
}

exit(0);
