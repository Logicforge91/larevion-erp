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
    // Remove PHP comments
    $line = preg_replace('/\/\/.*$/', '', $line);
    $line = preg_replace('/\/\*.*?\*\//s', '', $line);
    // Remove leading/trailing whitespace
    $line = trim($line);
    if ($line === '') {
        return '';
    }
    // Normalize quoted strings and numbers
    $line = preg_replace('/\'(?:[^\'\\\\]|\\\\.)*\'/', "'str'", $line);
    $line = preg_replace('/"(?:[^"\\\\]|\\\\.)*"/', '"str"', $line);
    $line = preg_replace('/\b\d+(?:\.\d+)?\b/', '0', $line);
    // Collapse multiple spaces
    $line = preg_replace('/\s+/', ' ', $line);

    return trim($line);
}

/**
 * Tokenize + normalize a file into an array of [line_number => normalized_line].
 * Skips blank lines and comments-only lines.
 */
function normalizeFile(string $file): ?array
{
    $code = file_get_contents($file);
    if ($code === false) {
        return null;
    }

    $lines = explode("\n", $code);
    $result = [];

    foreach ($lines as $i => $raw) {
        $norm = normalizeLine($raw);
        if ($norm !== '') {
            $result[$i + 1] = $norm;
        }
    }

    return $result;
}

/**
 * Collect all PHP files under the given paths.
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
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $path = $file->getPathname();
            if (str_contains($path, '/vendor/')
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
 * For each normalized line shared by 2+ files, group consecutive matching lines
 * into blocks. Returns blocks with their locations.
 */
function findDuplicateBlocks(array $normalizedFiles, int $minLines): array
{
    // Map: normalized_line -> [(file, line_no)]
    $lineOccurrences = [];

    foreach ($normalizedFiles as $file => $lines) {
        foreach ($lines as $lineNo => $norm) {
            $lineOccurrences[$norm][] = ['file' => $file, 'line' => (int) $lineNo];
        }
    }

    // Keep only lines appearing in 2+ distinct files
    $sharedLines = [];
    foreach ($lineOccurrences as $norm => $occs) {
        $files = array_unique(array_column($occs, 'file'));
        if (count($files) > 1) {
            $sharedLines[$norm] = $occs;
        }
    }

    if ($sharedLines === []) {
        return [];
    }

    // For each file, mark which line numbers are shared
    $sharedByFile = [];
    foreach ($sharedLines as $norm => $occs) {
        foreach ($occs as $occ) {
            $sharedByFile[$occ['file']][$occ['line']] = $norm;
        }
    }

    // Find consecutive runs of shared lines within each file
    $blocks = [];
    foreach ($sharedByFile as $file => $lineMap) {
        ksort($lineMap);
        $lineNos = array_keys($lineMap);
        $norms = array_values($lineMap);

        $runStart = 0;
        $runCount = 1;
        $total = count($lineNos);

        for ($i = 1; $i < $total; $i++) {
            // A run continues when line numbers are consecutive and each line is shared.
            // The normalized content may differ between consecutive lines; what matters
            // is that the same sequence exists in another file.
            if ($lineNos[$i] === $lineNos[$i - 1] + 1) {
                $runCount++;
            } else {
                if ($runCount >= $minLines) {
                    $blocks[] = [
                        'file' => $file,
                        'start' => $lineNos[$runStart],
                        'end' => $lineNos[$i - 1],
                        'length' => $runCount,
                        'norms' => array_slice($norms, $runStart, $runCount),
                    ];
                }
                $runStart = $i;
                $runCount = 1;
            }
        }
        if ($runCount >= $minLines) {
            $blocks[] = [
                'file' => $file,
                'start' => $lineNos[$runStart],
                'end' => $lineNos[$total - 1],
                'length' => $runCount,
                'norms' => array_slice($norms, $runStart, $runCount),
            ];
        }
    }

    // Group blocks that have identical normalized content across files
    $groups = [];
    foreach ($blocks as $block) {
        $normKey = implode("\n", $block['norms']);
        if (! isset($groups[$normKey])) {
            $groups[$normKey] = [
                'length' => $block['length'],
                'norms' => $block['norms'],
                'locations' => [],
            ];
        }
        $groups[$normKey]['locations'][] = [
            'file' => $block['file'],
            'start_line' => $block['start'],
            'end_line' => $block['end'],
        ];
    }

    // Keep only groups appearing in 2+ files
    $duplicates = [];
    foreach ($groups as $group) {
        $files = array_unique(array_column($group['locations'], 'file'));
        if (count($files) > 1) {
            $duplicates[] = $group;
        }
    }

    return $duplicates;
}

// --- Main ---

$paths = ['app'];
$files = collectPhpFiles($paths);

if ($files === []) {
    fwrite(STDERR, "No PHP files found to scan.\n");
    exit(1);
}

$normalizedFiles = [];
$totalLines = 0;
foreach ($files as $file) {
    $norm = normalizeFile($file);
    if ($norm !== null) {
        $normalizedFiles[$file] = $norm;
        $totalLines += count($norm);
    }
}

$duplicates = findDuplicateBlocks($normalizedFiles, $minLines);

$duplicateLines = 0;
foreach ($duplicates as $block) {
    // Count only excess occurrences beyond the first
    $duplicateLines += $block['length'] * (count($block['locations']) - 1);
}

$duplicatePercent = $totalLines > 0 ? ($duplicateLines / max($totalLines, 1)) * 100 : 0;

if ($format === 'pmd') {
    echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    echo '<pmd version="duplicate-code">'."\n";
    foreach ($duplicates as $block) {
        foreach ($block['locations'] as $loc) {
            printf(
                '  <duplicate expression="%s" foundat="%s:%d">%d</duplicate>'."\n",
                htmlspecialchars(implode(' ', array_slice($block['norms'], 0, 3)), ENT_XML1 | ENT_SUBSTITUTE),
                htmlspecialchars($loc['file'], ENT_XML1 | ENT_SUBSTITUTE),
                $loc['start_line'],
                (int) $block['length']
            );
        }
    }
    echo '</pmd>'."\n";
} else {
    echo "Duplicate Code Detection Results\n";
    echo "==============================\n";
    echo 'Files scanned: '.count($normalizedFiles)."\n";
    echo "Total lines:   $totalLines\n";
    echo "Min block:     $minLines lines\n";
    echo 'Duplicate groups: '.count($duplicates)."\n";
    echo 'Duplicate %:   '.number_format($duplicatePercent, 2)."%\n";
    echo "\n";

    if ($duplicates !== []) {
        usort($duplicates, fn (array $a, array $b) => $b['length'] <=> $a['length']);
        foreach ($duplicates as $block) {
            echo 'Duplicate block ('.$block['length'].' lines, '.count($block['locations'])." occurrences):\n";
            echo '  '.implode(' | ', array_slice($block['norms'], 0, 8))."\n";
            foreach ($block['locations'] as $loc) {
                printf("    %s:%d-%d\n", $loc['file'], $loc['start_line'], $loc['end_line']);
            }
            echo "\n";
        }
    }

    echo "Threshold: $thresholdPercent%\n";
    if ($duplicatePercent > $thresholdPercent) {
        echo "\nRESULT: FAIL - duplication ({$duplicatePercent}%) exceeds threshold ({$thresholdPercent}%)\n";
        exit(1);
    } else {
        echo "\nRESULT: PASS - duplication ({$duplicatePercent}%) within threshold ({$thresholdPercent}%)\n";
        exit(0);
    }
}
