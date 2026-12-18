<?php

declare(strict_types=1);

/*
 * Runs only the Pest tests affected by the files changed on this branch (docs/development.md).
 *
 *   php scripts/test-affected.php [base-ref] [-- <extra pest arguments>]
 *   composer test:affected -- [base-ref] [-- <extra pest arguments>]
 *
 * Changed files = committed since the merge base with base-ref (default origin/main, else main) + staged + unstaged +
 * untracked. They map to tests like this:
 *   - a changed test file runs itself;
 *   - app/Modules/<Module>/… runs every test whose path has a <Module> folder or starts with <Module>;
 *   - any other app/…/<Class>.php runs every test whose path contains <Class>;
 *   - shared ground (FULL_SUITE below) runs the whole suite;
 *   - anything else (docs, frontend, …) runs no PHP test.
 * Nothing affected: says so and exits 0.
 */

/** Paths (prefixes) whose change can affect any test: the whole suite runs. */
const FULL_SUITE = [
    'tests/Isolation/',
    'tests/Support/',
    'tests/TestCase.php',
    'tests/Pest.php',
    'phpunit.xml',
    'composer.lock',
    'config/',
    'bootstrap/',
    'database/migrations/',
    'routes/',
    'app/Tenancy/',
    'app/Central/',
    'app/Providers/',
];

/** Generated phpunit configuration for a run of several test files (git-ignored, removed after the run). */
const AFFECTED_CONFIG = 'phpunit.affected.xml';

chdir(dirname(__DIR__));

[$baseArg, $pestArgs] = splitArguments(array_slice($argv ?? [], 1));
$base = resolveBase($baseArg);
$changed = changedFiles($base);

if ($changed === []) {
    fwrite(STDOUT, "test-affected: no changed files since {$base}; nothing to run.\n");
    exit(0);
}

$fullReason = null;
foreach ($changed as $file) {
    foreach (FULL_SUITE as $prefix) {
        if (str_starts_with($file, $prefix)) {
            $fullReason = $file;
            break 2;
        }
    }
}

if ($fullReason !== null) {
    fwrite(STDOUT, sprintf("test-affected: %d changed file(s); %s affects every test: full suite.\n", count($changed), $fullReason));
    exit(runPest([], $pestArgs));
}

$tests = affectedTests($changed, allTestFiles());

if ($tests === []) {
    fwrite(STDOUT, sprintf("test-affected: %d changed file(s), no PHP test affected; nothing to run.\n", count($changed)));
    exit(0);
}

fwrite(STDOUT, sprintf("test-affected: %d changed file(s) → %d test file(s):\n  %s\n", count($changed), count($tests), implode("\n  ", $tests)));
exit(runPest($tests, $pestArgs));

/**
 * Splits "[base-ref] [-- pest args]". Composer adds its own "--" in front of script arguments, so a leading "--"
 * is skipped.
 *
 * @param  list<string>  $args
 * @return array{0: ?string, 1: list<string>}
 */
function splitArguments(array $args): array
{
    if (($args[0] ?? null) === '--') {
        array_shift($args);
    }
    $separator = array_search('--', $args, true);
    $own = $separator === false ? $args : array_slice($args, 0, $separator);
    $pest = $separator === false ? [] : array_values(array_slice($args, $separator + 1));

    if (count($own) > 1) {
        fwrite(STDERR, "usage: php scripts/test-affected.php [base-ref] [-- <pest arguments>]\n");
        exit(2);
    }

    return [$own[0] ?? null, $pest];
}

function resolveBase(?string $ref): string
{
    $candidates = $ref !== null ? [$ref] : ['origin/main', 'main'];
    foreach ($candidates as $candidate) {
        [$status] = git(['rev-parse', '--verify', '--quiet', $candidate.'^{commit}']);
        if ($status !== 0) {
            continue;
        }
        [$status, $lines] = git(['merge-base', 'HEAD', $candidate]);
        if ($status === 0 && $lines !== []) {
            return $lines[0];
        }
    }
    fwrite(STDERR, sprintf("test-affected: cannot find the base (%s); pass a branch or commit.\n", implode(', ', $candidates)));
    exit(2);
}

