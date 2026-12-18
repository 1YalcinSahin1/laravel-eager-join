<?php

/*
 * Generates docs/README.md, docs/relations/*.md and their charts from the scenarios and benchmark results.
 *
 *   php bin/generate-docs.php           write the files
 *   php bin/generate-docs.php --check   exit 1 when a file is not up to date
 */

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Sineld\EagerJoin\Tests\Fixtures\School\SchoolSchema;
use Sineld\EagerJoin\Tests\Fixtures\School\SchoolSeeder;
use Sineld\EagerJoin\Tests\Scenarios\Scenario;
use Sineld\EagerJoin\Tests\Scenarios\Scenarios;

require __DIR__.'/bootstrap.php';

const MODELS = 'Sineld\\EagerJoin\\Tests\\Fixtures\\School\\Models\\';
const BLOG = 'https://sinaneldem.tr/blogs/laravel-eloquent-iliskileri-hizli-basvuru-kilavuzu';
const DATABASES = ['sqlite' => 'SQLite', 'mysql' => 'MySQL', 'pgsql' => 'PostgreSQL'];
const CHART_SIZE = 100;
const SIZES = [10, 100, 1000];
const METRICS = [
    ['wall_ms', 'p50', 'Wall time'],
    ['php_cpu_ms', 'mean', 'PHP CPU'],
    ['db_cpu_ms', 'mean', 'Database CPU'],
    ['peak_kb', 'p50', 'Peak memory'],
];

$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);

eagerJoinApplication('docs', 'sqlite');
SchoolSchema::create('sqlite');
SchoolSeeder::run(1, 'sqlite');

$results = [];

foreach (array_keys(DATABASES) as $db) {
    $file = "{$root}/docs/benchmarks/results/{$db}.json";
    $results[$db] = is_file($file) ? json_decode(file_get_contents($file), true) : null;
}

// Network latency results: [latency ms => [db => results]].
$latencies = [];

foreach (glob("{$root}/docs/benchmarks/results/*-latency-*.json") as $file) {
    preg_match('/(\w+)-latency-(\d+)\.json$/', $file, $match);
    $latencies[(int) $match[2]][$match[1]] = json_decode(file_get_contents($file), true);
}

ksort($latencies);

$files = [];
$scenarios = Scenarios::all();

foreach ($scenarios as $scenario) {
    $files["docs/relations/{$scenario->id}-{$scenario->slug}.md"] = scenarioPage($scenario, $results);

    if (hasResults($results, $scenario->id)) {
        $files["docs/benchmarks/charts/{$scenario->id}-{$scenario->slug}.svg"] = scenarioChart($scenario, $results);
    }
}

$files['docs/README.md'] = indexPage($scenarios, $results);

if (hasResults($results, '01')) {
    $files['docs/benchmarks/charts/overview.svg'] = overviewChart($scenarios, $results);

    foreach (array_diff(SIZES, [CHART_SIZE]) as $size) {
        $files["docs/benchmarks/charts/overview-{$size}.svg"] = overviewChart($scenarios, $results, $size);
    }

    $files['docs/benchmarks/charts/summary.svg'] = summaryChart($results);
    if ($latencies !== []) {
        $files['docs/benchmarks/charts/latency.svg'] = latencyChart($results, $latencies);
    }

    $files['docs/benchmarks/README.md'] = benchmarkPage(file_get_contents("{$root}/docs/benchmarks/README.md"), $results, $latencies);
}

$stale = [];

foreach ($files as $path => $content) {
    $target = "{$root}/{$path}";

    if ($check) {
        if (! is_file($target) || file_get_contents($target) !== $content) {
            $stale[] = $path;
        }

        continue;
    }

    @mkdir(dirname($target), 0777, true);
    file_put_contents($target, $content);
}

if ($check && $stale !== []) {
    fwrite(STDERR, "Out of date, run composer docs:\n  ".implode("\n  ", $stale)."\n");
    exit(1);
}

echo $check ? "Documentation is up to date.\n" : 'Wrote '.count($files)." files.\n";

function hasResults(array $results, string $id): bool
{
    foreach ($results as $result) {
        if (isset($result['scenarios'][$id][CHART_SIZE])) {
            return true;
        }
    }

    return false;
}

