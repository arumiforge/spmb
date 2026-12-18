<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Redis;
use RuntimeException;

/**
 * Test databases and Valkey keys per parallel worker (rewrite plan §9.2).
 *
 * Contract (prefix = env TEST_DB_PREFIX, default `spmb_test`; worker n = env TEST_TOKEN, 1 when not parallel):
 * - central DB          <prefix>_<n>            migrate:fresh once per worker process
 * - reference DB        <prefix>_reference      shared by all workers, pending migrations and the fixed reference set
 *                                                (ReferenceFixtures) once per process; tests never write it
 * - tenant template     <prefix>_template       rebuilt only when the tenant migration hash changed
 * - school DBs          <prefix>_<n>_s_<slug>   cloned from the template; dropped at worker start
 * - Valkey key prefix   spmb:test:<prefix>_<n>: keys under it are deleted at worker start (SCAN + UNLINK on the
 *                                               default and cache indexes; never FLUSHDB)
 * Missing databases are created; cluster work is serialised with a PostgreSQL advisory lock (maintenance DB
 * `postgres`) so workers never race. Agent worktrees set TEST_DB_PREFIX (e.g. `spmb_test_a1`) in .env.
 */
final class TestEnvironment
{
    private static bool $workerPrepared = false;

    public static function prefix(): string
    {
        $prefix = self::readEnv('TEST_DB_PREFIX') ?? self::readDotEnv('TEST_DB_PREFIX') ?? 'spmb_test';

        if (preg_match('/^[a-z][a-z0-9_]{0,40}$/', $prefix) !== 1) {
            throw new RuntimeException("Invalid TEST_DB_PREFIX [{$prefix}]: use a-z, 0-9 and _.");
        }

        return $prefix;
    }

    public static function token(): int
    {
        $token = self::readEnv('TEST_TOKEN');

        return $token !== null && ctype_digit($token) && (int) $token > 0 ? (int) $token : 1;
    }

    public static function worker(): string
    {
        return self::prefix().'_'.self::token();
    }

    /**
     * @return array<string, string>
     */
    public static function variables(): array
    {
        $prefix = self::prefix();
        $worker = self::worker();

        return [
            'DB_DATABASE' => $worker,
            'REFERENCE_DB_DATABASE' => $prefix.'_reference',
            'TENANT_DB_TEMPLATE' => $prefix.'_template',
            'TENANT_DB_PREFIX' => $worker.'_s_',
            'REDIS_PREFIX' => 'spmb:test:'.$worker.':',
        ];
    }

    /**
     * Sets the variables before the application reads its configuration (they win over .env).
     */
    public static function apply(): void
    {
        foreach (self::variables() as $name => $value) {
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
            putenv($name.'='.$value);
        }
    }

    /**
     * Once per worker process: create missing databases, migrate reference, build the template, migrate central
     * from scratch, drop this worker's school databases and clear this worker's Valkey keys.
     */
    public static function prepareWorker(Application $app): void
    {
        if (self::$workerPrepared) {
            return;
        }

        /** @var SchoolDatabaseManager $databases */
        $databases = $app->make(SchoolDatabaseManager::class);
        /** @var ConsoleKernel $artisan */
        $artisan = $app->make(ConsoleKernel::class);
        $variables = self::variables();

        $databases->withLock(function () use ($databases, $artisan, $variables): void {
            $databases->createEmpty($variables['REFERENCE_DB_DATABASE']);
            $databases->createEmpty($variables['DB_DATABASE']);

            self::artisan($artisan, 'migrate', [
                '--database' => 'reference',
                '--path' => database_path('migrations/reference'),
                '--realpath' => true,
                '--force' => true,
            ]);
            ReferenceFixtures::load();

            $databases->ensureTemplate();
        });

        foreach (self::workerSchoolDatabases($databases) as $database) {
            $databases->drop($database);
        }

        self::artisan($artisan, 'migrate:fresh', ['--database' => 'central', '--force' => true]);
        DB::purge('reference');

        self::clearValkey();

        self::$workerPrepared = true;
    }

    /**
     * @return list<string>
     */
    public static function workerSchoolDatabases(SchoolDatabaseManager $databases): array
    {
        $pattern = str_replace('_', '\\_', self::worker().'_s_').'%';

        /** @var list<string> */
        return $databases->maintenance()
            ->table('pg_database')
            ->where('datname', 'like', $pattern)
            ->pluck('datname')
            ->all();
    }

    /**
     * Deletes every key under this worker's prefix on the default and cache Valkey indexes.
     */
    public static function clearValkey(): void
    {
        $prefix = self::variables()['REDIS_PREFIX'];

        /** @var array<string, mixed> $default */
        $default = config('database.redis.default');
        /** @var array<string, mixed> $cache */
        $cache = config('database.redis.cache');

        $host = is_string($default['host'] ?? null) ? $default['host'] : '127.0.0.1';
        $port = is_numeric($default['port'] ?? null) ? (int) $default['port'] : 6379;
        $indexes = array_unique([
            is_numeric($default['database'] ?? null) ? (int) $default['database'] : 0,
            is_numeric($cache['database'] ?? null) ? (int) $cache['database'] : 1,
        ]);

        $redis = new Redis;
        $redis->connect($host, $port);

        $password = $default['password'] ?? null;
        if (is_string($password) && $password !== '' && $password !== 'null') {
            $redis->auth($password);
        }

        $redis->setOption(Redis::OPT_SCAN, Redis::SCAN_RETRY);

        foreach ($indexes as $index) {
            $redis->select($index);
            $iterator = null;

            while (($keys = $redis->scan($iterator, $prefix.'*', 1000)) !== false) {
                if ($keys !== []) {
                    $redis->unlink($keys);
                }
            }
        }

        $redis->close();
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    private static function artisan(ConsoleKernel $artisan, string $command, array $parameters): void
    {
        if ($artisan->call($command, $parameters) !== 0) {
            throw new RuntimeException("Test setup: [{$command}] failed: ".$artisan->output());
        }
    }

    private static function readEnv(string $name): ?string
    {
        $value = $_SERVER[$name] ?? $_ENV[$name] ?? getenv($name);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function readDotEnv(string $name): ?string
    {
        $file = dirname(__DIR__, 2).'/.env';

        if (! is_file($file)) {
            return null;
        }

        $contents = (string) file_get_contents($file);

        if (preg_match('/^'.preg_quote($name, '/').'=(.*)$/m', $contents, $match) !== 1) {
            return null;
        }

        $value = trim(trim($match[1]), '"\'');

        return $value !== '' ? $value : null;
    }
}
