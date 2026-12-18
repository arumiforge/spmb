<?php

declare(strict_types=1);

use App\Monitoring\SentryScrubber;
use Sentry\Breadcrumb;
use Sentry\Event;
use Sentry\ExceptionDataBag;
use Sentry\Frame;
use Sentry\Stacktrace;
use Sentry\UserDataBag;

/**
 * `before_send` and `before_breadcrumb` of the Sentry SDK (D-222): an event keeps what is needed to find the bug
 * (exception type, scrubbed message, path, technical tags) and loses request bodies, headers, cookies, query
 * strings, user details, frame variables and personal values.
 */
it('strips request details, user details and frame variables from an event', function (): void {
    $event = Event::createEvent();
    $event->setRequest([
        'url' => 'https://satu.contoh.id/admin/pendaftar/3319014501100002?q=Siti',
        'method' => 'POST',
        'query_string' => 'q=Siti',
        'data' => ['nama' => 'Siti Aminah', 'nik' => '3319014501100002'],
        'cookies' => ['spmb_session' => 'abc'],
        'headers' => ['Authorization' => 'Bearer abc', 'Cookie' => 'spmb_session=abc', 'X-CSRF-TOKEN' => 'xyz'],
        'env' => ['REMOTE_ADDR' => '103.10.20.30'],
    ]);
    $event->setUser(UserDataBag::createFromArray([
        'id' => 7, 'email' => 'siti@contoh.id', 'ip_address' => '103.10.20.30', 'username' => 'siti',
    ]));

    $frame = new Frame('store', 'app/Http/Controllers/X.php', 10, null, null, ['nik' => '3319014501100002']);
    $event->setExceptions([new ExceptionDataBag(
        new RuntimeException('x'),
        new Stacktrace([$frame]),
    )]);
    $event->getExceptions()[0]->setValue('Pendaftar 3319014501100002 (siti@contoh.id) tidak ditemukan');
    $event->setTags(['school' => '12', 'email' => 'siti@contoh.id', 'note' => 'hubungi 081234567890']);
    $event->setExtra(['nama_ayah' => 'Ahmad', 'count' => 2]);
    $event->setContext('pendaftar', ['nama' => 'Siti Aminah', 'kelas' => '7A']);

    $scrubbed = SentryScrubber::beforeSend($event);
    $encoded = (string) json_encode([
        $scrubbed->getRequest(), $scrubbed->getUser()?->getEmail(), $scrubbed->getUser()?->getIpAddress(),
        $scrubbed->getExceptions()[0]->getValue(), $scrubbed->getTags(), $scrubbed->getExtra(), $scrubbed->getContexts(),
    ]);

    expect($scrubbed->getRequest())->toBe(['url' => 'https://satu.contoh.id/admin/pendaftar/{number}', 'method' => 'POST'])
        ->and($scrubbed->getUser()?->getId())->toBe(7)
        ->and($scrubbed->getUser()?->getEmail())->toBeNull()
        ->and($scrubbed->getUser()?->getIpAddress())->toBeNull()
        ->and($scrubbed->getUser()?->getUsername())->toBeNull()
        ->and($scrubbed->getExceptions()[0]->getValue())->toBe('Pendaftar [number] ([email]) tidak ditemukan')
        ->and($scrubbed->getExceptions()[0]->getStacktrace()?->getFrames()[0]->getVars())->toBe([])
        ->and($scrubbed->getTags())->toBe(['school' => '12', 'email' => '[redacted]', 'note' => 'hubungi [phone]'])
        ->and($scrubbed->getExtra())->toBe(['nama_ayah' => '[redacted]', 'count' => 2])
        ->and($encoded)->not->toContain('Siti')
        ->and($encoded)->not->toContain('3319014501100002')
        ->and($encoded)->not->toContain('Bearer')
        ->and($encoded)->not->toContain('103.10.20.30');
});

it('scrubs breadcrumb messages and metadata', function (): void {
    $breadcrumb = new Breadcrumb(
        Breadcrumb::LEVEL_INFO,
        Breadcrumb::TYPE_HTTP,
        'http',
        'Kirim WA ke 081234567890',
        ['url' => 'https://api.contoh.id/send?phone=081234567890', 'nama' => 'Siti', 'status_code' => 200],
    );

    $scrubbed = SentryScrubber::beforeBreadcrumb($breadcrumb);

    expect($scrubbed->getMessage())->toBe('Kirim WA ke [phone]')
        ->and($scrubbed->getMetadata())->toBe(['url' => 'https://api.contoh.id/send', 'nama' => '[redacted]', 'status_code' => 200]);
});

it('runs from the Sentry configuration', function (): void {
    expect(config('sentry.send_default_pii'))->toBeFalse()
        ->and(config('sentry.before_send'))->toBe(SentryScrubber::class.'::beforeSend')
        ->and(config('sentry.before_breadcrumb'))->toBe(SentryScrubber::class.'::beforeBreadcrumb')
        ->and(config('sentry.breadcrumbs.sql_bindings'))->toBeFalse()
        ->and(config('sentry.max_request_body_size'))->toBe('never');
});
