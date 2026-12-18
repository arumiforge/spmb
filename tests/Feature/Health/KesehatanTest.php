<?php

declare(strict_types=1);

use App\Http\Controllers\Health\KesehatanController;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;

const KESEHATAN_URL = 'http://localhost/kesehatan';

beforeEach(function (): void {
    config([
        'inertia.ssr.enabled' => true,
        'inertia.ssr.url' => 'http://ssr.internal:13714',
        'pdf.gotenberg.url' => 'http://gotenberg.internal:3000/',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        'ssr.internal:13714/health' => Http::response(['status' => 'OK']),
        'gotenberg.internal:3000/health' => Http::response(['status' => 'up']),
    ]);
});

/** @return array<string, string> */
function kesehatanChecks(TestResponse $response): array
{
    /** @var array<string, string> */
    return $response->json('checks');
}

it('reports every check as ok on a central host', function (): void {
    $response = $this->get(KESEHATAN_URL);

    $response->assertOk()->assertExactJson([
        'status' => 'ok',
        'checks' => [
            'central' => 'ok',
            'reference' => 'ok',
            'valkey' => 'ok',
            'valkey_cache' => 'ok',
            'storage' => 'ok',
            'ssr' => 'ok',
            'gotenberg' => 'ok',
        ],
    ]);

    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->getCookies())->toBe([])
        ->and(Storage::disk('local')->files(KesehatanController::STORAGE_DIRECTORY))->toBe([]);

    Http::assertSent(fn (HttpRequest $request): bool => $request->url() === 'http://gotenberg.internal:3000/health');
});

it('skips SSR when it is disabled and Gotenberg when no URL is set', function (): void {
    config(['inertia.ssr.enabled' => false, 'pdf.gotenberg.url' => '']);

    $response = $this->get(KESEHATAN_URL)->assertOk();

    expect($response->json('status'))->toBe('ok')
        ->and(kesehatanChecks($response))->toMatchArray(['ssr' => 'skip', 'gotenberg' => 'skip']);

    Http::assertNothingSent();
});

it('skips SSR when no URL is set', function (): void {
    config(['inertia.ssr.url' => null]);

    expect(kesehatanChecks($this->get(KESEHATAN_URL)->assertOk()))->toMatchArray(['ssr' => 'skip']);
});

it('answers 503 with only "fail" when the cache connection is down', function (): void {
    // Nothing listens on port 1.
    config(['database.redis.cache.port' => 1, 'database.redis.cache.url' => null]);

    $response = $this->get(KESEHATAN_URL);

    $response->assertStatus(503)->assertJson([
        'status' => 'fail',
        'checks' => ['valkey' => 'ok', 'valkey_cache' => 'fail', 'central' => 'ok'],
    ]);

    expect($response->getContent())->not->toContain('127.0.0.1')
        ->not->toContain('refused')
        ->not->toContain('Exception');
});

it('answers 503 when a database or an HTTP service is down', function (): void {
    config([
        'database.connections.reference.port' => 1,
        'database.connections.reference.url' => null,
        'pdf.gotenberg.url' => 'http://gotenberg-down.internal:3000',
    ]);
    Http::fake(['gotenberg-down.internal:3000/health' => Http::response('', 500)]);

    $response = $this->get(KESEHATAN_URL)->assertStatus(503);

    expect(kesehatanChecks($response))->toMatchArray(['central' => 'ok', 'reference' => 'fail', 'gotenberg' => 'fail'])
        ->and($response->getContent())->not->toContain('SQLSTATE');
});

it('is not reachable through Cloudflare', function (string $header): void {
    $this->get(KESEHATAN_URL, [$header => 'abc123'])->assertNotFound();
})->with(['CF-Ray', 'CF-Connecting-IP']);

it('is not served on a school host', function (): void {
    $this->withoutVite();
    school('a', makeCurrent: false);

    $response = $this->get('http://a.test/kesehatan');

    $response->assertNotFound();
    expect($response->getContent())->not->toContain('valkey');
});
