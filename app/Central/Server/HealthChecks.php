<?php

declare(strict_types=1);

namespace App\Central\Server;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Redis\RedisManager;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use Throwable;

/**
 * The server's own checks of everything the app needs (central and reference databases, both Valkey instances,
 * storage, SSR, Gotenberg), shared by `GET /kesehatan` (`spmb check`) and the "Kondisi server" page (D-203).
 *
 * Every check reports only `ok`, `fail` or `skip` (never a message, host or trace; the reason is logged as a
 * warning) plus how long it took, and is bounded to a short timeout. No school data: the `tenant` connection is
 * never used.
 */
final readonly class HealthChecks
{
    /** Seconds each check may take to connect or answer. */
    public const float TIMEOUT = 2.0;

    /** Folder on the `local` disk for the storage check's probe file. */
    public const string STORAGE_DIRECTORY = '_kesehatan';

    public function __construct(
        private Application $app,
        private DatabaseManager $database,
        private HttpFactory $http,
    ) {}

    /**
     * @return array<'central'|'reference'|'valkey'|'valkey_cache'|'storage'|'ssr'|'gotenberg', CheckResult>
     */
    public function run(): array
    {
        return [
            'central' => $this->check('central', fn (): bool => $this->databaseCheck('central')),
            'reference' => $this->check('reference', fn (): bool => $this->databaseCheck('reference')),
            'valkey' => $this->check('valkey', fn (): bool => $this->valkey('default')),
            'valkey_cache' => $this->check('valkey_cache', fn (): bool => $this->valkey('cache')),
            'storage' => $this->check('storage', $this->storage(...)),
            'ssr' => $this->check('ssr', fn (): ?bool => config('inertia.ssr.enabled') === true
                ? $this->httpHealth(config('inertia.ssr.url'))
                : null),
            'gotenberg' => $this->check('gotenberg', fn (): ?bool => $this->httpHealth(config('pdf.gotenberg.url'))),
        ];
    }

    /**
     * A query on a fresh connection with the configured settings and a short connect timeout, so a slow database
     * does not hold the request and the app's own connection stays untouched. Null when the connection is not
     * configured or does not answer.
     */
    public function scalar(string $connection, string $sql): mixed
    {
        $config = config('database.connections.'.$connection);

        if (! is_array($config)) {
            return null;
        }

        $options = is_array($config['options'] ?? null) ? $config['options'] : [];
        $name = 'kesehatan_'.$connection;

        try {
            return $this->database->connectUsing($name, [
                ...$config,
                // pdo_pgsql turns this into libpq's connect_timeout.
                'options' => array_replace($options, [PDO::ATTR_TIMEOUT => (int) self::TIMEOUT]),
            ], true)->scalar($sql);
        } finally {
            $this->database->purge($name);
        }
    }

    /**
     * A command on a throwaway Valkey client with the configured connection and a short timeout, without retries.
     *
     * @param  list<mixed>  $arguments
     */
    public function valkeyCommand(string $connection, string $command, array $arguments = []): mixed
    {
        $config = config('database.redis');

        if (! is_array($config) || ! is_array($config[$connection] ?? null)) {
            return null;
        }

        $config[$connection] = [
            ...$config[$connection],
            'timeout' => self::TIMEOUT,
            'read_timeout' => self::TIMEOUT,
            'read_write_timeout' => self::TIMEOUT,
            'max_retries' => 0,
        ];
        $client = is_string($config['client'] ?? null) ? $config['client'] : 'phpredis';
        unset($config['client']);

        $manager = new RedisManager($this->app, $client, $config);

        try {
            return $manager->connection($connection)->command($command, $arguments);
        } finally {
            $manager->purge($connection);
        }
    }

    /**
     * @param  Closure(): ?bool  $check  true = ok, false = fail, null = skip (not configured)
     */
    private function check(string $name, Closure $check): CheckResult
    {
        $started = hrtime(true);

        try {
            $result = $check();
        } catch (Throwable $exception) {
            Log::warning('Health check failed.', [
                'check' => $name,
                'exception' => $exception::class,
                'code' => $exception->getCode(),
            ]);

            return new CheckResult('fail', $this->elapsed($started));
        }

        if ($result === false) {
            Log::warning('Health check failed.', ['check' => $name]);
        }

        return new CheckResult(match ($result) {
            true => 'ok',
            false => 'fail',
            null => 'skip',
        }, $this->elapsed($started));
    }

    private function databaseCheck(string $connection): bool
    {
        return in_array($this->scalar($connection, 'select 1'), [1, '1'], true);
    }

    private function valkey(string $connection): bool
    {
        $reply = $this->valkeyCommand($connection, 'ping');

        return $reply !== false && $reply !== null;
    }

    /**
     * Writes, reads back and deletes a small file under its own folder on the `local` disk.
     */
    private function storage(): bool
    {
        $disk = Storage::disk('local');
        $path = self::STORAGE_DIRECTORY.'/'.Str::random(32).'.txt';
        $content = Str::random(16);

        try {
            return $disk->put($path, $content) && $disk->get($path) === $content;
        } finally {
            $disk->delete($path);
        }
    }

    /**
     * `GET <url>/health` with a short timeout; null (skip) when no URL is configured.
     */
    private function httpHealth(mixed $url): ?bool
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        return $this->http
            ->connectTimeout(self::TIMEOUT)
            ->timeout(self::TIMEOUT)
            ->acceptJson()
            ->get(rtrim($url, '/').'/health')
            ->successful();
    }

    private function elapsed(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
