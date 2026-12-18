<?php

declare(strict_types=1);

use App\Http\Frontend\SchoolBranding;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Modules\Situs\Data\BerandaSectionData;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 03:00:00', 'UTC'));
});

it('renders the home page with this year\'s waves, dates, steps and the default sections', function (): void {
    school('a');
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    RegistrationWave::factory()->for($year)->number(1)->between('2027-01-01 01:00:00', '2027-01-31 16:59:00')
        ->create(['quota' => 120, 'announcement_at' => '2027-02-05 02:00:00']);
    RegistrationWave::factory()->for($year)->number(2)->between('2027-03-01 01:00:00', '2027-03-31 16:59:00')->create();

    $this->get('http://a.test/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Situs/Beranda')
            ->where('academicYear', '2027/2028')
            ->where('sections', array_map(
                static fn (string $type): array => ['type' => $type, 'title' => null, 'body' => null],
                BerandaSectionData::DEFAULTS,
            ))
            ->has('waves', 2)
            ->where('waves.0.name', 'Gelombang 1')
            ->where('waves.0.state', 'open')
            ->where('waves.0.quota', 120)
            ->where('waves.1.state', 'upcoming')
            ->where('keyDates.0.key', 'closes')
            ->where('keyDates.1.key', 'announcement')
            ->where('keyDates.2.key', 'opens')
            ->where('steps.0', 'registration')
            ->where('links.register', null)
            ->where('links.requirements', '/persyaratan')
            ->where('links.schedule', '/jadwal')
            ->where('t.SitusJadwal.title', __('SitusJadwal.title'))
            ->where('t.SitusBeranda.steps.title', __('SitusBeranda.steps.title')));
});

it('shows each school its own name, tagline, photos and sections', function (): void {
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    schoolSetting('a', 'school.identity.tagline', ['id' => 'Belajar dengan gembira', 'en' => 'Learning with joy']);
    schoolSetting('a', 'school.branding.hero_photos', ['branding/satu.webp', 'https://cdn.example.org/dua.webp']);
    schoolSetting('a', 'site.home_sections', [
        ['type' => 'text', 'title' => ['id' => 'Sambutan'], 'body' => ['id' => 'Selamat datang.', 'en' => 'Welcome.']],
        'steps',
        'unknown',
    ]);
    schoolSetting('b', 'school.identity.motto', ['id' => 'Jujur dan disiplin']);
    school('b', makeCurrent: false);

    $this->get('http://a.test/en')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Situs/Beranda')
            ->where('hero.tagline', 'Learning with joy')
            ->where('hero.motto', null)
            ->where('hero.photo.src', SchoolBranding::assetUrl('branding/satu.webp'))
            ->where('hero.photo.width', 1200)
            ->where('photos.0.src', 'https://cdn.example.org/dua.webp')
            ->where('sections', [
                ['type' => 'text', 'title' => 'Sambutan', 'body' => 'Welcome.'],
                ['type' => 'steps', 'title' => null, 'body' => null],
            ])
            ->where('links.schedule', '/en/jadwal'));

    $this->get('http://b.test/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('hero.name', 'Sekolah B')
            ->where('hero.tagline', null)
            ->where('hero.motto', 'Jujur dan disiplin')
            ->where('hero.photo', null)
            ->where('photos', [])
            ->where('sections', array_map(
                static fn (string $type): array => ['type' => $type, 'title' => null, 'body' => null],
                BerandaSectionData::DEFAULTS,
            ))
            ->where('waves', []));
});

it('keeps the hero but drops the website sections and links while Situs is off', function (): void {
    school('a');
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    RegistrationWave::factory()->for($year)->create();
    resolve(ModuleManager::class)->disable('situs');

    $this->get('http://a.test/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Situs/Beranda')
            ->where('hero.name', 'Sekolah A')
            ->where('sections', [])
            ->where('waves', [])
            ->where('keyDates', [])
            ->where('steps', [])
            ->where('academicYear', null)
            ->where('links', ['register' => null, 'requirements' => null, 'schedule' => null]));
});

it('reads site.home_sections defensively', function (mixed $setting, array $expected): void {
    $types = array_map(static fn (BerandaSectionData $section): string => $section->type, BerandaSectionData::fromSetting($setting, 'id'));

    expect($types)->toBe($expected);
})->with([
    'empty' => [[], BerandaSectionData::DEFAULTS],
    'not a list' => ['waves', BerandaSectionData::DEFAULTS],
    'only unknown' => [['news', ['type' => 'video']], BerandaSectionData::DEFAULTS],
    'order kept, repeats dropped' => [['photos', 'waves', 'photos'], ['photos', 'waves']],
    'switched off' => [[['type' => 'waves', 'enabled' => false], 'dates'], ['dates']],
    'all switched off' => [[['type' => 'waves', 'enabled' => false]], []],
    'text needs an Indonesian body' => [[['type' => 'text', 'body' => ['en' => 'Hi']], 'steps'], ['steps']],
    'several texts' => [[['type' => 'text', 'body' => 'Satu'], ['type' => 'text', 'body' => 'Dua']], ['text', 'text']],
]);

it('falls back to Indonesian for a section title without a translation', function (): void {
    $sections = BerandaSectionData::fromSetting([['type' => 'waves', 'title' => ['id' => 'Jalur masuk']]], 'ar');

    expect($sections[0]->title)->toBe('Jalur masuk');
});
