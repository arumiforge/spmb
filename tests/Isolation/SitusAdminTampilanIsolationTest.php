<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Platform\Settings\Contracts\SchoolSettings;
use Tests\Support\StaffAccounts;

/**
 * The staff pages for the home page, the opening texts, the menu and the footer (`/admin/situs/…`, D-264) read and
 * change only the settings of the host's school; a Platform Admin session gets nothing (D-165).
 */
const TAMPILAN_KEYS = [
    'site.home_sections', 'site.seo.title', 'site.requirements.intro', 'site.menu', 'site.footer_links', 'site.footer_text',
];

dataset('tampilan paths', ['beranda', 'halaman', 'footer']);

/** Fills every setting of these pages in school A. */
function tampilanOfSchoolA(): void
{
    $text = ['id' => 'Tulisan MilikSekolahA', 'en' => '', 'ar' => ''];

    school('a')->makeCurrent();
    $settings = resolve(SchoolSettings::class);
    $settings->set('site.home_sections', [['type' => 'text', 'enabled' => true, 'title' => $text, 'body' => $text]]);
    $settings->set('site.seo.title', $text);
    $settings->set('site.requirements.intro', $text);
    $settings->set('site.menu', ['jadwal']);
    $settings->set('site.footer_links', [['label' => 'Tautan MilikSekolahA', 'url' => 'https://a.example', 'active' => true]]);
    $settings->set('site.footer_text', $text);
    School::forgetCurrent();
}

/** @return array<string, mixed> */
function tampilanStateOfA(): array
{
    school('a')->makeCurrent();
    $settings = resolve(SchoolSettings::class);
    $state = array_combine(TAMPILAN_KEYS, array_map($settings->get(...), TAMPILAN_KEYS));
    School::forgetCurrent();

    return $state;
}

/** @return array<string, mixed> valid values for the page */
function tampilanInput(string $path): array
{
    $text = ['id' => 'Tulisan MilikSekolahB', 'en' => '', 'ar' => ''];

    return match ($path) {
        'beranda' => ['sections' => [['type' => 'text', 'enabled' => true, 'title' => $text, 'body' => $text]], 'search_title' => $text, 'search_description' => $text],
        'halaman' => ['requirements_intro' => $text, 'schedule_intro' => $text],
        default => ['menu' => ['panduan'], 'links' => [['label' => 'Tautan MilikSekolahB', 'label_en' => '', 'label_ar' => '', 'url' => 'https://b.example', 'active' => true]], 'text' => $text],
    };
}

it('shows only the school\'s own website texts', function (string $path): void {
    tampilanOfSchoolA();
    school('b')->makeCurrent();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $content = (string) $this->actingAs($admin, 'web')->get('http://b.test/admin/situs/'.$path)->assertOk()->getContent();

    expect($content)->not->toContain('MilikSekolahA')->not->toContain('a.example');
})->with('tampilan paths');

it('saves in its own school and leaves the other school alone', function (string $path): void {
    tampilanOfSchoolA();
    $before = tampilanStateOfA();
    school('b')->makeCurrent();
    $admin = StaffAccounts::make(SchoolRole::AdminSekolah);
    School::forgetCurrent();

    $this->actingAs($admin, 'web')->put('http://b.test/admin/situs/'.$path, tampilanInput($path))->assertRedirect('/admin/situs/'.$path);

    expect(tampilanStateOfA())->toBe($before)
        ->and((string) $this->actingAs($admin, 'web')->get('http://b.test/admin/situs/'.$path)->getContent())->toContain('MilikSekolahB');

    foreach (['', 'persyaratan'] as $public) {
        expect((string) $this->get('http://a.test/'.$public)->getContent())->not->toContain('MilikSekolahB');
        expect((string) $this->get('http://b.test/'.$public)->getContent())->not->toContain('MilikSekolahA');
    }
})->with('tampilan paths');

it('gives a Platform Admin session nothing on a school host', function (string $path): void {
    tampilanOfSchoolA();
    $before = tampilanStateOfA();
    $admin = PlatformUser::factory()->create();

    $this->actingAs($admin, 'platform')->getJson('http://a.test/admin/situs/'.$path)->assertUnauthorized();
    $this->putJson('http://a.test/admin/situs/'.$path, tampilanInput($path))->assertUnauthorized();

    expect(tampilanStateOfA())->toBe($before);
})->with('tampilan paths');
