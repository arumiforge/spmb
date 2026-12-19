<?php

declare(strict_types=1);

use App\Central\Models\School;
use App\Modules\Situs\Support\PageSeo;
use App\Platform\Settings\Contracts\SchoolSettings;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Inertia\Testing\AssertableInertia;

/**
 * The `seo` prop of public pages (D-149, D-235): title and description per page and language, canonical URL without
 * the query, hreflang alternates, share image, JSON-LD, and robots `noindex` off production or off the primary host.
 */
dataset('schools', ['a', 'b']);

it('describes the home page from the school settings', function (string $key): void {
    schoolSetting($key, 'school.languages', ['id', 'en', 'ar']);
    schoolSetting($key, 'site.seo.title', ['id' => 'Beranda '.$key, 'en' => 'Home '.$key]);
    schoolSetting($key, 'site.seo.description', ['id' => 'Deskripsi '.$key]);

    $this->get('http://'.$key.'.test/?utm_source=x')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('seo.title', 'Beranda '.$key)
            ->where('seo.description', 'Deskripsi '.$key)
            ->where('seo.canonical', 'http://'.$key.'.test/')
            ->where('seo.robots', 'noindex, nofollow')
            ->where('seo.image', static fn (string $url): bool => str_starts_with($url, 'http://'.$key.'.test/aset/situs/gambar-bagikan.png?v='))
            ->where('seo.jsonLd.0', static fn (string $json): bool => json_decode($json, true)['url'] === 'http://'.$key.'.test/'));

    $this->get('http://'.$key.'.test/en')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('seo.title', 'Home '.$key)
            // Not translated: Indonesian.
            ->where('seo.description', 'Deskripsi '.$key)
            ->where('seo.ogLocale', 'en_US')
            ->where('seo.alternates', static fn ($alternates): bool => collect($alternates)->pluck('hreflang')->contains('x-default')));
})->with('schools');

it('titles other pages from the language files, in the page language', function (string $key): void {
    schoolSetting($key, 'school.languages', ['id', 'en', 'ar']);

    $this->get('http://'.$key.'.test/jadwal')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('seo.title', trans('SitusSeo.pages.jadwal.title', [], 'id'))
            ->where('seo.canonical', 'http://'.$key.'.test/jadwal')
            ->where('seo.shareTitle', static fn (string $title): bool => str_ends_with($title, ' · '.School::query()->where('slug', $key)->value('name'))));

    $this->get('http://'.$key.'.test/ar/jadwal')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('seo.title', trans('SitusSeo.pages.jadwal.title', [], 'ar'))
            ->where('seo.ogLocale', 'ar_AR'));
})->with('schools');

it('lets search engines index only the primary host in production', function (string $key): void {
    school($key)->domains()->create(['host' => $key.'-lain.test', 'is_primary' => false]);
    School::forgetCurrent();
    app()['env'] = 'production';

    $this->get('http://'.$key.'.test/persyaratan')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page->where('seo.robots', 'index, follow'));

    $this->get('http://'.$key.'-lain.test/persyaratan')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('seo.robots', 'noindex, nofollow')
            ->where('seo.canonical', 'http://'.$key.'.test/persyaratan'));
})->with('schools');

it('lets search engines index the registration form but never the pages behind it', function (string $key): void {
    school($key);
    School::forgetCurrent();
    app()['env'] = 'production';

    $this->get('http://'.$key.'.test/daftar')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page->where('seo.robots', 'index, follow'));

    // The finish page needs a sent form; its robots value comes from the same builder.
    $request = Request::create('http://'.$key.'.test/daftar/selesai');
    $request->setRouteResolver(static fn (): Route => resolve('router')->getRoutes()->match($request));
    school($key);

    expect(new PageSeo($request, resolve(SchoolSettings::class))->build()->robots)->toBe('noindex, nofollow');
})->with('schools');

it('renders the head tags in the server HTML', function (): void {
    school('a', makeCurrent: false);

    $this->get('http://a.test/persyaratan')
        ->assertOk()
        ->assertSee('"seo":{', false);
});
