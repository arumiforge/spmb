<?php

declare(strict_types=1);

use App\Auth\Roles\SchoolRole;
use App\Central\Models\School;
use App\Modules\Pengaturan\Models\AcademicYear;
use App\Modules\Statistik\Enums\Breakdown;
use App\Platform\Modules\ModuleManager;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/Support.php';

const STATISTIK_UNDUH_URL = 'http://a.test/admin/statistik/unduh/';

/**
 * The rows of a downloaded CSV (without the byte order mark).
 *
 * @return list<list<string|null>>
 */
function statistikCsv(TestResponse $response): array
{
    $content = (string) $response->getContent();

    expect($content)->toStartWith("\u{FEFF}");

    $lines = preg_split('/\R/', trim(substr($content, 3))) ?: [];

    return array_map(static fn (string $line): array => str_getcsv($line, escape: ''), $lines);
}

beforeEach(function (): void {
    School::forgetCurrent();
});

it('downloads one breakdown as CSV with small counts hidden', function (string $preset): void {
    formSchool('a', $preset);
    $year = statistikYear();

    $response = $this->actingAs(statistikStaff(SchoolRole::AdminSekolah), 'web')
        ->get(STATISTIK_UNDUH_URL.'wilayah?tahun='.$year->id)
        ->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('text/csv')
        ->and($response->headers->get('Content-Disposition'))->toContain('attachment')->toContain('statistik-wilayah-')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and(statistikCsv($response))->toBe([
            ['Kabupaten/kota', 'Jumlah'],
            ['Kabupaten Banjarnegara', '4'],
            ['Kota Semarang', '< 3'],
            ['Wilayah lain', '< 3'],
            ['Belum diisi', '< 3'],
        ]);
})->with(['umum', 'demo']);

it('never writes a real count of one or two, a name or an identity number', function (Breakdown $breakdown): void {
    formSchool('a', 'umum');
    $year = statistikYear();

    $response = $this->actingAs(statistikStaff(SchoolRole::Pimpinan), 'web')
        ->get(STATISTIK_UNDUH_URL.$breakdown->value.'?tahun='.$year->id)
        ->assertOk();
    $rows = statistikCsv($response);

    expect($rows[0][1])->toBe('Jumlah');

    foreach (array_slice($rows, 1) as [, $value]) {
        expect($value)->not->toBeIn(['1', '2']);
    }

    foreach (['Rahasia Statistik', '3374000000000123', '0149999123', 'SD Ketik Sendiri'] as $secret) {
        expect((string) $response->getContent())->not->toContain($secret);
    }
})->with(Breakdown::cases());

it('refuses staff who may only view the statistics', function (): void {
    school('a')->makeCurrent();

    $this->actingAs(statistikStaff([], ['laporan.view']), 'web')
        ->get(STATISTIK_UNDUH_URL.'gelombang')
        ->assertForbidden();
});

it('refuses staff without the report permission', function (): void {
    school('a')->makeCurrent();

    $this->actingAs(statistikStaff(SchoolRole::Panitia), 'web')->get(STATISTIK_UNDUH_URL.'gelombang')->assertForbidden();
});

it('asks guests to sign in', function (): void {
    school('a');

    $this->get(STATISTIK_UNDUH_URL.'gelombang')->assertRedirect();
});

it('is not found for an unknown part or a school without a year', function (): void {
    school('a')->makeCurrent();
    AcademicYear::query()->delete();
    $user = statistikStaff(SchoolRole::AdminSekolah);

    $this->actingAs($user, 'web')->get(STATISTIK_UNDUH_URL.'nama-murid')->assertNotFound();
    $this->actingAs($user, 'web')->get(STATISTIK_UNDUH_URL.'gelombang')->assertNotFound();
});

it('is not found when the module is off', function (): void {
    school('a')->makeCurrent();
    resolve(ModuleManager::class)->disable('statistik');

    $this->actingAs(statistikStaff(SchoolRole::AdminSekolah), 'web')
        ->get(STATISTIK_UNDUH_URL.'gelombang')
        ->assertNotFound();
});

it('limits how often a person can download', function (): void {
    formSchool('a', 'umum');
    $year = statistikYear(current: true);
    $user = statistikStaff(SchoolRole::AdminSekolah);

    foreach (range(1, 10) as $attempt) {
        $this->actingAs($user, 'web')->get(STATISTIK_UNDUH_URL.'status?tahun='.$year->id)->assertOk();
    }

    $this->actingAs($user, 'web')->get(STATISTIK_UNDUH_URL.'status?tahun='.$year->id)->assertTooManyRequests();
});
