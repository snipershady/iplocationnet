<?php

declare(strict_types=1);

/*
 * Fails (exit 1) unless the clover report shows 100% method, statement and element coverage.
 *
 * Usage: php tools/check-coverage.php build/clover.xml
 */

$file = $argv[1] ?? '';
if ('' === $file) {
    $file = 'build/clover.xml';
}

$document = new DOMDocument();
if (!is_file($file) || !$document->load($file)) {
    fwrite(\STDERR, "Coverage report not found or unreadable: {$file}\n");
    exit(1);
}

$xpath = new DOMXPath($document);
$nodes = $xpath->query('/coverage/project/metrics');
$metrics = false === $nodes ? null : $nodes->item(0);
if (!$metrics instanceof DOMElement) {
    fwrite(\STDERR, "No project metrics in: {$file}\n");
    exit(1);
}

$failed = false;
foreach (['methods', 'statements', 'conditionals', 'elements'] as $total) {
    $all = (int) $metrics->getAttribute($total);
    $hit = (int) $metrics->getAttribute('covered' . $total);
    printf("%-13s %d/%d\n", $total, $hit, $all);
    $failed = $failed || $hit !== $all;
}

if (!$failed) {
    echo "Coverage: 100%\n";
    exit(0);
}

$uncovered = $xpath->query('//file/line[@count="0"]');
foreach (false === $uncovered ? [] : $uncovered as $line) {
    if ($line instanceof DOMElement && $line->parentNode instanceof DOMElement) {
        printf("  not covered: %s:%s %s\n", $line->parentNode->getAttribute('name'), $line->getAttribute('num'), $line->getAttribute('name'));
    }
}

fwrite(\STDERR, "Coverage below 100%.\n");
exit(1);
