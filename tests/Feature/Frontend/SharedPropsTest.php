<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Http\Data\SharedPropsData;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Settings\SettingsCatalogue;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\StaffAccounts;

beforeEach(function (): void {
    $this->withoutVite();
});

it('shares exactly the props of SharedPropsData, so the TypeScript contract holds', function (): void {
    school('a', makeCurrent: false);

    $props = $this->get('http://a.test/')->assertOk()->inertiaProps();

    $expected = array_keys(get_class_vars(SharedPropsData::class));

    expect(array_diff($expected, array_keys($props)))->toBe([]);
});

it('shares the school, no user for a visitor, and urls from named routes', function (): void {
    school('a');
    $features = resolve(ModuleManager::class)->enabled();
    School::forgetCurrent();

    expect($features)->toContain(...ModuleRegistry::CORE);

    $this->get('http://a.test/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Situs/Beranda')
            ->where('hero.name', 'Sekolah A')
            ->where('auth.user', null)
            ->where('can', [])
            ->where('menu', [])
            ->where('features', $features)
            ->where('school.name', 'Sekolah A')
            ->where('school.shortName', 'Sekolah A')
            ->where('school.logo', null)
            ->where('school.tagline', '')
            ->where('school.primaryColor', SettingsCatalogue::DEFAULT_BRAND_COLOR)
            ->where('urls.home', '/')
            ->where('urls.guide', '/panduan-pendaftaran')
            ->where('urls.login', '/masuk')
            ->where('urls.logout', '/keluar')
            ->etc());
});

it('shares the school\'s identity and branding settings', function (): void {
    schoolSetting('a', 'school.identity.name', 'Sekolah Contoh Satu');
    schoolSetting('a', 'school.identity.short_name', 'Contoh Satu');
    schoolSetting('a', 'school.identity.motto', ['id' => 'Belajar dengan gembira', 'en' => 'Learning with joy']);
    schoolSetting('a', 'school.branding.logo_square', '/aset/logo.webp');
    schoolSetting('a', 'school.branding.brand_color', '#005C2F');
    schoolSetting('a', 'school.languages', ['id', 'en']);

    $this->get('http://a.test/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('school.name', 'Sekolah Contoh Satu')
            ->where('school.shortName', 'Contoh Satu')
            ->where('school.tagline', 'Belajar dengan gembira')
            ->where('school.logo', '/aset/logo.webp')
            ->where('school.primaryColor', '#005c2f')
            ->etc());

    $this->get('http://a.test/en')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('school.tagline', 'Learning with joy')->etc());
});

it('links the guide to the staff guides once signed in', function (): void {
    school('a');

    $this->actingAs(StaffAccounts::make(SchoolRole::Panitia), 'web')
        ->get('http://a.test/admin/panduan')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page->where('urls.guide', '/admin/panduan')->etc());
});

it('marks only the closest menu entry as the current page', function (string $path, string $label): void {
    school('a');

    $menu = $this->actingAs(StaffAccounts::make(SchoolRole::AdminSekolah), 'web')->get('http://a.test'.$path)->assertOk()->inertiaProps('menu');
    $active = collect($menu)->pluck('items')->flatten(1)->where('active', true)->pluck('label')->all();

    expect($active)->toBe([$label]);
})->with([
    'an entry' => ['/admin/riwayat', 'Riwayat perubahan'],
    'an entry below another one' => ['/admin/riwayat/pendaftaran', 'Riwayat pendaftaran'],
    'a page without its own entry' => ['/admin/panduan/admin-sekolah', 'Panduan'],
]);

it('turns an uploaded logo into its school URL and passes on only http(s) and root-relative logo URLs', function (string $stored, ?string $shared): void {
    schoolSetting('a', 'school.branding.logo_square', $stored);

    $this->get('http://a.test/')->assertInertia(fn (Assert $page): Assert => $page->where('school.logo', $shared)->etc());
})->with([
    'root-relative' => ['/aset/logo.png', '/aset/logo.png'],
    'https' => ['https://cdn.example.test/logo.png', 'https://cdn.example.test/logo.png'],
    'script' => ['javascript:alert(1)', null],
    'protocol-relative' => ['//evil.example.test/logo.png', null],
    'bare path' => ['logo.png', null],
    'uploaded file' => ['branding/logo_square-3f9a.png', '/aset/merek/logo_square-3f9a.png'],
    'uploaded file in a sub-folder' => ['branding/lain/logo.png', null],
    'path out of the folder' => ['branding/../rahasia.png', null],
    'uploaded drawing' => ['branding/logo.svg', null],
]);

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