/**
 * @return array{0: array<int, string>, 1: array<int, string>} the SQL stock Eloquent and the package run
 */
function queries(Scenario $scenario): array
{
    $connection = DB::connection();
    $sql = [];

    foreach ([false, true] as $join) {
        $scenario->execute($join); // warm the schema cache
        $connection->flushQueryLog();
        $connection->enableQueryLog();
        $scenario->execute($join);
        $connection->disableQueryLog();

        $sql[] = array_map(
            fn (array $query) => formatSql($connection->getQueryGrammar()->substituteBindingsIntoRawSql(
                $query['query'], $connection->prepareBindings($query['bindings']),
            )),
            $connection->getQueryLog(),
        );
    }

    return $sql;
}

function formatSql(string $sql): string
{
    return preg_replace('/ (from|left join|inner join|where|order by|limit) /', "\n$1 ", $sql);
}

/**
 * The relation methods the scenario reads, as written in the fixture models.
 *
 * @return array<string, string> Class::method => source
 */
function relationSources(Scenario $scenario): array
{
    preg_match('/^(\w+)::/', $scenario->usage, $match);
    $root = MODELS.$match[1];
    $sources = [];

    foreach ([...array_keys($scenario->joins), ...$scenario->fallbacks] as $path) {
        $class = $root;

        foreach (explode('.', $path) as $name) {
            if ($class === null || ! method_exists($class, $name)) {
                break;
            }

            $method = new ReflectionMethod($class, $name);
            $lines = array_slice(file($method->getFileName()), $method->getStartLine() - 1, $method->getEndLine() - $method->getStartLine() + 1);
            $sources[class_basename($method->class).'::'.$name] = rtrim(Str::of(implode('', $lines))->explode("\n")->map(fn ($line) => preg_replace('/^    /', '', $line))->implode("\n"));

            $relation = (new $class)->{$name}();
            $class = $relation instanceof MorphTo ? null : $relation->getRelated()::class;
        }
    }

    if (in_array('ExamWithStudent', $scenario->models, true)) {
        $sources['ExamWithStudent::$with'] = "protected \$with = ['student'];";
    }

    return $sources;
}

function scenarioPage(Scenario $scenario, array $results): string
{
    [$stock, $package] = queries($scenario);
    $md = "# {$scenario->id}. {$scenario->title}\n\n";

    $md .= '[← All relations](../README.md)';
    $md .= $scenario->blog ? " · Reference: [{$scenario->blog}](".BLOG.')' : '';
    $md .= ' · Test: [`ScenarioTest`](../../tests/Feature/ScenarioTest.php) (scenario `'.$scenario->id."`)\n\n";

    $md .= "```php\n{$scenario->usage};\n```\n\n";

    if ($scenario->notes !== '') {
        $md .= "{$scenario->notes}\n\n";
    }

    $md .= "## Joins\n\n";

    if ($scenario->joins === [] && $scenario->fallbacks === []) {
        $md .= "Nothing is joined: this usage does not go through the eager loading of a query.\n\n";
    } else {
        $md .= "| Relation | Loaded with |\n|---|---|\n";

        foreach ($scenario->joins as $path => $type) {
            $md .= "| `{$path}` | ".strtoupper($type)." JOIN |\n";
        }

        foreach ($scenario->fallbacks as $path) {
            $md .= "| `{$path}` | a separate query (stock Eloquent) |\n";
        }

        $md .= "\n";
    }

    $md .= "## Models\n\n";

    foreach (relationSources($scenario) as $name => $source) {
        $md .= "`{$name}`\n\n```php\n{$source}\n```\n\n";
    }

    $md .= 'Tables: [`SchoolSchema`](../../tests/Fixtures/School/SchoolSchema.php) · Models: '
        .implode(', ', array_map(fn ($model) => "[`{$model}`](../../tests/Fixtures/School/Models/{$model}.php)", $scenario->models))."\n\n";

    $md .= '## SQL'."\n\n".'Stock Eloquent, '.count($stock).' '.Str::plural('query', count($stock)).":\n\n```sql\n".implode(";\n\n", $stock).";\n```\n\n";
    $md .= 'With the package, '.count($package).' '.Str::plural('query', count($package)).":\n\n```sql\n".implode(";\n\n", $package).";\n```\n\n";
    $md .= "SQL of SQLite; MySQL and PostgreSQL get the same joins in their own dialect.\n\n";

    if (hasResults($results, $scenario->id)) {
        $md .= "## Benchmark\n\n";
        $md .= '![Stock Eloquent and the package for '.CHART_SIZE." parent rows](../benchmarks/charts/{$scenario->id}-{$scenario->slug}.svg)\n\n";
        $md .= benchmarkTable($scenario, $results);
        $md .= "\nEach cell: stock → package. Median wall time, mean PHP and database CPU time, median peak memory of ".runs($results)." runs. [How it is measured](../benchmarks/README.md).\n";
    }

    return $md;
}

