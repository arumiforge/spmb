<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Storage;

/**
 * Public brand images (`GET /aset/merek/{file}`): serves `branding/{file}` of the host's school, without signing in,
 * with a long cache header and the right content type; anything else answers 404.
 */
afterEach(function (): void {
    foreach (['a', 'b'] as $key) {
        school($key);
        Storage::disk('school')->deleteDirectory('branding');
    }
});

function brandPng(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=', true);
}

it('serves an uploaded brand image to anyone with a long cache', function (string $file, string $type): void {
    school('a');
    Storage::disk('school')->put('branding/'.$file, brandPng());

    $response = $this->get('http://a.test/aset/merek/'.$file)->assertOk();

    expect($response->headers->get('Content-Type'))->toBe($type)
        ->and($response->headers->get('Cache-Control'))->toContain('max-age=31536000')->toContain('public')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->streamedContent())->toBe(brandPng());
})->with([
    'png' => ['logo_square-abc123.png', 'image/png'],
    'jpg' => ['share_image-abc123.jpg', 'image/jpeg'],
    'webp' => ['favicon-abc123.webp', 'image/webp'],
]);

it('answers 404 for a missing file, another type or a path outside branding', function (string $path): void {
    school('a');
    Storage::disk('school')->put('branding/ikon.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
    Storage::disk('school')->put('dokumen/rahasia.png', brandPng());

    $this->get('http://a.test/aset/merek/'.$path)->assertNotFound();
})->with([
    'missing' => ['tidak-ada.png'],
    'svg' => ['ikon.svg'],
    'traversal' => ['..%2Fdokumen%2Frahasia.png'],
    'sub-folder' => ['../dokumen/rahasia.png'],
]);
