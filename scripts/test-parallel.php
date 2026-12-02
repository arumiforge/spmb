<?php

/**
 * Parallel PHPUnit runner (D-113). One PHPUnit process per CPU core, each with its own
 * test database (`<tests database>_<TEST_TOKEN>`, created by tests/_support/bootstrap.php).
 * Test files are spread over the workers by their last measured time
 * (build/test-times.json, refreshed after every run).
 *
 * Usage (from the repository root):
 *   php scripts/test-parallel.php                       all tests, one worker per core
 *   php scripts/test-parallel.php --workers=2 tests/feature/HomeTest.php tests/unit
 *   php scripts/test-parallel.php --affected[=<base>]   only tests for files changed since
 *                                                       <base> (default origin/main), plus
 *                                                       uncommitted changes
 *   php scripts/test-parallel.php --list --affected     print the chosen files, run nothing
 *   php scripts/test-parallel.php -- --filter=testFoo   arguments after -- go to PHPUnit
 *
 * Exit code 0 when every worker passed. Paratest would do the same job but needs PHPUnit 11.
 */
const ROOT = __DIR__ . '/..';

chdir(ROOT);

$options = ['workers' => null, 'affected' => null, 'list' => false];
$paths   = [];
$extra   = [];

$passThrough = false;

foreach (array_slice($argv, 1) as $arg) {
    if ($passThrough) {
        $extra[] = $arg;
    } elseif ($arg === '--') {
        $passThrough = true;
    } elseif (preg_match('/^--workers=(\d+)$/', $arg, $m)) {
        $options['workers'] = max(1, (int) $m[1]);
    } elseif ($arg === '--affected' || str_starts_with($arg, '--affected=')) {
        $options['affected'] = substr($arg, 11) ?: 'origin/main';
    } elseif ($arg === '--list') {
        $options['list'] = true;
    } elseif (str_starts_with($arg, '-')) {
        fwrite(STDERR, "Unknown option {$arg}. Put PHPUnit options after --.\n");

        exit(2);
    } else {
        $paths[] = $arg;
    }
}

// ---------------------------------------------------------------- choose test files

/**
 * @return list<string>
 */
function testFiles(array $paths): array
{
    $files = [];

    foreach ($paths as $path) {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        if (is_file($path)) {
            $files[] = $path;

            continue;
        }
        if (! is_dir($path)) {
            fwrite(STDERR, "Not found: {$path}\n");

            exit(2);
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));

        foreach ($it as $file) {
            $name = str_replace('\\', '/', $file->getPathname());
            if (str_ends_with($name, 'Test.php') && ! str_contains($name, '/_support/')) {
                $files[] = $name;
            }
        }
    }
    $files = array_values(array_unique($files));
    sort($files);

    return $files;
}

/**
 * Maps changed files to the tests that cover them. Returns null when the change is broad
 * enough (config, layouts, helpers, dependencies) that the whole suite should run.
 *
 * @return list<string>|null
 */
