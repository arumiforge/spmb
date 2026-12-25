<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengaturan\Http\Support\Copy;
use App\Platform\Audit\Models\AuditLog;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;
use Tests\Support\StaffAccounts;

require_once __DIR__.'/Support.php';

/** Home page layout, opening texts, menu and footer of the public website (D-264). */
const TAMPILAN = 'http://a.test/admin/situs/';

const STANDARD_SECTIONS = ['waves', 'dates', 'steps', 'photos'];

dataset('tampilan pages', [
    'home page' => ['beranda', 'Situs/Staff/Beranda'],
    'opening texts' => ['halaman', 'Situs/Staff/Halaman'],
    'menu and footer' => ['footer', 'Situs/Staff/Footer'],
]);

beforeEach(function (): void {
    School::forgetCurrent();
});

/** @return array<string, mixed> */
function sectionInput(string $type, bool $enabled = true, string $title = '', string $body = ''): array
{
    return ['type' => $type, 'enabled' => $enabled, 'title' => threeTexts($title), 'body' => threeTexts($body)];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function homeInput(array $overrides = []): array
{
    return [
        'sections' => array_map(sectionInput(...), STANDARD_SECTIONS),
        'search_title' => threeTexts(''),
        'search_description' => threeTexts(''),
        ...$overrides,
    ];
}

/** @return array<string, mixed> */
function linkInput(string $label, string $url, bool $active = true, string $en = ''): array
{
    return ['label' => $label, 'label_en' => $en, 'label_ar' => '', 'url' => $url, 'active' => $active];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function footerInput(array $overrides = []): array
{
    return [
        'menu' => ['persyaratan', 'jadwal', 'tanya-jawab', 'panduan', 'pengumuman'],
        'links' => [],
        'text' => threeTexts(''),
        ...$overrides,
    ];
}

function siteSetting(string $key): mixed
{
    return inSchoolA(static fn (): mixed => resolve(SchoolSettings::class)->get('site.'.$key));
}

function siteSettingIsStored(string $key): bool
{
    return inSchoolA(static fn (): bool => resolve(SchoolSettings::class)->has('site.'.$key));
}

/** @return list<string> */
function changedSettings(): array
{
    return inSchoolA(static fn (): array => AuditLog::query()
        ->where('event', 'setting_changed')
        ->get()
        ->map(static fn (AuditLog $log): string => (string) json_encode($log->getAttributes()))
        ->all());
}

it('opens for the school admin on every preset', function (string $page, string $component): void {
    foreach (['umum', 'demo'] as $preset) {
        situsAdmin($this, $preset)->get(TAMPILAN.$page)
            ->assertOk()
            ->assertInertia(fn ($inertia) => $inertia
                ->component($component)
                ->has('title')
                ->has('description')
                ->has('values')
                ->where('breadcrumbs.0.label', 'Website'));
    }
})->with('tampilan pages');

it('refuses reading and saving without the permission', function (string $page): void {
    foreach ([SchoolRole::Panitia, SchoolRole::Pimpinan] as $role) {
        situsAdmin($this, role: $role)->get(TAMPILAN.$page)->assertForbidden();
        $this->put(TAMPILAN.$page, [])->assertForbidden();
    }
})->with('tampilan pages');

it('opens for another role that was given the permission, without links to closed settings', function (): void {
    formSchool('a', 'umum');
    $user = StaffAccounts::make([], ['situs.kelola']);
    School::forgetCurrent();

    $this->actingAs($user, 'web')->get(TAMPILAN.'beranda')
        ->assertOk()->assertInertia(fn ($page) => $page->where('heroLinks', []));
    $this->get(TAMPILAN.'halaman')
        ->assertOk()->assertInertia(fn ($page) => $page->where('requirements.links', [])->where('schedule.links', []));
    $this->get(TAMPILAN.'footer')->assertOk();
});

it('links the settings that fill the rest of the pages for staff who may open them', function (): void {
    situsAdmin($this)->get(TAMPILAN.'halaman')->assertInertia(fn ($page) => $page
        ->where('requirements.links.1.url', '/pengaturan/jenis-dokumen')
        ->where('schedule.links.0.url', '/pengaturan/gelombang'));
    $this->get(TAMPILAN.'beranda')->assertInertia(fn ($page) => $page
        ->where('heroLinks.0.url', '/pengaturan/tampilan'));
});

it('sends a guest to the sign-in page', function (string $page): void {
    formSchool('a', 'umum');
    School::forgetCurrent();

    $this->get(TAMPILAN.$page)->assertRedirect('http://a.test/masuk');
    $this->put(TAMPILAN.$page, [])->assertRedirect('http://a.test/masuk');
})->with('tampilan pages');

it('does not exist when the school has no website module', function (string $page): void {
    situsAdmin($this);
    inSchoolA(static fn () => resolve(ModuleManager::class)->disable('situs'));

    $this->get(TAMPILAN.$page)->assertNotFound();
    $this->put(TAMPILAN.$page, [])->assertNotFound();
})->with('tampilan pages');

it('saves the home page and shows visitors the same sections, order and texts', function (string $preset): void {
    situsAdmin($this, $preset);

    $response = $this->put(TAMPILAN.'beranda', homeInput([
        'sections' => [
            sectionInput('steps', title: 'Langkah mudah'),
            ['type' => 'text', 'enabled' => true, 'title' => threeTexts('Tentang kami', 'About us'), 'body' => threeTexts("Baris satu\nBaris dua", 'One line')],
            sectionInput('photos', enabled: false),
            sectionInput('waves', enabled: false),
            sectionInput('dates', enabled: false),
        ],
        'search_title' => threeTexts('Pendaftaran murid baru', 'New student admission'),
        'search_description' => threeTexts('Daftar dari rumah.'),
    ]))->assertRedirect('/admin/situs/beranda');

    expect(StaffAccounts::flash($response))->toBe(['success' => Copy::get('SitusTampilan.beranda.saved')])
        ->and(implode("\n", changedSettings()))
        ->toContain('site.home_sections')
        ->toContain('site.seo.title')
        ->toContain('site.seo.description');

    $this->get(TAMPILAN.'beranda')->assertInertia(fn ($page) => $page
        ->has('values.sections', 5)
        ->where('values.sections.0.type', 'steps')
        ->where('values.sections.1.title.en', 'About us')
        ->where('values.sections.2.enabled', false)
        ->where('values.search_title.en', 'New student admission'));

    $this->get('http://a.test/')->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('sections', 2)
            ->where('sections.0.type', 'steps')
            ->where('sections.0.title', 'Langkah mudah')
            ->where('sections.1.body', "Baris satu\nBaris dua"))
        ->assertSee('Pendaftaran murid baru')
        ->assertSee('Daftar dari rumah.');
})->with(['umum', 'demo']);

it('keeps nothing stored for the standard layout and offers left out sections as hidden rows', function (): void {
    situsAdmin($this);
    schoolSetting('a', 'site.home_sections', ['dates', ['type' => 'text', 'body' => ['en' => 'No Indonesian']], 'dates', 'unknown']);
    School::forgetCurrent();

    $this->get(TAMPILAN.'beranda')->assertInertia(fn ($page) => $page
        ->where('values.sections', fn ($rows): bool => collect($rows)->map(fn ($row): array => [$row['type'], $row['enabled']])->all() === [
            ['dates', true], ['waves', false], ['steps', false], ['photos', false],
        ]));

    $this->put(TAMPILAN.'beranda', homeInput())->assertSessionHasNoErrors();

    expect(siteSettingIsStored('home_sections'))->toBeFalse();
    $this->get('http://a.test/')->assertInertia(fn ($page) => $page->has('sections', 4)->where('sections.0.type', 'waves'));
});

it('shows visitors no section when staff hide them all', function (): void {
    situsAdmin($this)->put(TAMPILAN.'beranda', homeInput([
        'sections' => array_map(static fn (string $type): array => sectionInput($type, false), STANDARD_SECTIONS),
    ]))->assertSessionHasNoErrors();

    $this->get('http://a.test/')->assertInertia(fn ($page) => $page->has('sections', 0));
});

it('refuses a home page visitors would see differently', function (array $overrides, string $field): void {
    situsAdmin($this)->putJson(TAMPILAN.'beranda', homeInput($overrides))->assertJsonValidationErrors([$field]);

    expect(siteSettingIsStored('home_sections'))->toBeFalse()
        ->and(siteSettingIsStored('seo.title'))->toBeFalse();
})->with([
    'a repeated section' => [['sections' => [sectionInput('waves'), sectionInput('waves')]], 'sections'],
    'an unknown section' => [['sections' => [sectionInput('video')]], 'sections.0.type'],
    'a text without content' => [['sections' => [sectionInput('text', title: 'Kosong')]], 'sections.0.body.id'],
    'a translation without Indonesian' => [['sections' => [[...sectionInput('waves'), 'title' => threeTexts('', 'Waves')]]], 'sections.0.title.id'],
    'thirteen sections' => [['sections' => array_fill(0, 13, sectionInput('text', body: 'Isi'))], 'sections'],
    'no section list' => [['sections' => []], 'sections'],
    'a search title only in English' => [['search_title' => threeTexts('', 'Admission')], 'search_title.id'],
    'a search title that is too long' => [['search_title' => threeTexts(str_repeat('a', 101))], 'search_title.id'],
]);

it('says what to do in plain Indonesian', function (): void {
    situsAdmin($this)->putJson(TAMPILAN.'beranda', homeInput(['sections' => [sectionInput('text')]]))
        ->assertJsonValidationErrors(['sections.0.body.id' => 'Isi tulisannya dulu dalam bahasa Indonesia, atau hapus bagian ini.']);
    $this->putJson(TAMPILAN.'footer', footerInput(['links' => [linkInput('', '/jadwal')]]))
        ->assertJsonValidationErrors(['links.0.label' => 'Isi tulisan tautan dulu.']);
});

it('saves the opening texts and brings the standard sentence back when emptied', function (string $preset): void {
    $lead = Copy::get('SitusPersyaratan.lead');
    situsAdmin($this, $preset);

    $this->get(TAMPILAN.'halaman')->assertInertia(fn ($page) => $page
        ->where('requirements.standard', $lead)
        ->where('requirements.publicUrl', '/persyaratan')
        ->where('schedule.publicUrl', '/jadwal'));

    $response = $this->put(TAMPILAN.'halaman', [
        'requirements_intro' => threeTexts('Siapkan berkas asli.', 'Prepare the originals.'),
        'schedule_intro' => threeTexts('Catat tanggalnya.'),
    ])->assertRedirect('/admin/situs/halaman');

    expect(StaffAccounts::flash($response))->toBe(['success' => Copy::get('SitusTampilan.halaman.saved')])
        ->and(implode("\n", changedSettings()))->toContain('site.requirements.intro')->toContain('site.schedule.intro');

    $this->get('http://a.test/persyaratan')->assertInertia(fn ($page) => $page->where('persyaratan.intro', 'Siapkan berkas asli.'));
    $this->get('http://a.test/jadwal')->assertOk()->assertSee('Catat tanggalnya.');

    $this->put(TAMPILAN.'halaman', ['requirements_intro' => threeTexts(''), 'schedule_intro' => threeTexts('')])
        ->assertSessionHasNoErrors();

    expect(siteSettingIsStored('requirements.intro'))->toBeFalse();
    $this->get('http://a.test/persyaratan')->assertInertia(fn ($page) => $page->where('persyaratan.intro', null));
})->with(['umum', 'demo']);

it('refuses an opening text without Indonesian or that is too long', function (): void {
    situsAdmin($this)->putJson(TAMPILAN.'halaman', [
        'requirements_intro' => threeTexts('', 'Only English'),
        'schedule_intro' => threeTexts(str_repeat('a', 1001)),
    ])->assertJsonValidationErrors(['requirements_intro.id', 'schedule_intro.id']);

    expect(siteSettingIsStored('requirements.intro'))->toBeFalse();
});

it('saves menu, links and closing text and shows them on the website', function (string $preset): void {
    situsAdmin($this, $preset);

    $response = $this->put(TAMPILAN.'footer', footerInput([
        'menu' => ['panduan', 'jadwal'],
        'links' => [
            linkInput('Peta sekolah', 'https://peta.example.org/sekolah', en: 'School map'),
            linkInput('Jadwal', '/jadwal/#tes'),
            linkInput('Rahasia', 'https://example.org/lama', false),
        ],
        'text' => threeTexts('Sekolah ramah anak'),
    ]))->assertRedirect('/admin/situs/footer');

    expect(StaffAccounts::flash($response))->toBe(['success' => Copy::get('SitusTampilan.footer.saved')])
        ->and(siteSetting('menu'))->toBe(['jadwal', 'panduan'])
        ->and(implode("\n", changedSettings()))
        ->toContain('site.menu')
        ->toContain('site.footer_links')
        ->toContain('site.footer_text');

    $this->get(TAMPILAN.'footer')->assertInertia(fn ($page) => $page
        ->where('values.menu', ['jadwal', 'panduan'])
        ->where('values.links.0.label_en', 'School map')
        ->where('values.links.1.url', '/jadwal')
        ->where('values.links.2.active', false));

    $this->get('http://a.test/')->assertInertia(fn ($page) => $page
        ->where('site.nav', fn ($menu): bool => collect($menu)->pluck('url')->all() === ['/', '/jadwal', '/panduan-pendaftaran'])
        ->where('site.footerLinks', fn ($links): bool => collect($links)->pluck('label')->all() === ['Peta sekolah', 'Jadwal'])
        ->where('site.footerText', 'Sekolah ramah anak'));

    // Out of the menu, still open by its address.
    $this->get('http://a.test/persyaratan')->assertOk();
})->with(['umum', 'demo']);

it('keeps only the home page in the menu when no page is ticked, and every page again when all are', function (): void {
    situsAdmin($this)->put(TAMPILAN.'footer', footerInput(['menu' => []]))->assertSessionHasNoErrors();

    expect(siteSetting('menu'))->toBe([]);
    $this->get(TAMPILAN.'footer')->assertInertia(fn ($page) => $page->where('values.menu', []));
    $this->get('http://a.test/')->assertInertia(fn ($page) => $page->has('site.nav', 1)->where('site.nav.0.url', '/'));

    $this->put(TAMPILAN.'footer', footerInput())->assertSessionHasNoErrors();

    expect(siteSettingIsStored('menu'))->toBeFalse();
    $this->get('http://a.test/')->assertInertia(fn ($page) => $page->has('site.nav', 4));
});

it('marks a page visitors cannot open yet', function (): void {
    situsAdmin($this)->get(TAMPILAN.'footer')->assertInertia(fn ($page) => $page
        ->where('pages', fn ($pages): bool => collect($pages)->pluck('open', 'key')->all() === [
            'persyaratan' => true, 'jadwal' => true, 'tanya-jawab' => false, 'panduan' => true, 'pengumuman' => false,
        ]));
});

it('refuses footer links the website would not show', function (array $overrides, string $field): void {
    situsAdmin($this)->putJson(TAMPILAN.'footer', footerInput($overrides))->assertJsonValidationErrors([$field]);

    expect(siteSettingIsStored('footer_links'))->toBeFalse()
        ->and(siteSettingIsStored('menu'))->toBeFalse();
})->with([
    'another host without scheme' => [['links' => [linkInput('A', '//evil.example')]], 'links.0.url'],
    'a script' => [['links' => [linkInput('A', 'javascript:alert(1)')]], 'links.0.url'],
    'a bare word' => [['links' => [linkInput('A', 'jadwal')]], 'links.0.url'],
    'no name' => [['links' => [linkInput('', '/jadwal')]], 'links.0.label'],
    'the same page twice' => [['links' => [linkInput('A', '/jadwal'), linkInput('B', '/jadwal/?a=1')]], 'links.1.url'],
    'thirteen links' => [['links' => array_map(static fn (int $n): array => linkInput('L'.$n, '/h/'.$n), range(1, 13))], 'links'],
    'an unknown menu page' => [['menu' => ['rahasia']], 'menu.0'],
    'a closing text only in Arabic' => [['text' => threeTexts('', '', 'نص')], 'text.id'],
]);
