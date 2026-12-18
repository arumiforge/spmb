<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * Multi-request sign-in flows in feature tests: each request starts like a new one in an Octane worker (resolved
 * guards forgotten) and only the session cookie carries over, on the Valkey session driver like production.
 */
final class SignInSession
{
    /** Hosts the flows run on: a test school and the central host. */
    public const array HOSTS = ['school' => 'a.test', 'platform' => 'localhost'];

    /**
     * Sessions live in Valkey so they survive the school switch between requests, and each test signs in from its
     * own address: the route rate limits are counted per address in the shared cache and would otherwise add up
     * across the tests of one process.
     */
    public static function boot(TestCase $test): void
    {
        config(['session.driver' => 'redis']);
        $test->withServerVariables(['REMOTE_ADDR' => '10.'.random_int(0, 255).'.'.random_int(0, 255).'.'.random_int(1, 254)]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function send(TestCase $test, string $method, string $host, string $path, array $data = []): TestResponse
    {
        resolve('auth')->forgetGuards();
        School::forgetCurrent();

        $url = 'http://'.$host.$path;
        $test->from($url);
        $response = match ($method) {
            'GET' => $test->get($url),
            'JSON' => $test->withCredentials()->postJson($url, $data),
            'DELETE' => $test->delete($url, $data),
            default => $test->post($url, $data),
        };
        $cookie = $response->getCookie((string) config('session.cookie'));

        if ($cookie !== null) {
            $test->withCookie((string) config('session.cookie'), (string) $cookie->getValue());
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function post(TestCase $test, string $host, string $path, array $data = []): TestResponse
    {
        return self::send($test, 'POST', $host, $path, $data);
    }

    /**
     * A POST as the browser's fetch() sends it (JSON in and out), with the session cookie.
     *
     * @param  array<string, mixed>  $data
     */
    public static function json(TestCase $test, string $host, string $path, array $data = []): TestResponse
    {
        return self::send($test, 'JSON', $host, $path, $data);
    }

    public static function get(TestCase $test, string $host, string $path): TestResponse
    {
        return self::send($test, 'GET', $host, $path);
    }

    /**
     * The validation messages the next sign-in page shows (the session store of a school request is gone once the
     * request ends, so errors are read the way the visitor sees them).
     *
     * @return array<string, string>
     */
    public static function errors(TestCase $test, string $host, string $path = '/masuk'): array
    {
        $page = self::page($test, $host, $path);
        $props = is_array($page['props'] ?? null) ? $page['props'] : [];

        return array_map(static fn (mixed $message): string => is_string($message) ? $message : '', (array) ($props['errors'] ?? []));
    }

    /**
     * The one-time notices (`error`, `message`) the next page shows.
     *
     * @return array<string, mixed>
     */
    public static function flash(TestCase $test, string $host, string $path = '/masuk'): array
    {
        return (array) (self::page($test, $host, $path)['flash'] ?? []);
    }

    /**
     * The Inertia page object of a GET that must succeed.
     *
     * @return array<string, mixed>
     */
    public static function page(TestCase $test, string $host, string $path): array
    {
        $page = self::get($test, $host, $path)->assertOk()->viewData('page');

        return is_array($page) ? $page : [];
    }

    /**
     * Creates an account of the host's kind: school staff on `a.test`, a Platform Admin on the central host.
     *
     * @param  callable(mixed): mixed|null  $state  factory state callback
     */
    public static function account(string $kind, array $attributes = [], ?callable $state = null): User|PlatformUser
    {
        if ($kind === 'platform') {
            $factory = PlatformUser::factory();
            $user = ($state === null ? $factory : $state($factory))->create($attributes);
            School::forgetCurrent();

            return $user;
        }

        school('a');
        $factory = User::factory();
        $user = ($state === null ? $factory : $state($factory))->create($attributes);
        School::forgetCurrent();

        return $user;
    }

    /** A fresh authenticator secret, so codes never repeat between tests (Fortify refuses a reused code). */
    public static function secret(): string
    {
        return (new Google2FA)->generateSecretKey(32);
    }

    public static function code(string $secret, int $step = 0): string
    {
        $google = new Google2FA;

        return $google->oathTotp($secret, $google->getTimestamp() + $step);
    }
}
