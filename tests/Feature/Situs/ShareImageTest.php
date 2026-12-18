<?php

declare(strict_types=1);

use App\Modules\Situs\Support\Seo\ShareImage;
use Illuminate\Support\Facades\Storage;

/**
 * The share image (aset/situs/gambar-bagikan.png; D-149, D-235): the uploaded `school.branding.share_image`, else a
 * 1200×630 PNG drawn from the brand colour, logo and name, cached on the school's disk and served with an ETag.
 */
dataset('schools', ['a', 'b']);

afterEach(function (): void {
    foreach (['a', 'b'] as $key) {
        school($key);
        Storage::disk('school')->deleteDirectory(ShareImage::FOLDER);
        Storage::disk('school')->deleteDirectory('branding');
    }
});

it('draws a 1200x630 PNG and caches it on the school disk', function (string $key): void {
    schoolSetting($key, 'school.branding.brand_color', '#1d4ed8');

    $response = $this->get('http://'.$key.'.test/aset/situs/gambar-bagikan.png')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=86400')
        ->and($response->headers->get('ETag'))->not->toBeNull();

    $size = getimagesizefromstring((string) $response->getContent());
    expect($size)->not->toBeFalse()
        ->and([$size[0] ?? 0, $size[1] ?? 0])->toBe([ShareImage::WIDTH, ShareImage::HEIGHT]);

    school($key);
    expect(Storage::disk('school')->exists(ShareImage::current()->path()))->toBeTrue();
})->with('schools');

it('answers 304 when the browser has the current image', function (string $key): void {
    school($key, makeCurrent: false);

    $etag = $this->get('http://'.$key.'.test/aset/situs/gambar-bagikan.png')->assertOk()->headers->get('ETag');

    $this->get('http://'.$key.'.test/aset/situs/gambar-bagikan.png', ['If-None-Match' => (string) $etag])
        ->assertStatus(304);
})->with('schools');

it('draws again when the brand colour changes', function (string $key): void {
    schoolSetting($key, 'school.branding.brand_color', '#1d4ed8');
    $first = $this->get('http://'.$key.'.test/aset/situs/gambar-bagikan.png')->headers->get('ETag');

    schoolSetting($key, 'school.branding.brand_color', '#f59e0b');
    $second = $this->get('http://'.$key.'.test/aset/situs/gambar-bagikan.png')->headers->get('ETag');

    expect($second)->not->toBe($first);

    school($key);
    expect(Storage::disk('school')->files(ShareImage::FOLDER))->toBe([ShareImage::current()->path()]);
})->with('schools');

it('serves the uploaded share image when there is one', function (string $key): void {
    school($key);
    $image = imagecreatetruecolor(10, 10);
    ob_start();
    imagejpeg($image);
    Storage::disk('school')->put('branding/bagikan.jpg', (string) ob_get_clean());
    schoolSetting($key, 'school.branding.share_image', 'branding/bagikan.jpg');

    $this->get('http://'.$key.'.test/aset/situs/gambar-bagikan.png')
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
})->with('schools');
