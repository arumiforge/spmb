<?php

declare(strict_types=1);

namespace App\Console\Commands\Testing;

use App\Tenancy\SchoolDatabaseManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Redis;

/**
 * TESTING ONLY: prepares the databases of the browser test server (tests/Browser, D-210) from scratch: central and
 * reference databases created when missing, every school database of the browser prefix dropped, central migrated
 * fresh, this run's Valkey keys deleted, then `spmb:install --demo` (two demo schools on two hosts).
 *
 * Refuses to run unless APP_ENV is `testing` and every database name carries a `spmb_browser` prefix, so a
 * developer's own databases can never be dropped by it.
 */
#[Signature('spmb:testing:browser-setup')]
#[Description('TESTING ONLY: reset the browser test databases and install the demo schools')]
final class BrowserSetupCommand extends Command
{
    public const string PREFIX = 'spmb_browser';

    public function handle(SchoolDatabaseManager $databases): int
    {
        if (! app()->environment('testing')) {
            $this->error('spmb:testing:browser-setup runs only with APP_ENV=testing.');

            return self::FAILURE;
        }

        $central = config()->string('database.connections.central.database');
        $reference = config()->string('database.connections.reference.database');
        $schoolPrefix = config()->string('database.tenant_prefix');

        foreach ([$central, $reference, $databases->template(), $schoolPrefix] as $name) {
            if (! str_starts_with($name, self::PREFIX)) {
                $this->error("Refusing to reset [{$name}]: browser test databases must start with ".self::PREFIX.'.');

                return self::FAILURE;
            }
        }

        $this->components->task('Databases', function () use ($databases, $central, $reference, $schoolPrefix): bool {
            $databases->withLock(function () use ($databases, $central, $reference, $schoolPrefix): void {
                $databases->createEmpty($reference);
                $databases->createEmpty($central);

                /** @var list<string> $schools */
                $schools = $databases->maintenance()
                    ->table('pg_database')
                    ->where('datname', 'like', str_replace('_', '\\_', $schoolPrefix).'%')
                    ->pluck('datname')
                    ->all();

                foreach ($schools as $school) {
                    $databases->drop($school);
                }
            });

            return $this->call('migrate:fresh', ['--database' => 'central', '--force' => true]) === self::SUCCESS;
        });

        $this->components->task('Valkey keys', fn (): bool => $this->clearValkey());

        return $this->call('spmb:install', ['--demo' => true]);
    }

    /**
     * Deletes every key under this run's prefix on the default and cache indexes (SCAN + UNLINK, never FLUSHDB).
     */
    private function clearValkey(): bool
    {
        $prefix = config('database.redis.options.prefix');

        if (! is_string($prefix) || ! str_starts_with($prefix, 'spmb:browser:')) {
            return false;
        }

        /** @var array<string, mixed> $default */
        $default = config('database.redis.default');
        /** @var array<string, mixed> $cache */
        $cache = config('database.redis.cache');

        $redis = new Redis;
        $redis->connect(
            is_string($default['host'] ?? null) ? $default['host'] : '127.0.0.1',
            is_numeric($default['port'] ?? null) ? (int) $default['port'] : 6379,
        );

        $password = $default['password'] ?? null;
        if (is_string($password) && $password !== '' && $password !== 'null') {
            $redis->auth($password);
        }

        $redis->setOption(Redis::OPT_SCAN, Redis::SCAN_RETRY);

        $indexes = array_unique([
            is_numeric($default['database'] ?? null) ? (int) $default['database'] : 0,
            is_numeric($cache['database'] ?? null) ? (int) $cache['database'] : 1,
        ]);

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

        return true;
    }
}
