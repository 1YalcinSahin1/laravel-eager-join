<?php

/*
 * Benchmarks every scenario with and without the package.
 *
 *   php bin/benchmark.php [--db=sqlite,mysql,pgsql] [--sizes=10,100,1000] [--scenario=01,04]
 *                         [--iterations=100] [--warmup=10] [--seed] [--latency=1]
 *                         [--output=docs/benchmarks/results]
 *
 * Each (database, scenario, size) runs four worker processes in ABBA order (stock, join, join, stock),
 * each doing warmup + iterations/2 measured runs, so every mode gets `iterations` measurements
 * from two separate processes. Results go to docs/benchmarks/results/<db>.json.
 *
 * --latency=N connects MySQL and PostgreSQL through Toxiproxy, which delays every response by N ms (a network
 * round trip); results go to <db>-latency-<N>.json. Toxiproxy's API is expected at TOXIPROXY_URL
 * (default http://127.0.0.1:8474); when it is not running, TOXIPROXY_SERVER (default
 * build/toxiproxy/toxiproxy-server*) is started.
 */

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Sineld\EagerJoin\Tests\Fixtures\School\SchoolSchema;
use Sineld\EagerJoin\Tests\Fixtures\School\SchoolSeeder;
use Sineld\EagerJoin\Tests\Scenarios\Scenario;
use Sineld\EagerJoin\Tests\Scenarios\Scenarios;

require __DIR__.'/bootstrap.php';

const SEED_SCALE = 334; // about 1000 rows of every parent model

const PROXY_PORTS = ['mysql' => [3306, 23306], 'pgsql' => [5432, 25432]];

$options = getopt('', ['db:', 'sizes:', 'scenario:', 'iterations:', 'warmup:', 'seed', 'worker', 'mode:', 'size:', 'runs:', 'latency:', 'output:']);

isset($options['worker']) ? worker($options) : orchestrate($options);

function orchestrate(array $options): void
{
    $databases = explode(',', $options['db'] ?? 'sqlite,mysql,pgsql');
    $sizes = array_map('intval', explode(',', $options['sizes'] ?? '10,100,1000'));
    $ids = isset($options['scenario']) ? explode(',', $options['scenario']) : array_keys(Scenarios::all());
    $iterations = (int) ($options['iterations'] ?? 100);
    $warmup = (int) ($options['warmup'] ?? 10);
    $directory = $options['output'] ?? dirname(__DIR__).'/docs/benchmarks/results';
    @mkdir($directory, 0777, true);

    $latency = isset($options['latency']) ? (int) $options['latency'] : null;

    if ($latency !== null) {
        $databases = array_values(array_diff($databases, ['sqlite']));
        startToxiproxy();
    }

    foreach ($databases as $db) {
        $file = $latency === null ? "{$directory}/{$db}.json" : "{$directory}/{$db}-latency-{$latency}.json";
        $results = is_file($file) ? json_decode(file_get_contents($file), true) : ['scenarios' => []];

        if (isset($options['seed']) || ! seeded($db)) {
            fwrite(STDERR, "Seeding {$db}...\n");
            eagerJoinApplication('bench', $db);
            SchoolSchema::create($db);
            SchoolSeeder::run(SEED_SCALE, $db);
            analyze($db);
        }

        if ($latency !== null) {
            proxy($db, $latency);
        }

        $results['environment'] = environment($db) + ['latency_ms' => $latency];

        foreach ($ids as $id) {
            foreach ($sizes as $size) {
                $runs = ['stock' => [], 'join' => []];

                foreach (['stock', 'join', 'join', 'stock'] as $mode) {
                    $runs[$mode][] = runWorker($db, $id, $size, $mode, $warmup, intdiv($iterations, 2));
                }

                $results['scenarios'][$id][$size] = [
                    'stock' => summarize(array_merge_recursive(...$runs['stock'])),
                    'join' => summarize(array_merge_recursive(...$runs['join'])),
                ];

                $stock = $results['scenarios'][$id][$size]['stock'];
                $join = $results['scenarios'][$id][$size]['join'];
                fwrite(STDERR, sprintf("%-7s %s %5d  wall %8.2f -> %8.2f ms  php %8.2f -> %8.2f ms  db %7.2f -> %7.2f ms  ram %7.0f -> %7.0f KB  queries %d -> %d  plan %.2f ms  sql %.2f -> %.2f ms\n",
                    $db, $id, $size, $stock['wall_ms']['p50'], $join['wall_ms']['p50'], $stock['php_cpu_ms']['mean'], $join['php_cpu_ms']['mean'],
                    $stock['db_cpu_ms']['mean'], $join['db_cpu_ms']['mean'], $stock['peak_kb']['p50'], $join['peak_kb']['p50'], $stock['queries']['max'], $join['queries']['max'],
                    $join['plan_ms']['p50'] ?? 0, $stock['db_time_ms']['p50'], $join['db_time_ms']['p50']));

                file_put_contents($file, json_encode($results, JSON_PRETTY_PRINT));
            }
        }
    }
}

