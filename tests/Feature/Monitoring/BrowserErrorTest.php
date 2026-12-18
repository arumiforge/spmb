<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Monitoring\BrowserErrorReporter;
use Illuminate\Support\Facades\RateLimiter;
use Sentry\Event;
use Sentry\Transport\Result;
use Sentry\Transport\ResultStatus;
use Sentry\Transport\TransportInterface;

/**
 * `POST /errors` (D-222): the browser's error reports, scrubbed and forwarded to the browser Sentry project. Without
 * SENTRY_BROWSER_DSN a report is accepted and dropped.
 */
final class RecordingTransport implements TransportInterface
{
    /** @var list<Event> */
    public array $events = [];

    public function send(Event $event): Result
    {
        $this->events[] = $event;

        return new Result(ResultStatus::success(), $event);
    }

    public function close(?int $timeout = null): Result
    {
        return new Result(ResultStatus::success());
    }
}

beforeEach(function (): void {
    // The throttle middleware keys its counter by md5(limiter name + key); the counter lives in the shared cache.
    foreach (['localhost', 'a.test'] as $host) {
        RateLimiter::clear(md5('browser-errors'.'browser-errors|'.$host.'|127.0.0.1'));
    }
    $this->transport = new RecordingTransport;
    $this->app->when(BrowserErrorReporter::class)->needs(TransportInterface::class)->give(fn (): TransportInterface => $this->transport);
});

function browserReport(array $overrides = []): array
{
    return [
        'message' => 'TypeError: gagal membaca data siswa siti.aminah@gmail.com',
        'stack' => "TypeError: x\n    at Formulir (https://a.test/build/app.js:1:200)\n    NIK 3319014501100002",
        'url' => 'https://a.test/pendaftaran/status?token=AbC123xyz456DEF789ghi012JKL',
        'component' => 'Publik/Pendaftaran',
        'release' => 'v1.2.3',
        ...$overrides,
    ];
}

it('accepts and drops a report when no browser DSN is set', function (): void {
    config(['monitoring.browser_dsn' => null]);

    $this->postJson('http://localhost/errors', browserReport())->assertNoContent();

    expect($this->transport->events)->toBe([]);
});

it('forwards a scrubbed report from a central host', function (): void {
    config(['monitoring.browser_dsn' => 'https://public@sentry.contoh.id/2']);

    $this->postJson('http://localhost/errors', browserReport())->assertNoContent();

    expect($this->transport->events)->toHaveCount(1);
    $event = $this->transport->events[0];

    expect($event->getMessage())->toBe('TypeError: gagal membaca data siswa [email]')
        ->and($event->getTransaction())->toBe('/pendaftaran/status')
        ->and($event->getRequest())->toBe(['url' => '/pendaftaran/status', 'method' => 'GET'])
        ->and($event->getRelease())->toBe('v1.2.3')
        ->and($event->getTags())->toMatchArray(['source' => 'browser', 'host' => 'central', 'component' => 'Publik/Pendaftaran'])
        ->and($event->getTags())->not->toHaveKey('school')
        ->and($event->getUser())->toBeNull()
        ->and(json_encode($event->getContexts()))->not->toContain('3319014501100002')
        ->and(json_encode($event->getContexts()))->not->toContain('AbC123xyz456');
});

it('tags a report from a school host with that school only', function (): void {
    config(['monitoring.browser_dsn' => 'https://public@sentry.contoh.id/2']);
    $school = school('a');
    School::forgetCurrent();

    $this->postJson('http://a.test/errors', browserReport())->assertNoContent();

    expect($this->transport->events[0]->getTags())->toMatchArray(['host' => 'school', 'school' => (string) $school->id]);
});

it('ignores a release or component that is not a plain name', function (): void {
    config(['monitoring.browser_dsn' => 'https://public@sentry.contoh.id/2', 'sentry.release' => 'v9.9.9']);

    $this->postJson('http://localhost/errors', browserReport(['release' => 'v1 <script>', 'component' => 'Siti Aminah <a>']))
        ->assertNoContent();

    expect($this->transport->events[0]->getRelease())->toBe('v9.9.9')
        ->and($this->transport->events[0]->getTags())->not->toHaveKey('component');
});

it('refuses reports without a message or above the size limits', function (): void {
    $this->postJson('http://localhost/errors', ['stack' => 'x'])->assertUnprocessable();
    $this->postJson('http://localhost/errors', browserReport(['message' => str_repeat('a', 1001)]))->assertUnprocessable();
    $this->postJson('http://localhost/errors', browserReport(['stack' => str_repeat('a', 20000)]))->assertStatus(413);

    expect($this->transport->events)->toBe([]);
});

it('limits reports per minute from one address', function (): void {
    config(['monitoring.browser_per_minute' => 2]);

    $this->postJson('http://localhost/errors', browserReport())->assertNoContent();
    $this->postJson('http://localhost/errors', browserReport())->assertNoContent();
    $this->postJson('http://localhost/errors', browserReport())->assertTooManyRequests();
});