function runs(array $results): int
{
    foreach ($results as $result) {
        foreach ($result['scenarios'] ?? [] as $sizes) {
            foreach ($sizes as $modes) {
                return $modes['stock']['wall_ms']['n'];
            }
        }
    }

    return 0;
}

function benchmarkTable(Scenario $scenario, array $results): string
{
    $md = "| Database | Parents | Queries | Wall time (ms) | PHP CPU (ms) | DB CPU (ms) | Peak memory (KB) |\n|---|---:|---|---|---|---|---|\n";

    foreach (DATABASES as $db => $label) {
        foreach ($results[$db]['scenarios'][$scenario->id] ?? [] as $size => $modes) {
            [$stock, $join] = [$modes['stock'], $modes['join']];
            $md .= "| {$label} | {$size} | {$stock['queries']['max']} → {$join['queries']['max']} | "
                .pair($stock['wall_ms']['p50'], $join['wall_ms']['p50']).' | '
                .pair($stock['php_cpu_ms']['mean'], $join['php_cpu_ms']['mean']).' | '
                .($db === 'sqlite' ? 'in PHP CPU' : pair($stock['db_cpu_ms']['mean'], $join['db_cpu_ms']['mean'])).' | '
                .pair($stock['peak_kb']['p50'], $join['peak_kb']['p50'], 0)." |\n";
        }
    }

    return $md;
}

function pair(float $stock, float $join, int $decimals = 2): string
{
    $change = $stock > 0 ? sprintf(' (%+d%%)', round(($join - $stock) / $stock * 100)) : '';

    return number_format($stock, $decimals).' → '.number_format($join, $decimals).$change;
}

function indexPage(array $scenarios, array $results): string
{
    $md = "# Relations\n\n";
    $md .= 'Every relationship usage of the [Laravel documentation](https://laravel.com/docs/eloquent-relationships), on the school domain of the [reference guide]('.BLOG.'). ';
    $md .= 'Each page shows the models, the SQL with and without the package, why each join type was chosen, and a benchmark. ';
    $md .= "Every usage is a test that compares the package's models with stock Eloquent's, on SQLite, MySQL and PostgreSQL.\n\n";

    if (hasResults($results, '01')) {
        $md .= '![Wall time with the package as a share of stock Eloquent, '.CHART_SIZE." parent rows](benchmarks/charts/overview.svg)\n\n";
    }

    $md .= '| # | Usage | Joins | Queries | Wall time, '.CHART_SIZE." parents (SQLite / MySQL / PostgreSQL) |\n|---|---|---|---|---|\n";

    foreach ($scenarios as $scenario) {
        $joins = implode(', ', array_map(fn ($path, $type) => "`{$path}` ".strtoupper($type), array_keys($scenario->joins), $scenario->joins)) ?: '—';
        $stockQueries = $results['sqlite']['scenarios'][$scenario->id][CHART_SIZE]['stock']['queries']['max'] ?? null;
        $times = [];

        foreach (array_keys(DATABASES) as $db) {
            $modes = $results[$db]['scenarios'][$scenario->id][CHART_SIZE] ?? null;
            $times[] = $modes ? sprintf('%+d%%', round(($modes['join']['wall_ms']['p50'] - $modes['stock']['wall_ms']['p50']) / $modes['stock']['wall_ms']['p50'] * 100)) : '—';
        }

        $md .= "| {$scenario->id} | [{$scenario->title}](relations/{$scenario->id}-{$scenario->slug}.md) | {$joins} | "
            .($stockQueries === null ? '' : "{$stockQueries} → ")."{$scenario->queries} | ".implode(' / ', $times)." |\n";
    }

    if ($environment = $results['pgsql']['environment'] ?? $results['sqlite']['environment'] ?? null) {
        $md .= "\nWall time: change of the median with the package (negative is faster). Measured on {$environment['cpu']} ({$environment['cores']} cores), "
            ."PHP {$environment['php']}".($environment['opcache'] ? ' with OPcache' : '').", Laravel {$environment['laravel']}, {$environment['date']}; "
            .'databases on the same machine, so there is no network round trip to save: see [Benchmarks](benchmarks/README.md).'."\n";
    }

    return $md;
}

