<?php

declare(strict_types=1);

use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\AuditLogger;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Audit\RequestContext;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->withoutVite();
    school('a');
    Route::get('/request-id-probe', function (): string {
        resolve(AuditLogger::class)->school(AuditEvent::Created, 'thing', 1, null, null);

        return resolve(RequestContext::class)->requestId();
    });
    Route::get('/request-id-crash', function (): never {
        throw new RuntimeException('Probe');
    });
});

it('keeps a valid incoming request id, sends it back and writes it on the audit rows', function (): void {
    $this->withHeaders([RequestContext::HEADER => 'req-abc.123'])
        ->get('http://a.test/request-id-probe')
        ->assertOk()
        ->assertSee('req-abc.123')
        ->assertHeader(RequestContext::HEADER, 'req-abc.123');

    school('a');
    expect(AuditLog::query()->sole()->request_id)->toBe('req-abc.123');
});

it('replaces a missing or unsafe request id with a new one', function (?string $header): void {
    $headers = $header === null ? [] : [RequestContext::HEADER => $header];

    $response = $this->withHeaders($headers)->get('http://a.test/request-id-probe')->assertOk();
    $id = $response->headers->get(RequestContext::HEADER);

    expect(Str::isUuid($id))->toBeTrue()
        ->and($response->getContent())->toBe($id);

    school('a');
    expect(AuditLog::query()->sole()->request_id)->toBe($id);
})->with([null, 'ada spasi', str_repeat('a', 129), "x'; drop"]);

it('sends the request id on error pages', function (string $url, int $status): void {
    $response = $this->withHeaders([RequestContext::HEADER => 'req-error'])->get($url);

    $response->assertStatus($status)->assertHeader(RequestContext::HEADER, 'req-error');
})->with([
    'unknown host' => ['http://tidak-dikenal.test/', 404],
    'missing page' => ['http://a.test/halaman-tidak-ada', 404],
    'server error' => ['http://a.test/request-id-crash', 500],
]);

it('reads the visitor address after the proxy headers are trusted', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
        ->withHeaders(['X-Forwarded-For' => '203.0.113.9'])
        ->get('http://a.test/request-id-probe')
        ->assertOk();

    school('a');
    expect(AuditLog::query()->sole()->ip_address)->toBe('203.0.113.9');
});
