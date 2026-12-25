<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Kartu\Cards\CardTokenService;
use App\Modules\Tes\Models\TestComponent;
use App\Modules\Tes\Models\TestHoliday;
use App\Modules\Tes\Models\TestResult;
use App\Modules\Tes\Models\TestRoom;
use App\Modules\Tes\Models\TestSession;
use App\Platform\Modules\ModuleManager;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\Support\Applicants;
use Tests\Support\StaffAccounts;

/*
 * Permissions of every Tes route (R14, R15), forms and buttons included: `tes.atur` plans, `tes.kehadiran` reads the lists
 * and changes one seat (D-061). The routes come from the router, so a new one is checked without touching this file;
 * only the split below names routes, and it names the ones open to `tes.kehadiran` and `nilai.input`.
 */

const ATTEND_ROUTES = [
    'tes.peserta',
    'tes.riwayat-jadwal',
    'tes.jadwal-pendaftar',
    'tes.jadwal-pendaftar.beri',
    'tes.jadwal-pendaftar.pindah',
    'tes.jadwal-pendaftar.keluarkan',
    'tes.daftar-hadir', 'tes.kartu.hadir',
    'tes.kehadiran',
    'tes.kehadiran.cari',
    'tes.kehadiran.sesi',
    'tes.kehadiran.pindai',
    'tes.kehadiran.foto',
    'tes.kehadiran.catat',
    'tes.kehadiran.sisa',
    'tes.kehadiran.pindah',
];

/** Open to `nilai.input`, which the same two roles hold; components and approval stay closed to them (D-155). */
const SCORE_ENTRY_ROUTES = [
    'tes.nilai',
    'tes.nilai.sesi',
    'tes.nilai.simpan',
    'tes.nilai.riwayat',
];

/**
 * @return array<string, LaravelRoute>
 */
function tesRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(static fn (LaravelRoute $route): bool => preg_match('/^(tes\.|pengaturan\.tes(\.|$))/', (string) $route->getName()) === 1)
        ->keyBy(static fn (LaravelRoute $route): string => (string) $route->getName())
        ->all();
}

/**
 * The status each Tes route answers this role with, called with records that exist and an empty form.
 *
 * @return array<string, int>
 */
function tesStatuses(object $test, SchoolRole $role): array
{
    $user = StaffAccounts::make($role);
    $registration = Applicants::registration();
    $component = TestComponent::factory()->forYear($registration->academic_year_id)->create();
    $ids = [
        'testComponent' => $component->id,
        'testResult' => TestResult::factory()->for($registration)->for($component, 'component')->create()->id,
        'testRoom' => TestRoom::factory()->create()->id,
        'testHoliday' => TestHoliday::factory()->create()->id,
        'testSession' => TestSession::factory()->forYearOf($registration->wave)->create()->id,
        'registration' => $registration->id,
        'token' => resolve(CardTokenService::class)->tokenFor($registration)->token,
    ];

    $statuses = [];
    foreach (tesRoutes() as $name => $route) {
        School::forgetCurrent();
        $uri = preg_replace_callback('/\{(\w+)\}/', static fn (array $match): string => (string) $ids[$match[1]], $route->uri());
        $statuses[$name] = $test->actingAs($user, 'web')->call($route->methods()[0], 'http://a.test/'.$uri)->getStatusCode();
    }

    return $statuses;
}

beforeEach(function (): void {
    school('a');
});

it('knows the routes open to staff who record attendance and enter scores', function (): void {
    expect(array_keys(tesRoutes()))->toContain(...ATTEND_ROUTES, ...SCORE_ENTRY_ROUTES)
        ->and(count(tesRoutes()))->toBeGreaterThan(count(ATTEND_ROUTES) + count(SCORE_ENTRY_ROUTES));
});

it('refuses every other route to staff who record attendance and enter scores', function (SchoolRole $role): void {
    foreach (tesStatuses($this, $role) as $name => $status) {
        in_array($name, [...ATTEND_ROUTES, ...SCORE_ENTRY_ROUTES], true)
            ? expect($status)->not->toBe(403, $name)
            : expect($status)->toBe(403, $name);
    }
})->with(['panitia' => SchoolRole::Panitia, 'petugas tes' => SchoolRole::PetugasTes]);

it('refuses every route to staff without a test permission', function (SchoolRole $role): void {
    foreach (tesStatuses($this, $role) as $name => $status) {
        expect($status)->toBe(403, $name);
    }
})->with(['pimpinan' => SchoolRole::Pimpinan, 'bendahara' => SchoolRole::Bendahara]);

it('refuses no route to the school admin', function (): void {
    foreach (tesStatuses($this, SchoolRole::AdminSekolah) as $name => $status) {
        expect($status)->not->toBe(403, $name)->and($status)->toBeLessThan(500, $name);
    }
});

it('has no route while the module is off', function (): void {
    resolve(ModuleManager::class)->disable('tes');

    foreach (tesStatuses($this, SchoolRole::AdminSekolah) as $name => $status) {
        expect($status)->toBe(404, $name);
    }
});
