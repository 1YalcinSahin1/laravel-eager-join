<?php

/*
 * Compares two benchmark result files of the same database as a Markdown table (for a CI job summary).
 *
 *   php bin/compare-benchmarks.php build/base/sqlite.json build/head/sqlite.json
 */

[, $basePath, $headPath] = $argv + [null, null, null];

if (! is_file((string) $headPath)) {
    fwrite(STDERR, "Usage: php bin/compare-benchmarks.php <base.json> <head.json>\n");
    exit(1);
}

$head = json_decode(file_get_contents($headPath), true)['scenarios'];
$base = is_file((string) $basePath) ? json_decode(file_get_contents($basePath), true)['scenarios'] : [];

$change = fn (?float $before, float $after) => $before ? sprintf('%+.1f%%', ($after - $before) / $before * 100) : '—';

echo "| Scenario | Parents | Stock wall (ms) | Package wall (ms) | vs stock | vs base | Package PHP CPU vs base | Package peak memory vs base |\n";
echo "|---|---:|---:|---:|---:|---:|---:|---:|\n";

foreach ($head as $id => $sizes) {
    foreach ($sizes as $size => $modes) {
        [$stock, $join] = [$modes['stock'], $modes['join']];
        $before = $base[$id][$size]['join'] ?? null;

        printf("| %s | %d | %.2f | %.2f | %s | %s | %s | %s |\n",
            $id, $size, $stock['wall_ms']['p50'], $join['wall_ms']['p50'],
            $change($stock['wall_ms']['p50'], $join['wall_ms']['p50']),
            $change($before['wall_ms']['p50'] ?? null, $join['wall_ms']['p50']),
            $change($before['php_cpu_ms']['mean'] ?? null, $join['php_cpu_ms']['mean']),
            $change($before['peak_kb']['p50'] ?? null, $join['peak_kb']['p50']));
    }
}

echo $base === []
    ? "\nNo base results: only the head commit was measured.\n"
    : "\nMedians of the runs; \"vs base\" compares the package of this commit with the package of the base commit (same harness). Shared CI runners vary by several percent between runs: this is a report, not a gate.\n";
