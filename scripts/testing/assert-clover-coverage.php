<?php

declare(strict_types=1);

$coverageFile = $argv[1] ?? 'artifacts/coverage.xml';
$minimumPercent = (float) ($argv[2] ?? getenv('MIN_LINE_COVERAGE') ?: 10);

if (! is_file($coverageFile)) {
    fwrite(STDERR, "Coverage file not found: {$coverageFile}".PHP_EOL);
    exit(2);
}

$document = new DOMDocument;
$document->load($coverageFile);
$metrics = (new DOMXPath($document))->query('/coverage/project/metrics')->item(0);

if (! $metrics instanceof DOMElement) {
    fwrite(STDERR, "Coverage metrics were not found in {$coverageFile}".PHP_EOL);
    exit(2);
}

$totalStatements = (int) $metrics->getAttribute('statements');
$coveredStatements = (int) $metrics->getAttribute('coveredstatements');
$percent = $totalStatements === 0 ? 0 : ($coveredStatements / $totalStatements) * 100;

printf("Line coverage: %.2f%% (minimum %.2f%%)\n", $percent, $minimumPercent);

exit($percent >= $minimumPercent ? 0 : 1);