/**
 * Four panels (wall time, PHP CPU, database CPU, peak memory), stock and package bars per database.
 */
function scenarioChart(Scenario $scenario, array $results): string
{
    $metrics = [
        ['wall_ms', 'p50', 'Wall time', 'ms'],
        ['php_cpu_ms', 'mean', 'PHP CPU', 'ms'],
        ['db_cpu_ms', 'mean', 'Database CPU', 'ms'],
        ['peak_kb', 'p50', 'Peak memory', 'KB'],
    ];
    $panelWidth = 210;
    $width = $panelWidth * 4 + 20;
    $height = 250;
    $svg = svgOpen($width, $height, "{$scenario->title}: stock Eloquent and the package, ".CHART_SIZE.' parent rows');
    $svg .= legend([['Stock Eloquent', 's1'], ['eager-join', 's2']], 10, 18);

    foreach ($metrics as $p => [$metric, $stat, $title, $unit]) {
        $x0 = 10 + $p * $panelWidth;
        $values = [];

        foreach (DATABASES as $db => $label) {
            $modes = $results[$db]['scenarios'][$scenario->id][CHART_SIZE] ?? null;
            $values[$label] = $modes && ! ($metric === 'db_cpu_ms' && $db === 'sqlite')
                ? [$modes['stock'][$metric][$stat], $modes['join'][$metric][$stat]]
                : null;
        }

        $max = max(array_merge([0.0001], ...array_values(array_filter($values))));
        $plotTop = 70;
        $plotBottom = 205;
        $svg .= '<text x="'.($x0 + 4).'" y="52" class="title">'.e("{$title} ({$unit})").'</text>';
        $svg .= '<line x1="'.($x0 + 4).'" x2="'.($x0 + $panelWidth - 14).'" y1="'.$plotBottom.'" y2="'.$plotBottom.'" class="axis"/>';

        $g = 0;

        foreach ($values as $label => $pair) {
            $gx = $x0 + 10 + $g++ * 64;
            $svg .= '<text x="'.($gx + 26).'" y="'.($plotBottom + 18).'" class="label" text-anchor="middle">'.e($label).'</text>';

            if ($pair === null) {
                $svg .= '<text x="'.($gx + 26).'" y="'.($plotBottom - 6).'" class="note" text-anchor="middle">'.($metric === 'db_cpu_ms' ? 'in PHP' : 'n/a').'</text>';

                continue;
            }

            foreach ($pair as $i => $value) {
                $h = max(1, ($value / $max) * ($plotBottom - $plotTop));
                $bx = $gx + $i * 26;
                $svg .= bar($bx, $plotBottom - $h, 24, $h, 's'.($i + 1), e($label.', '.($i ? 'eager-join' : 'stock').': '.number($value)." {$unit}"));
                $svg .= '<text x="'.($bx + 12).'" y="'.($plotBottom - $h - 4).'" class="value" text-anchor="middle">'.number($value).'</text>';
            }
        }
    }

    return $svg."</svg>\n";
}

/**
 * Wall time of the package as a share of stock Eloquent, a dot per database for every scenario.
 */