/**
 * Give the query planner statistics of the seeded data, as MySQL and PostgreSQL keep them up to date
 * on their own (SQLite only has them after an explicit ANALYZE, which Laravel never runs).
 */
function analyze(string $db): void
{
    $connection = DB::connection($db);

    if ($db === 'sqlite') {
        return;
    }

    foreach (array_column($connection->getSchemaBuilder()->getTables(), 'name') as $table) {
        match ($db) {
            'mysql' => $connection->select("analyze table `{$table}`"),
            'pgsql' => $connection->statement("analyze \"{$table}\""),
        };
    }
}

function startToxiproxy(): void
{
    if (toxiproxy('GET', '/version') !== null) {
        return;
    }

    $server = getenv('TOXIPROXY_SERVER') ?: (glob(dirname(__DIR__).'/build/toxiproxy/toxiproxy-server*')[0] ?? null);

    if ($server === null) {
        throw new RuntimeException('Toxiproxy is not running and no server binary was found; set TOXIPROXY_SERVER.');
    }

    $process = proc_open([$server, '-host', '127.0.0.1', '-port', '8474'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
    register_shutdown_function(fn () => proc_terminate($process));

    for ($i = 0; $i < 50 && toxiproxy('GET', '/version') === null; $i++) {
        usleep(100_000);
    }
}

/**
 * Route the database through a proxy that delays every response by $latency ms, and point the workers at it.
 */
function proxy(string $db, int $latency): void
{
    [$upstream, $listen] = PROXY_PORTS[$db];
    $name = "eager_join_{$db}";

    toxiproxy('DELETE', "/proxies/{$name}");
    toxiproxy('POST', '/proxies', ['name' => $name, 'listen' => "127.0.0.1:{$listen}", 'upstream' => "127.0.0.1:{$upstream}", 'enabled' => true])
        ?? throw new RuntimeException("Could not create the Toxiproxy proxy for {$db}.");

    if ($latency > 0) {
        toxiproxy('POST', "/proxies/{$name}/toxics", ['name' => 'latency', 'type' => 'latency', 'stream' => 'downstream', 'attributes' => ['latency' => $latency, 'jitter' => 0]]);
    }

    putenv('EAGER_JOIN_'.strtoupper($db)."_PORT={$listen}");
}

function toxiproxy(string $method, string $path, ?array $body = null): ?array
{
    $url = rtrim(getenv('TOXIPROXY_URL') ?: 'http://127.0.0.1:8474', '/').$path;
    $context = stream_context_create(['http' => [
        'method' => $method,
        'header' => 'Content-Type: application/json',
        'content' => $body === null ? '' : json_encode($body),
        'ignore_errors' => true,
        'timeout' => 2,
    ]]);
    $response = @file_get_contents($url, false, $context);

    if ($response === false || ! preg_match('{^HTTP/\S+ 2}', $http_response_header[0] ?? '')) {
        return null;
    }

    return json_decode($response, true) ?? [];
}

function seeded(string $db): bool
{
    eagerJoinApplication('bench', $db);

    try {
        return DB::connection($db)->table('students')->count() > 1000;
    } catch (Throwable) {
        return false;
    }
}

function runWorker(string $db, string $id, int $size, string $mode, int $warmup, int $runs): array
{
    $command = sprintf('%s -d opcache.enable_cli=1 %s --worker --db=%s --scenario=%s --size=%d --mode=%s --warmup=%d --runs=%d',
        PHP_BINARY, escapeshellarg(__FILE__), $db, $id, $size, $mode, $warmup, $runs);

    $output = shell_exec($command);
    $data = json_decode((string) $output, true);

    if (! is_array($data)) {
        throw new RuntimeException("Worker failed: {$command}\n{$output}");
    }

    return $data;
}

function worker(array $options): void
{
    $db = $options['db'];
    $size = (int) $options['size'];
    $join = $options['mode'] === 'join';
    $scenario = Scenarios::all()[$options['scenario']];

    eagerJoinApplication('bench', $db);
    limitParents($scenario, $size);

    $connection = DB::connection($db);
    $queries = 0;
    $dbTime = 0.0;
    $connection->listen(function ($query) use (&$queries, &$dbTime) {
        $queries++;
        $dbTime += $query->time;
    });

    $thread = databaseThread($db);
    $metrics = ['wall_ms' => [], 'php_cpu_ms' => [], 'db_cpu_ms' => [], 'db_time_ms' => [], 'peak_kb' => [], 'queries' => []];

    for ($i = 0; $i < (int) $options['warmup'] + (int) $options['runs']; $i++) {
        $queries = 0;
        $dbTime = 0.0;
        gc_collect_cycles();
        memory_reset_peak_usage();
        $memory = memory_get_usage();
        $cpu = phpCpu();
        $dbCpu = threadCpu($thread);
        $start = hrtime(true);

        $result = $scenario->execute($join);

        $wall = (hrtime(true) - $start) / 1e6;
        $dbCpu = threadCpu($thread) - $dbCpu;
        $cpu = phpCpu() - $cpu;
        $peak = (memory_get_peak_usage() - $memory) / 1024;
        unset($result);

        if ($i >= (int) $options['warmup']) {
            $metrics['wall_ms'][] = $wall;
            $metrics['php_cpu_ms'][] = $cpu;
            $metrics['db_cpu_ms'][] = $dbCpu;
            $metrics['db_time_ms'][] = $dbTime;
            $metrics['peak_kb'][] = $peak;
            $metrics['queries'][] = $queries;
        }
    }

    // Planning alone, outside of the measured runs: the part of the package's time that a plan cache could save.
    if ($join && $scenario->builder() !== null) {
        for ($i = 0; $i < (int) $options['warmup'] + (int) $options['runs']; $i++) {
            $builder = $scenario->builder()->applyScopes();
            $start = hrtime(true);
            (fn () => $this->newJoinPlanner(['*'])->plan())->call($builder);

            if ($i >= (int) $options['warmup']) {
                $metrics['plan_ms'][] = (hrtime(true) - $start) / 1e6;
            }
        }
    }

    echo json_encode($metrics);
}

/**
 * Only the first $size parents (by key) take part, with and without the package alike.
 */
function limitParents(Scenario $scenario, int $size): void
{
    preg_match('/^(\w+)::/', $scenario->usage, $match);
    $class = 'Sineld\\EagerJoin\\Tests\\Fixtures\\School\\Models\\'.$match[1];

    $class::addGlobalScope('benchmark', fn (Builder $query) => $query->where($query->getModel()->getQualifiedKeyName(), '<=', $size));
}

function phpCpu(): float
{
    $usage = getrusage();

    return ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec']) * 1000 + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1000;
}

/**
 * The operating system thread that serves this connection on the database server (same machine).
 */
function databaseThread(string $db): ?int
{
    return match ($db) {
        'pgsql' => (int) DB::connection($db)->selectOne('select pg_backend_pid() as id')->id,
        'mysql' => (int) DB::connection($db)->selectOne('select thread_os_id as id from performance_schema.threads where processlist_id = connection_id()')->id,
        default => null, // SQLite runs inside PHP: its CPU time is part of the PHP CPU time
    };
}

function threadCpu(?int $thread): float
{
    if ($thread === null || ! is_readable("/proc/{$thread}/stat")) {
        return 0.0;
    }

    $stat = file_get_contents("/proc/{$thread}/stat");
    $fields = explode(' ', substr($stat, strrpos($stat, ')') + 2));

    // utime and stime are fields 14 and 15 of /proc/<pid>/stat, in clock ticks
    return ((int) $fields[11] + (int) $fields[12]) * 1000 / clockTicks();
}

function clockTicks(): int
{
    static $ticks;

    return $ticks ??= (int) trim((string) shell_exec('getconf CLK_TCK')) ?: 100;
}

/**
 * @param  array<string, array<int, float|int>>  $metrics
 */
function summarize(array $metrics): array
{
    $summary = [];

    foreach ($metrics as $name => $values) {
        sort($values);
        $count = count($values);
        $summary[$name] = [
            'mean' => array_sum($values) / $count,
            'p50' => $values[intdiv($count, 2)],
            'p95' => $values[min($count - 1, (int) ceil($count * 0.95) - 1)],
            'min' => $values[0],
            'max' => $values[$count - 1],
            'n' => $count,
        ];
    }

    return $summary;
}

function environment(string $db): array
{
    $connection = DB::connection($db);

    return [
        'database' => $connection->getDriverName().' '.$connection->getServerVersion(),
        'php' => PHP_VERSION,
        'opcache' => (bool) ini_get('opcache.enable_cli'),
        'jit' => (string) ini_get('opcache.jit'),
        'laravel' => app()->version(),
        'cpu' => trim((string) shell_exec("grep -m1 'model name' /proc/cpuinfo | cut -d: -f2")) ?: php_uname('m'),
        'cores' => (int) trim((string) shell_exec('nproc')),
        'seed_scale' => SEED_SCALE,
        'date' => date('Y-m-d'),
    ];
}
