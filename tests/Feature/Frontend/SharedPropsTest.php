<?php

declare(strict_types=1);

use App\Http\Data\SharedPropsData;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
});

it('shares exactly the props of SharedPropsData, so the TypeScript contract holds', function (): void {
    school('a', makeCurrent: false);

    $props = $this->get('http://a.test/')->assertOk()->inertiaProps();

    $expected = array_keys(get_class_vars(SharedPropsData::class));

    expect(array_diff($expected, array_keys($props)))->toBe([]);
});

it('shares the school, no user yet, and urls from named routes', function (): void {
    school('a', makeCurrent: false);

    $this->get('http://a.test/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Demo/Beranda', shouldExist: false)
            ->where('title', 'Sekolah A')
            ->where('auth.user', null)
            ->where('can', [])
            ->where('menu', [])
            ->where('features', [])
            ->where('school.name', 'Sekolah A')
            ->where('school.shortName', 'Sekolah A')
            ->where('school.logo', null)
            ->where('school.primaryColor', '#2563EB')
            ->where('urls.home', '/')
            ->where('urls.guide', '/panduan')
            ->where('urls.login', '#')
            ->where('urls.logout', '#')
            ->etc());
});

it('shares only the translation groups of the page', function (): void {
    school('a', makeCurrent: false);

    $public = $this->get('http://a.test/')->inertiaProps('t');
    $admin = $this->get('http://a.test/demo/dasbor')->inertiaProps('t');

    expect($public)->toHaveKeys(['App', 'Kit', 'Publik'])->not->toHaveKey('Dasbor')
        ->and($admin)->toHaveKeys(['App', 'Kit', 'Dasbor'])->not->toHaveKey('Publik');
});

it('shows the admin demo page without server rendering', function (): void {
    school('a', makeCurrent: false);
    config(['inertia.ssr.ensure_bundle_exists' => false]);
    Http::fake();

    $this->get('http://a.test/demo/dasbor')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Demo/Dasbor', shouldExist: false)
            ->where('breadcrumbs.0.label', 'Dasbor')
            ->where('locale', 'id')
            ->etc())
        ->assertSee('noindex', false);

    Http::assertNothingSent();
});