function affectedFiles(string $base): ?array
{
    exec('git merge-base ' . escapeshellarg($base) . ' HEAD 2>&1', $out, $code);
    if ($code !== 0) {
        fwrite(STDERR, "Cannot find the merge base with {$base}: " . implode(' ', $out) . "\n");

        exit(2);
    }
    $mergeBase = trim($out[0]);
    $changed   = [];

    foreach (["git diff --name-only {$mergeBase}", 'git ls-files --others --exclude-standard'] as $cmd) {
        exec($cmd, $lines);

        foreach ($lines as $line) {
            $changed[trim($line)] = true;
        }
        $lines = [];
    }
    $changed = array_keys(array_filter($changed));

    $broad = '#^(app/(Config|Filters|Helpers|Libraries|Language|Views/layouts|Views/partials|Database|Commands)/|'
        . 'composer\.(json|lock)$|phpunit\.dist\.xml$|tests/_support/(bootstrap\.php|Database/|ViewerAccounts)|app/Modules/[^/]+/Config/)#';
    $all  = testFiles(['tests']);
    $pick = [];

    foreach ($changed as $file) {
        if (preg_match($broad, $file)) {
            echo "Broad change ({$file}): running every test.\n";

            return null;
        }
        if (str_starts_with($file, 'tests/') && str_ends_with($file, 'Test.php') && is_file($file)) {
            $pick[$file] = true;

            continue;
        }
        $needles = [];
        if (preg_match('#^(?:app/Modules|tests/_support)/([^/]+)/#', $file, $m)) {
            $needles[] = 'Modules\\' . $m[1] . '\\';

            foreach ($all as $test) {
                if (str_starts_with(basename($test), $m[1])) {
                    $pick[$test] = true;
                }
            }
        }
        if (str_ends_with($file, '.php')) {
            $needles[] = basename($file, '.php');
        }

        foreach ($all as $test) {
            $source = file_get_contents($test);

            foreach ($needles as $needle) {
                if (str_contains($source, $needle)) {
                    $pick[$test] = true;
                }
            }
        }
    }
    $pick = array_keys($pick);
    sort($pick);

    return $pick;
}

if ($options['affected'] !== null) {
    $files = affectedFiles($options['affected']);
    $files ??= testFiles(['tests']);
} else {
    $files = testFiles($paths === [] ? ['tests'] : $paths);
}

if ($options['list']) {
    echo implode("\n", $files), "\n";

    exit(0);
}
if ($files === []) {
    echo "No tests to run for these changes.\n";

    exit(0);
}

// ---------------------------------------------------------------- spread over workers

function cpuCount(): int
{
    if (is_numeric(getenv('NUMBER_OF_PROCESSORS'))) {
        return (int) getenv('NUMBER_OF_PROCESSORS');
    }
    $n = (int) trim((string) @shell_exec('nproc 2>/dev/null'));

    return $n > 0 ? $n : 2;
}

$timesFile = ROOT . '/build/test-times.json';
$times     = is_file($timesFile) ? (json_decode((string) file_get_contents($timesFile), true) ?: []) : [];
$workers   = min($options['workers'] ?? (int) (getenv('SPMB_TEST_WORKERS') ?: cpuCount()), count($files));
$weight    = static fn (string $f): float => (float) ($times[$f] ?? max(1, preg_match_all('/function test/', (string) file_get_contents($f))) * 1.5);

usort($files, static fn ($a, $b) => $weight($b) <=> $weight($a));
$buckets = array_fill(0, $workers, []);
$load    = array_fill(0, $workers, 0.0);

foreach ($files as $file) {
    $i             = array_keys($load, min($load), true)[0];
    $buckets[$i][] = $file;
    $load[$i] += $weight($file);
}

// ---------------------------------------------------------------- per-worker PHPUnit config

$dir = ROOT . '/build/parallel';
@mkdir($dir, 0777, true);

foreach (glob($dir . '/*') ?: [] as $old) {
    @unlink($old);
}
$baseConfig = is_file(ROOT . '/phpunit.xml') ? ROOT . '/phpunit.xml' : ROOT . '/phpunit.dist.xml';
$root       = realpath(ROOT);