function overviewChart(array $scenarios, array $results, int $size = CHART_SIZE): string
{
    $row = 18;
    $left = 300;
    $plotWidth = 460;
    $height = 70 + count($scenarios) * $row + 30;
    $min = 0.5;
    $max = 1.5;
    $svg = svgOpen($left + $plotWidth + 30, $height, "Wall time with the package as a share of stock Eloquent, {$size} parent rows");
    $svg .= legend([['SQLite', 's1'], ['MySQL', 's2'], ['PostgreSQL', 's3']], 10, 18);
    $x = fn (float $ratio) => $left + (min($max, max($min, $ratio)) - $min) / ($max - $min) * $plotWidth;
    $top = 60;

    foreach ([0.5, 0.75, 1.0, 1.25, 1.5] as $tick) {
        $svg .= '<line x1="'.$x($tick).'" x2="'.$x($tick).'" y1="'.($top - 6).'" y2="'.($top + count($scenarios) * $row).'" class="'.($tick === 1.0 ? 'axis' : 'grid').'"/>';
        $svg .= '<text x="'.$x($tick).'" y="'.($top + count($scenarios) * $row + 16).'" class="label" text-anchor="middle">'.($tick * 100).'%</text>';
    }

    $svg .= '<text x="'.$x(0.5).'" y="48" class="note">faster with the package</text>';
    $svg .= '<text x="'.$x(1.5).'" y="48" class="note" text-anchor="end">slower</text>';

    $i = 0;

    foreach ($scenarios as $scenario) {
        $y = $top + $i++ * $row + $row / 2;
        $svg .= '<text x="'.($left - 10).'" y="'.($y + 4).'" class="label" text-anchor="end">'.e($scenario->id.' '.Str::limit($scenario->title, 44)).'</text>';
        $d = 0;

        foreach (DATABASES as $db => $label) {
            $d++;
            $modes = $results[$db]['scenarios'][$scenario->id][$size] ?? null;

            if ($modes === null) {
                continue;
            }

            $ratio = $modes['join']['wall_ms']['p50'] / $modes['stock']['wall_ms']['p50'];
            $svg .= '<circle cx="'.round($x($ratio), 1).'" cy="'.$y.'" r="4.5" class="s'.$d.' dot"><title>'
                .e("{$scenario->id} {$label}: ".round($ratio * 100).'% of stock').'</title></circle>';
        }
    }

    return $svg."</svg>\n";
}

/**
 * Median change with the package over every scenario, per database and size.
 *
 * @return array{changes: array<string, ?float>, faster: int, count: int, stockQueries: int, joinQueries: int, stockWall: float, joinWall: float}
 */
function summary(array $results, string $db, int $size): array
{
    $changes = [];
    $faster = $count = $stockQueries = $joinQueries = 0;
    $stockWall = $joinWall = 0.0;

    foreach ($results[$db]['scenarios'] ?? [] as $sizes) {
        if (! isset($sizes[$size])) {
            continue;
        }

        [$stock, $join] = [$sizes[$size]['stock'], $sizes[$size]['join']];
        $count++;
        $faster += $join['wall_ms']['p50'] < $stock['wall_ms']['p50'] ? 1 : 0;
        $stockQueries += $stock['queries']['max'];
        $joinQueries += $join['queries']['max'];
        $stockWall += $stock['wall_ms']['p50'];
        $joinWall += $join['wall_ms']['p50'];

        foreach (METRICS as [$metric, $stat]) {
            if ($stock[$metric][$stat] > 0 && ! ($metric === 'db_cpu_ms' && $db === 'sqlite')) {
                $changes[$metric][] = ($join[$metric][$stat] - $stock[$metric][$stat]) / $stock[$metric][$stat] * 100;
            }
        }
    }

    $median = function (array $values): ?float {
        if ($values === []) {
            return null;
        }

        sort($values);
        $middle = intdiv(count($values), 2);

        return count($values) % 2 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    };

    return [
        'changes' => array_combine(array_column(METRICS, 0), array_map(fn ($m) => $median($changes[$m[0]] ?? []), METRICS)),
        'faster' => $faster,
        'count' => $count,
        'stockQueries' => $stockQueries,
        'joinQueries' => $joinQueries,
        'stockWall' => $stockWall,
        'joinWall' => $joinWall,
    ];
}

/**
 * Four panels (wall time, PHP CPU, database CPU, peak memory): median change per size, a bar per database.
 */
