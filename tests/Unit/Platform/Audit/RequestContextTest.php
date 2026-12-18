<?php

declare(strict_types=1);

use App\Platform\Audit\RequestContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

it('takes a valid request id, the IP address and the user agent from the request', function (): void {
    $request = Request::create('/', server: ['REMOTE_ADDR' => '10.0.0.7', 'HTTP_USER_AGENT' => 'Peramban']);
    $request->headers->set(RequestContext::HEADER, 'abc-123');

    $context = new RequestContext;
    $context->capture($request);

    expect($context->isHttp())->toBeTrue()
        ->and($context->requestId())->toBe('abc-123')
        ->and($context->ipAddress())->toBe('10.0.0.7')
        ->and($context->userAgent())->toBe('Peramban');
});

it('generates a request id when the header is missing or unsafe', function (?string $header): void {
    $request = Request::create('/');
    if ($header !== null) {
        $request->headers->set(RequestContext::HEADER, $header);
    }

    $context = new RequestContext;
    $context->capture($request);

    expect($context->requestId())->not->toBe($header)
        ->and(Str::isUuid($context->requestId()))->toBeTrue();
})->with([null, '', 'ada spasi', str_repeat('a', 129), "x'; drop"]);

it('keeps one generated id outside a request and can switch it for a job', function (): void {
    $context = new RequestContext;
    $id = $context->requestId();

    expect($context->requestId())->toBe($id)
        ->and($context->isHttp())->toBeFalse()
        ->and($context->useRequestId('job-1'))->toBe($id)
        ->and($context->requestId())->toBe('job-1');
});

it('shortens a very long user agent', function (): void {
    $context = new RequestContext;
    $context->capture(Request::create('/', server: ['HTTP_USER_AGENT' => str_repeat('u', 5000)]));

    expect(mb_strlen((string) $context->userAgent()))->toBe(1000);
});