foreach ($buckets as $i => $bucket) {
    $n   = $i + 1;
    $doc = new DOMDocument();
    $doc->load($baseConfig);
    $phpunit = $doc->documentElement;
    $phpunit->removeAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'noNamespaceSchemaLocation');
    $phpunit->setAttribute('bootstrap', $root . '/' . $phpunit->getAttribute('bootstrap'));
    $phpunit->setAttribute('cacheDirectory', $root . '/build/.phpunit.cache/w' . $n);
    $phpunit->setAttribute('colors', 'false');

    foreach (['coverage', 'logging', 'testsuites', 'source'] as $tag) {
        foreach (iterator_to_array($phpunit->getElementsByTagName($tag)) as $node) {
            $phpunit->removeChild($node);
        }
    }
    $suites = $doc->createElement('testsuites');
    $suite  = $doc->createElement('testsuite');
    $suite->setAttribute('name', 'worker-' . $n);

    foreach ($bucket as $file) {
        $suite->appendChild($doc->createElement('file', $root . '/' . $file));
    }
    $suites->appendChild($suite);
    $phpunit->insertBefore($suites, $phpunit->firstChild);
    $logging = $doc->createElement('logging');
    $junit   = $doc->createElement('junit');
    $junit->setAttribute('outputFile', "{$dir}/worker-{$n}.junit.xml");
    $logging->appendChild($junit);
    $phpunit->appendChild($logging);
    $doc->save("{$dir}/worker-{$n}.xml");
}

// ---------------------------------------------------------------- run

$started = microtime(true);
$procs   = [];
printf("Running %d test files on %d workers…\n", count($files), $workers);

for ($n = 1; $n <= $workers; $n++) {
    $cmd       = array_merge([PHP_BINARY, 'vendor/bin/phpunit', '-c', "{$dir}/worker-{$n}.xml", '--no-coverage', '--colors=never'], $extra);
    $env       = ['TEST_TOKEN' => (string) $n] + getenv();
    $log       = "{$dir}/worker-{$n}.log";
    $procs[$n] = [
        'proc' => proc_open($cmd, [0 => ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'r'], 1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']], $pipes, $root, $env),
        'log'  => $log,
    ];
}

$exit   = 0;
$passed = [];

while ($procs !== []) {
    foreach ($procs as $n => $p) {
        $status = proc_get_status($p['proc']);
        if ($status['running']) {
            continue;
        }
        proc_close($p['proc']);
        $code       = $status['exitcode'];
        $exit       = max($exit, $code);
        $passed[$n] = $code === 0;
        $output     = (string) file_get_contents($p['log']);
        preg_match('/^(OK .*|Tests: .*)$/m', $output, $m);
        printf("  worker %d %s after %.0fs: %s\n", $n, $code === 0 ? 'passed' : 'FAILED', microtime(true) - $started, $m[1] ?? 'no summary');
        if ($code !== 0) {
            echo "\n----- worker {$n} output -----\n", $output, "\n";
        }
        unset($procs[$n]);
    }
    usleep(200_000);
}

// ---------------------------------------------------------------- totals and timings

$seen  = [];
$total = ['tests' => 0, 'assertions' => 0, 'failures' => 0, 'errors' => 0, 'skipped' => 0];

for ($n = 1; $n <= $workers; $n++) {
    $xml = @simplexml_load_file("{$dir}/worker-{$n}.junit.xml");
    if ($xml === false) {
        continue;
    }
    $top = $xml->testsuite;

    foreach (array_keys($total) as $key) {
        $total[$key] += (int) $top[$key];
    }

    // Only a passing worker's times are trusted: a crash makes every later file look instant.
    foreach ($passed[$n] ? $xml->xpath('//testsuite[@file]') : [] as $suite) {
        $file = ltrim(str_replace([$root, '\\'], ['', '/'], (string) $suite['file']), '/');
        if (str_ends_with($file, 'Test.php') && ! isset($seen[$file])) {
            $seen[$file]  = true;
            $times[$file] = round((float) $suite['time'], 2);
        }
    }
}
ksort($times);
file_put_contents($timesFile, json_encode($times, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

printf(
    "\n%s: %d tests, %d assertions, %d failures, %d errors, %d skipped, %d workers, %.1fs\n",
    $exit === 0 ? 'OK' : 'FAILED',
    $total['tests'],
    $total['assertions'],
    $total['failures'],
    $total['errors'],
    $total['skipped'],
    $workers,
    microtime(true) - $started,
);

exit($exit === 0 ? 0 : 1);