function summaryChart(array $results): string
{
    $panelWidth = 230;
    $svg = svgOpen($panelWidth * 4 + 20, 290, 'Median change with the package over all scenarios, by parent rows');
    $svg .= legend([['SQLite', 's1'], ['MySQL', 's2'], ['PostgreSQL', 's3']], 10, 18);
    $summaries = [];

    foreach (array_keys(DATABASES) as $db) {
        foreach (SIZES as $size) {
            $summaries[$db][$size] = summary($results, $db, $size)['changes'];
        }
    }

    $limit = 5;

    foreach ($summaries as $sizes) {
        foreach ($sizes as $changes) {
            foreach ($changes as $change) {
                $limit = max($limit, ceil(abs($change ?? 0) / 5) * 5);
            }
        }
    }

    [$plotTop, $plotBottom] = [70, 240];
    $zero = ($plotTop + $plotBottom) / 2;
    $scale = ($plotBottom - $plotTop) / 2 / $limit;

    foreach (METRICS as $p => [$metric, , $title]) {
        $x0 = 10 + $p * $panelWidth;
        $svg .= '<text x="'.($x0 + 4).'" y="48" class="title">'.e("{$title} (%)").'</text>';

        foreach ([$limit, -$limit] as $tick) {
            $y = $zero - $tick * $scale;
            $svg .= '<line x1="'.($x0 + 30).'" x2="'.($x0 + $panelWidth - 14).'" y1="'.$y.'" y2="'.$y.'" class="grid"/>';
            $svg .= '<text x="'.($x0 + 26).'" y="'.($y + 4).'" class="note" text-anchor="end">'.sprintf('%+d', $tick).'</text>';
        }

        $svg .= '<line x1="'.($x0 + 30).'" x2="'.($x0 + $panelWidth - 14).'" y1="'.$zero.'" y2="'.$zero.'" class="axis"/>';
        $svg .= '<text x="'.($x0 + 26).'" y="'.($zero + 4).'" class="note" text-anchor="end">0</text>';

        foreach (SIZES as $s => $size) {
            $gx = $x0 + 36 + $s * 62;
            $svg .= '<text x="'.($gx + 27).'" y="'.($plotBottom + 18).'" class="label" text-anchor="middle">'.$size.'</text>';
            $d = 0;

            foreach (DATABASES as $db => $label) {
                $d++;
                $change = $summaries[$db][$size][$metric];
                $bx = $gx + ($d - 1) * 18;

                if ($change === null) {
                    continue;
                }

                $h = max(1, abs($change) * $scale);
                $tip = e("{$label}, {$size} parents: ".sprintf('%+.1f%%', $change));
                $svg .= $change >= 0
                    ? bar($bx, $zero - $h, 16, $h, "s{$d}", $tip)
                    : str_replace('<path ', '<path transform="translate(0 '.round(2 * $zero, 1).') scale(1 -1)" ', bar($bx, $zero - $h, 16, $h, "s{$d}", $tip));
            }
        }
    }

    $svg .= '<text x="10" y="'.($plotBottom + 36).'" class="note">Parent rows. Above zero: the package takes more than stock Eloquent; below: less. SQLite has no database CPU of its own.</text>';

    return $svg."</svg>\n";
}

/**
 * Replaces the results section of the hand-written benchmark page.
 */
