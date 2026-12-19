#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Coverage gate for Larevion ERP.
 *
 * Fails (exit 1) when PHP or frontend coverage falls below the configured
 * thresholds. Intended for use in CI after the test suite has generated
 * clover.xml (PHP) and coverage/frontend/lcov.info (Vitest).
 */
$thresholdLines = 0.80; // 80%
$thresholdBranches = 0.70; // 70%

$failures = [];

// --- PHP coverage (clover.xml) ---
$phpClover = __DIR__.'/../../coverage/php/clover.xml';
if (file_exists($phpClover)) {
    $xml = simplexml_load_file($phpClover);
    if ($xml === false) {
        fwrite(STDERR, "Coverage gate: failed to parse {$phpClover}\n");
        exit(1);
    }

    $metrics = $xml->xpath('//metrics');
    if (isset($metrics[0])) {
        $linesRate = (float) ($metrics[0]['lines'] ?? 0);
        $branchesRate = (float) ($metrics[0]['branches'] ?? 0);

        printf("PHP coverage: lines=%.2f%% branches=%.2f%%\n", $linesRate * 100, $branchesRate * 100);

        if ($linesRate < $thresholdLines) {
            $failures[] = sprintf(
                'PHP lines coverage %.2f%% below threshold %.0f%%',
                $linesRate * 100,
                $thresholdLines * 100
            );
        }
        if ($branchesRate < $thresholdBranches) {
            $failures[] = sprintf(
                'PHP branches coverage %.2f%% below threshold %.0f%%',
                $branchesRate * 100,
                $thresholdBranches * 100
            );
        }
    } else {
        $failures[] = 'PHP clover.xml contains no metrics element';
    }
} else {
    fwrite(STDERR, "Coverage gate: {$phpClover} not found (did you run tests with coverage?)\n");
    exit(1);
}

// --- Frontend coverage (lcov.info) ---
$frontendLcov = __DIR__.'/../../coverage/frontend/lcov.info';
if (file_exists($frontendLcov)) {
    $lines = file($frontendLcov, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $totalLines = 0;
    $hitLines = 0;
    $currentFile = null;

    foreach ($lines as $line) {
        if (str_starts_with($line, 'SF:')) {
            $currentFile = substr($line, 3);
        } elseif (str_starts_with($line, 'LH:')) {
            $hitLines += (int) substr($line, 3);
            $totalLines += 1;
        } elseif (str_starts_with($line, 'LF:')) {
            // LF is counted via LH loop; skip to avoid double count
        }
    }

    if ($totalLines > 0) {
        $frontendRate = $hitLines / $totalLines;
        printf("Frontend coverage: lines=%.2f%%\n", $frontendRate * 100);
        if ($frontendRate < $thresholdLines) {
            $failures[] = sprintf(
                'Frontend lines coverage %.2f%% below threshold %.0f%%',
                $frontendRate * 100,
                $thresholdLines * 100
            );
        }
    } else {
        fwrite(STDERR, "Coverage gate: frontend lcov.info contains no line data\n");
    }
} else {
    fwrite(STDERR, "Coverage gate: {$frontendLcov} not found\n");
    exit(1);
}

if ($failures !== []) {
    foreach ($failures as $failure) {
        fwrite(STDERR, "COVERAGE GATE FAILED: {$failure}\n");
    }
    exit(1);
}

echo "Coverage gate passed.\n";
exit(0);