/**
 * @return list<string>
 */
function changedFiles(string $base): array
{
    $files = [];
    foreach ([
        ['diff', '--name-only', $base, 'HEAD'],
        ['diff', '--name-only', '--cached'],
        ['diff', '--name-only'],
        ['ls-files', '--others', '--exclude-standard'],
    ] as $command) {
        [$status, $lines] = git($command);
        if ($status !== 0) {
            fwrite(STDERR, 'test-affected: git '.implode(' ', $command)." failed.\n");
            exit(2);
        }
        array_push($files, ...$lines);
    }
    $files = array_values(array_unique($files));
    sort($files);

    return $files;
}

/**
 * @return list<string>
 */
function allTestFiles(): array
{
    $roots = ['tests', ...(glob('app/Modules/*/Tests', GLOB_ONLYDIR) ?: [])];
    $files = [];
    foreach ($roots as $root) {
        if (! is_dir($root)) {
            continue;
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file instanceof SplFileInfo && str_ends_with($file->getFilename(), 'Test.php')) {
                $files[] = str_replace(DIRECTORY_SEPARATOR, '/', $file->getPathname());
            }
        }
    }
    sort($files);

    return $files;
}

/**
 * @param  list<string>  $changed
 * @param  list<string>  $allTests
 * @return list<string>
 */
function affectedTests(array $changed, array $allTests): array
{
    $selected = [];
    foreach ($changed as $file) {
        if (in_array($file, $allTests, true)) {
            $selected[] = $file;

            continue;
        }
        if (! str_starts_with($file, 'app/') || ! str_ends_with($file, '.php')) {
            continue;
        }
        if (preg_match('#^app/Modules/([^/]+)/#', $file, $match) === 1) {
            $module = $match[1];
            foreach ($allTests as $test) {
                if (str_contains($test, "/{$module}/") || str_starts_with(basename($test), $module)) {
                    $selected[] = $test;
                }
            }

            continue;
        }
        $class = basename($file, '.php');
        foreach ($allTests as $test) {
            if (str_contains($test, $class)) {
                $selected[] = $test;
            }
        }
    }
    $selected = array_values(array_unique($selected));
    sort($selected);

    return $selected;
}

/**
 * @param  list<string>  $tests
 * @param  list<string>  $extra
 */
function runPest(array $tests, array $extra): int
{
    if (count($tests) <= 1) {
        return passthruPest([...$tests, ...$extra]);
    }

    // Paratest takes one path only: several files run through a copy of phpunit.xml whose only suite lists them.
    // The copy sits next to phpunit.xml so its relative paths still resolve; it is removed afterwards.
    $config = AFFECTED_CONFIG;
    $files = implode('', array_map(static fn (string $test): string => '<file>'.htmlspecialchars($test, ENT_XML1).'</file>', $tests));
    $xml = preg_replace('#<testsuites>.*?</testsuites>#s', '<testsuites><testsuite name="Affected">'.$files.'</testsuite></testsuites>', (string) file_get_contents('phpunit.xml'), 1);
    file_put_contents($config, (string) $xml);

    try {
        return passthruPest(['--configuration', $config, ...$extra]);
    } finally {
        @unlink($config);
    }
}

/**
 * @param  list<string>  $args
 */
function passthruPest(array $args): int
{
    $command = implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, 'vendor/bin/pest', '--parallel', ...$args]));
    passthru($command, $status);

    return $status;
}

/**
 * @param  list<string>  $args
 * @return array{0: int, 1: list<string>}
 */
function git(array $args): array
{
    $command = 'git '.implode(' ', array_map(escapeshellarg(...), $args)).' 2>/dev/null';
    $lines = [];
    exec($command, $lines, $status);

    return [$status, array_values(array_filter($lines, static fn (string $line): bool => $line !== ''))];
}