function benchmarkPage(string $page, array $results, array $latencies = []): string
{
    $md = "<!-- results:start (generated by composer docs) -->\n## Results\n\n";
    $md .= "![Median change with the package over all scenarios, by parent rows](charts/summary.svg)\n\n";
    $md .= "| Database | Parents | Queries (all scenarios) | Faster with the package | Wall time | PHP CPU | DB CPU | Peak memory |\n|---|---:|---|---:|---:|---:|---:|---:|\n";

    foreach (DATABASES as $db => $label) {
        foreach (SIZES as $size) {
            $summary = summary($results, $db, $size);

            if ($summary['count'] === 0) {
                continue;
            }

            $cells = array_map(fn (?float $change) => $change === null ? 'in PHP CPU' : sprintf('%+.1f%%', $change), $summary['changes']);
            $md .= "| {$label} | {$size} | {$summary['stockQueries']} → {$summary['joinQueries']} | {$summary['faster']} of {$summary['count']} | ".implode(' | ', $cells)." |\n";
        }
    }

    $md .= "\nMedian change of each metric over the ".count(Scenarios::all())." scenarios (negative is less with the package). Every scenario of every size, per database:\n\n";

    foreach (SIZES as $size) {
        $md .= "### {$size} parent rows\n\n![Wall time with the package as a share of stock Eloquent, {$size} parent rows](charts/".overviewFile($size).")\n\n";
    }

    if ($latencies !== []) {
        $md .= "## Over a network\n\n";
        $md .= 'The same runs with MySQL and PostgreSQL behind [Toxiproxy](https://github.com/Shopify/toxiproxy), which delays every response by the given time, as a network between PHP and the database does '
            .'(`composer bench -- --latency=1`). A query costs at least one round trip; PostgreSQL and MySQL with server-side prepared statements spend more than one on a query.'."\n\n";
        $md .= "![Median wall time change with the package, by network latency](charts/latency.svg)\n\n";
        $md .= "| Database | Latency | Parents | Queries (all scenarios) | Faster with the package | Wall time | Total wall time, stock → package |\n|---|---:|---:|---|---:|---:|---|\n";

        foreach (array_intersect_key(DATABASES, ['mysql' => 1, 'pgsql' => 1]) as $db => $label) {
            foreach ([0 => $results] + array_map(fn ($set) => $set, $latencies) as $latency => $set) {
                foreach (SIZES as $size) {
                    $summary = summary($set, $db, $size);

                    if ($summary['count'] === 0) {
                        continue;
                    }

                    $md .= "| {$label} | ".($latency === 0 ? 'same machine' : "{$latency} ms")." | {$size} | {$summary['stockQueries']} → {$summary['joinQueries']} | {$summary['faster']} of {$summary['count']} | "
                        .sprintf('%+.1f%%', $summary['changes']['wall_ms']).' | '.number_format($summary['stockWall'], 0).' → '.number_format($summary['joinWall'], 0)." ms |\n";
                }
            }
        }

        $md .= "\nWall time: median change over the scenarios. Total wall time: the medians of every scenario added up.\n\n";
    }

    $md .= "<!-- results:end -->\n";

    return preg_match('/<!-- results:start.*<!-- results:end -->\n/s', $page)
        ? preg_replace('/<!-- results:start.*<!-- results:end -->\n/s', addcslashes($md, '\\$'), $page)
        : str_replace("\n## What is measured", "\n{$md}\n## What is measured", $page);
}

/**
 * Median wall time change per size, a panel per networked database, a bar per latency (the same machine first).
 */
function latencyChart(array $results, array $latencies): string
{
    $sets = [0 => $results] + $latencies;
    $labels = array_map(fn (int $latency) => $latency === 0 ? 'Same machine' : "{$latency} ms latency", array_keys($sets));
    $panelWidth = 300;
    $svg = svgOpen($panelWidth * 2 + 20, 290, 'Median wall time change with the package over all scenarios, by network latency and parent rows');
    $svg .= legend(array_map(fn ($label, $i) => [$label, 's'.($i + 1)], $labels, array_keys($labels)), 10, 18);
    $changes = [];
    $limit = 10;

    foreach (['mysql', 'pgsql'] as $db) {
        foreach ($sets as $latency => $set) {
            foreach (SIZES as $size) {
                $change = summary($set, $db, $size)['count'] ? summary($set, $db, $size)['changes']['wall_ms'] : null;
                $changes[$db][$size][$latency] = $change;
                $limit = max($limit, ceil(abs($change ?? 0) / 10) * 10);
            }
        }
    }

    [$plotTop, $plotBottom] = [70, 240];
    $zero = ($plotTop + $plotBottom) / 2;
    $scale = ($plotBottom - $plotTop) / 2 / $limit;

    foreach (['mysql', 'pgsql'] as $p => $db) {
        $x0 = 10 + $p * $panelWidth;
        $svg .= '<text x="'.($x0 + 4).'" y="48" class="title">'.e(DATABASES[$db].': wall time (%)').'</text>';

        foreach ([$limit, -$limit] as $tick) {
            $y = $zero - $tick * $scale;
            $svg .= '<line x1="'.($x0 + 30).'" x2="'.($x0 + $panelWidth - 14).'" y1="'.$y.'" y2="'.$y.'" class="grid"/>';
            $svg .= '<text x="'.($x0 + 26).'" y="'.($y + 4).'" class="note" text-anchor="end">'.sprintf('%+d', $tick).'</text>';
        }

        $svg .= '<line x1="'.($x0 + 30).'" x2="'.($x0 + $panelWidth - 14).'" y1="'.$zero.'" y2="'.$zero.'" class="axis"/>';
        $svg .= '<text x="'.($x0 + 26).'" y="'.($zero + 4).'" class="note" text-anchor="end">0</text>';

        foreach (SIZES as $s => $size) {
            $gx = $x0 + 40 + $s * 86;
            $svg .= '<text x="'.($gx + 33).'" y="'.($plotBottom + 18).'" class="label" text-anchor="middle">'.$size.'</text>';

            foreach (array_keys($sets) as $i => $latency) {
                $change = $changes[$db][$size][$latency];

                if ($change === null) {
                    continue;
                }

                $h = max(1, abs($change) * $scale);
                $bx = $gx + $i * 22;
                $bar = bar($bx, $zero - $h, 20, $h, 's'.($i + 1), e(DATABASES[$db].", {$labels[$i]}, {$size} parents: ".sprintf('%+.1f%%', $change)));
                $svg .= $change >= 0 ? $bar : str_replace('<path ', '<path transform="translate(0 '.round(2 * $zero, 1).') scale(1 -1)" ', $bar);
            }
        }
    }

    $svg .= '<text x="10" y="'.($plotBottom + 36).'" class="note">Parent rows. Below zero: the package is faster than stock Eloquent.</text>';

    return $svg."</svg>\n";
}

