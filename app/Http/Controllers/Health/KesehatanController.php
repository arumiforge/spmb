<?php

declare(strict_types=1);

namespace App\Http\Controllers\Health;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\DatabaseManager;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Redis\RedisManager;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * `GET /kesehatan` on the central hosts: the server's own check (`spmb check`, staging stack S2) of everything the
 * app needs. Reachable only from the server itself through 127.0.0.1: a request that came through Cloudflare
 * (`CF-Ray`, `CF-Connecting-IP`) gets a 404.
 *
 * Every check reports only `ok`, `fail` or `skip` (never a message, host or trace; the reason is logged as a
 * warning) and is bounded to a short timeout. HTTP 200 when every check is ok or skip, 503 otherwise. No school
 * data: the `tenant` connection is never used.
 */
final readonly class KesehatanController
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

    public function __invoke(Request $request): JsonResponse
    {
        if ($request->headers->has('CF-Ray') || $request->headers->has('CF-Connecting-IP')) {
            abort(Response::HTTP_NOT_FOUND);
        }

        $checks = [
            'central' => $this->check('central', fn (): bool => $this->database('central')),
            'reference' => $this->check('reference', fn (): bool => $this->database('reference')),
            'valkey' => $this->check('valkey', fn (): bool => $this->valkey('default')),
            'valkey_cache' => $this->check('valkey_cache', fn (): bool => $this->valkey('cache')),
            'storage' => $this->check('storage', $this->storage(...)),
            'ssr' => $this->check('ssr', fn (): ?bool => config('inertia.ssr.enabled') === true
                ? $this->httpHealth(config('inertia.ssr.url'))
                : null),
            'gotenberg' => $this->check('gotenberg', fn (): ?bool => $this->httpHealth(config('pdf.gotenberg.url'))),
        ];

        $healthy = ! in_array('fail', $checks, true);

        return new JsonResponse(
            ['status' => $healthy ? 'ok' : 'fail', 'checks' => $checks],
            $healthy ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE,
            ['Cache-Control' => 'no-store'],
        );
    }

    /**
     * @param  Closure(): ?bool  $check  true = ok, false = fail, null = skip (not configured)
     * @return 'ok'|'fail'|'skip'
     */
    private function check(string $name, Closure $check): string
    {
        try {
            $result = $check();
        } catch (Throwable $exception) {
            Log::warning('Health check failed.', [
                'check' => $name,
                'exception' => $exception::class,
                'code' => $exception->getCode(),
            ]);

            return 'fail';
        }

        if ($result === false) {
            Log::warning('Health check failed.', ['check' => $name]);
        }

        return match ($result) {
            true => 'ok',
            false => 'fail',
            null => 'skip',
        };
    }

    /**
     * `select 1` on a fresh connection with the configured settings and a short connect timeout, so a slow database
     * does not hold the request and the app's own connection stays untouched.
     */
    private function database(string $connection): bool
    {
        $config = config('database.connections.'.$connection);

        if (! is_array($config)) {
            return false;
        }

        $options = is_array($config['options'] ?? null) ? $config['options'] : [];
        $name = 'kesehatan_'.$connection;

        try {
            $value = $this->database->connectUsing($name, [
                ...$config,
                // pdo_pgsql turns this into libpq's connect_timeout.
                'options' => array_replace($options, [PDO::ATTR_TIMEOUT => (int) self::TIMEOUT]),
            ], true)->scalar('select 1');
        } finally {
            $this->database->purge($name);
        }

        return in_array($value, [1, '1'], true);
    }

    /**
     * PING on a throwaway client with the configured connection and a short timeout, without retries.
     */
    private function valkey(string $connection): bool
    {
        $config = config('database.redis');

        if (! is_array($config) || ! is_array($config[$connection] ?? null)) {
            return false;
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
            $reply = $manager->connection($connection)->command('ping');
        } finally {
            $manager->purge($connection);
        }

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
}
