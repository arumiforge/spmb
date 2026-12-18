<?php

declare(strict_types=1);

use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Pengaturan\Models\RegistrationWave;
use App\Platform\Modules\ModuleManager;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->withoutVite();
    $this->travelTo(CarbonImmutable::parse('2027-01-10 03:00:00', 'UTC'));
});

it('shows each school its own waves, stages and time zone', function (): void {
    schoolSetting('b', 'school.timezone', 'Asia/Makassar');
    school('a');
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    RegistrationWave::factory()->for($year)->number(1)->between('2027-01-01 01:00:00', '2027-01-31 16:59:00')
        ->create(['quota' => 150, 'description' => "Untuk semua calon murid.\nKuota terbatas."]);
    school('b');

    $this->get('http://a.test/jadwal')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Situs/Jadwal')
            ->where('academicYear', '2027/2028')
            ->where('zone', 'WIB')
            ->has('waves', 1)
            ->where('waves.0.name', 'Gelombang 1')
            ->where('waves.0.state', 'open')
            ->where('waves.0.quota', 150)
            ->where('waves.0.description', "Untuk semua calon murid.\nKuota terbatas.")
            ->where('waves.0.closes.date', 'Minggu, 31 Januari 2027')
            ->where('waves.0.closes.time', '23.59 WIB')
            ->where('waves.0.stages.0.key', 'registration')
            ->where('waves.0.stages.0.state', 'current')
            ->where('links.requirements', '/persyaratan')
            ->where('t.SitusJadwal.title', __('SitusJadwal.title')));

    $this->get('http://b.test/jadwal')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Situs/Jadwal')
            ->where('academicYear', null)
            ->where('zone', 'WITA')
            ->where('waves', []));
});

it('serves the schedule in English and Arabic with translated wave names', function (string $path, string $locale, string $name, string $date): void {
    schoolSetting('a', 'school.languages', ['id', 'en', 'ar']);
    school('a');
    $year = AcademicYear::factory()->current()->forStartYear(2027)->create();
    RegistrationWave::factory()->for($year)->between('2027-01-01 01:00:00', '2027-01-31 16:59:00')->create();

    $this->get('http://a.test'.$path)
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Situs/Jadwal')
            ->where('locale', $locale)
            ->where('waves.0.name', $name)
            ->where('waves.0.closes.date', $date)
            ->where('t.SitusJadwal.title', __('SitusJadwal.title', [], $locale)));
})->with([
    'English' => ['/en/jadwal', 'en', 'Wave 1', 'Sunday, 31 January 2027'],
    'Arabic, Indonesian name as fallback' => ['/ar/jadwal', 'ar', 'Gelombang 1', 'الأحد، 31 يناير 2027'],
]);

it('is not found while Situs is off', function (): void {
    school('a');
    resolve(ModuleManager::class)->disable('situs');

    $this->get('http://a.test/jadwal')->assertNotFound();
});