function overviewFile(int $size): string
{
    return $size === CHART_SIZE ? 'overview.svg' : "overview-{$size}.svg";
}

function svgOpen(int $width, int $height, string $title): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$width.'" height="'.$height.'" viewBox="0 0 '.$width.' '.$height.'" role="img" aria-label="'.e($title).'">'
        .'<title>'.e($title).'</title>'
        .'<style>'
        .'svg{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Helvetica,Arial,sans-serif;background:#ffffff}'
        .'.s1{fill:#257de0}.s2{fill:#f47230}.s3{fill:#00b894}'
        .'.title{font-size:13px;font-weight:600;fill:#1f1f1f}.label{font-size:11px;fill:#5e5e5e}.value{font-size:10px;fill:#1f1f1f}.note{font-size:10px;fill:#8a8a8a}'
        .'.axis{stroke:#8a8a8a;stroke-width:1}.grid{stroke:#e5e5e5;stroke-width:1}.dot{stroke:#ffffff;stroke-width:2}'
        .'@media (prefers-color-scheme: dark){svg{background:#191919}.s1{fill:#338ced}.s2{fill:#e76624}.s3{fill:#00a888}'
        .'.title,.value{fill:#efefef}.label{fill:#9c9c9c}.note{fill:#7a7a7a}.grid{stroke:#2e2e2e}.dot{stroke:#191919}}'
        .'</style>';
}

/**
 * @param  array<int, array{0: string, 1: string}>  $items
 */
function legend(array $items, int $x, int $y): string
{
    $svg = '';

    foreach ($items as [$label, $class]) {
        $svg .= '<rect x="'.$x.'" y="'.($y - 9).'" width="10" height="10" rx="2" class="'.$class.'"/>'
            .'<text x="'.($x + 15).'" y="'.$y.'" class="label">'.e($label).'</text>';
        $x += 30 + strlen($label) * 6;
    }

    return $svg;
}

/**
 * A bar with rounded top corners, anchored square on the baseline.
 */
function bar(float $x, float $y, float $w, float $h, string $class, string $title): string
{
    $r = min(4, $h, $w / 2);
    $path = sprintf('M%.1f,%.1f v%.1f a%.1f,%.1f 0 0 1 %.1f,-%.1f h%.1f a%.1f,%.1f 0 0 1 %.1f,%.1f v%.1f z',
        $x, $y + $h, -($h - $r), $r, $r, $r, $r, $w - 2 * $r, $r, $r, $r, $r, $h - $r);

    return '<path d="'.$path.'" class="'.$class.'"><title>'.$title.'</title></path>';
}

function number(float $value): string
{
    return match (true) {
        $value >= 100 => number_format($value, 0),
        $value >= 10 => number_format($value, 1),
        default => number_format($value, 2),
    };
}

function e(string $text): string
{
    return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES);
}
