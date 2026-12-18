<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Situs\Support\Seo\ShareImage;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

/**
 * SEO routes of a school host (sitemap.xml, robots.txt, share image, the `seo` prop; D-149, D-235) name only that
 * host's pages, and each school's share image is drawn and cached on its own disk.
 */
afterEach(function (): void {
    foreach (['a', 'b'] as $key) {
        school($key);
        Storage::disk('school')->deleteDirectory(ShareImage::FOLDER);
    }
});

it('lists only the host school in sitemap.xml and robots.txt', function (): void {
    school('a', makeCurrent: false);
    school('b', makeCurrent: false);
    app()['env'] = 'production';

    foreach (['a', 'b'] as $key) {
        $other = $key === 'a' ? 'b' : 'a';

        $this->get('http://'.$key.'.test/sitemap.xml')
            ->assertOk()
            ->assertSee('http://'.$key.'.test', false)
            ->assertDontSee($other.'.test', false);

        $this->get('http://'.$key.'.test/robots.txt')
            ->assertOk()
            ->assertSee('http://'.$key.'.test/sitemap.xml', false)
            ->assertDontSee($other.'.test', false);

        $this->get('http://'.$key.'.test/persyaratan')
            ->assertOk()
            ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
                ->where('seo.canonical', 'http://'.$key.'.test/persyaratan')
                ->where('seo.jsonLd.0', static fn (string $json): bool => ! str_contains($json, $other.'.test')));

        expect(School::current())->toBeNull();
    }
});

it('draws and caches the share image per school', function (): void {
    schoolSetting('a', 'school.branding.brand_color', '#1d4ed8');
    schoolSetting('b', 'school.branding.brand_color', '#f59e0b');

    $a = $this->get('http://a.test/aset/situs/gambar-bagikan.png')->assertOk();
    $b = $this->get('http://b.test/aset/situs/gambar-bagikan.png')->assertOk();

    expect($a->headers->get('ETag'))->not->toBe($b->headers->get('ETag'))
        ->and($a->getContent())->not->toBe($b->getContent());

    school('a');
    $pathA = ShareImage::current()->path();
    expect(Storage::disk('school')->files(ShareImage::FOLDER))->toBe([$pathA]);

    school('b');
    expect(Storage::disk('school')->files(ShareImage::FOLDER))->toBe([ShareImage::current()->path()])
        ->and(Storage::disk('school')->exists($pathA))->toBeFalse();
});
