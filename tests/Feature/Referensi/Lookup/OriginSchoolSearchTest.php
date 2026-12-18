<?php

declare(strict_types=1);

use App\Modules\Referensi\Models\OriginSchoolLocal;
use App\Modules\Referensi\Search\OriginSchoolSearch;
use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * Public origin school search (GET /sekolah-asal/cari) against the shared reference fixtures
 * (tests/Support/ReferenceFixtures.php) and local rows made in the school's own database.
 */
function searchSchools(string $query, array $extra = []): array
{
    $url = 'http://a.test/sekolah-asal/cari?'.http_build_query(['q' => $query, ...$extra]);

    return test()->getJson($url)->assertOk()->json('data');
}

function localSchool(array $attributes): OriginSchoolLocal
{
    return OriginSchoolLocal::query()->create([
        'level' => 'sd',
        'status' => 'swasta',
        'is_active' => true,
        ...$attributes,
    ]);
}

function setRegionCode(string $code): void
{
    school('a');
    resolve(SchoolSettings::class)->set('school.identity.region_code', $code);
}

beforeEach(function (): void {
    school('a');
});

it('finds a school by part of its name, without an account', function (): void {
    $this->assertGuest();

    $results = searchSchools('Miroto');

    expect(array_column($results, 'name'))->toBe(['SD Negeri Miroto 01'])
        ->and($results[0])->toMatchArray([
            'source' => 'reference',
            'npsn' => '99000005',
            'level' => 'sd',
            'status' => 'negeri',
            'village' => 'Miroto',
            'district' => 'Semarang Tengah',
            'regency' => 'Kota Semarang',
            'province' => 'Jawa Tengah',
        ])
        ->and($results[0]['key'])->toStartWith('ref:');
});

it('finds a school despite typos and word order', function (): void {
    expect(array_column(searchSchools('berta negri'), 'name'))->toContain('SD Negeri 1 Berta', 'SD Negeri 2 Berta')
        ->and(array_column(searchSchools('sdn 1 berta'), 'name')[0])->toBe('SD Negeri 1 Berta')
        ->and(array_column(searchSchools('mi contoh, kricak!'), 'name')[0])->toBe('MI Contoh Kricak');
});

it('finds a school by its NPSN', function (): void {
    expect(array_column(searchSchools('99000003'), 'name'))->toBe(['MI Contoh Derik']);
});

it('ranks the school\'s own list first, then its regency and its province', function (): void {
    localSchool(['name' => 'MI Contoh Swadaya', 'level' => 'mi']);

    $names = static fn (): array => array_column(searchSchools('mi contoh'), 'name');

    expect($names())->toBe(['MI Contoh Swadaya', ...array_slice($names(), 1)]);

    setRegionCode('34.71.01');
    expect(array_slice($names(), 0, 2))->toBe(['MI Contoh Swadaya', 'MI Contoh Kricak']);

    setRegionCode('33.74');
    expect(array_slice($names(), 0, 2))->toBe(['MI Contoh Swadaya', 'MI Contoh Brumbungan'])
        ->and($names()[2])->toBe('MI Contoh Derik')
        ->and($names()[3])->toBe('MI Contoh Kricak');
});

it('puts an exact name or NPSN first', function (): void {
    setRegionCode('33.04');

    expect(array_column(searchSchools('SD Negeri Kricak 1'), 'name')[0])->toBe('SD Negeri Kricak 1');
});

it('returns the school\'s own rows with a local key', function (): void {
    $local = localSchool(['name' => 'SD Alam Contoh', 'npsn' => '98000001', 'village_name' => 'Desa Contoh']);

    expect(searchSchools('alam contoh')[0])->toBe([
        'key' => 'lokal:'.$local->id,
        'source' => 'local',
        'npsn' => '98000001',
        'name' => 'SD Alam Contoh',
        'level' => 'sd',
        'status' => 'swasta',
        'village' => 'Desa Contoh',
        'district' => null,
        'regency' => null,
        'province' => null,
    ])
        ->and(array_column(searchSchools('98000001'), 'name'))->toBe(['SD Alam Contoh']);
});

it('never returns inactive rows', function (): void {
    localSchool(['name' => 'SD Lama Contoh', 'npsn' => '98000002', 'is_active' => false]);

    expect(array_column(searchSchools('sd lama contoh'), 'name'))->not->toContain('SD Lama Contoh')
        ->and(searchSchools('98000002'))->toBe([]);
});

it('filters by level', function (): void {
    localSchool(['name' => 'Paket A Contoh Berta', 'level' => 'paket_a']);

    expect(array_unique(array_column(searchSchools('contoh', ['tingkat' => 'mi']), 'level')))->toBe(['mi'])
        ->and(array_column(searchSchools('berta', ['tingkat' => 'paket_a']), 'name'))->toBe(['Paket A Contoh Berta'])
        ->and(array_column(searchSchools('berta', ['tingkat' => 'sd']), 'name'))->toContain('SD Negeri 1 Berta')->not->toContain('Paket A Contoh Berta');

    $this->getJson('http://a.test/sekolah-asal/cari?q=berta&tingkat=smp')->assertUnprocessable();
});

it('gives an empty list for a short query', function (string $query): void {
    expect(searchSchools($query))->toBe([]);
})->with(['', 'sd', ' . sd ,', 'ab']);

it('returns at most twenty schools', function (): void {
    foreach (range(1, 25) as $n) {
        localSchool(['name' => 'SD Contoh Banyak '.$n]);
    }

    expect(searchSchools('contoh banyak'))->toHaveCount(OriginSchoolSearch::LIMIT);
});

it('is not cached', function (): void {
    expect($this->getJson('http://a.test/sekolah-asal/cari?q=berta')->headers->get('Cache-Control'))->toContain('no-store');
});

it('limits searches per visitor', function (): void {
    foreach (range(1, 30) as $ignored) {
        $this->getJson('http://a.test/sekolah-asal/cari?q=berta')->assertOk();
    }

    $this->getJson('http://a.test/sekolah-asal/cari?q=berta')->assertTooManyRequests();
    $this->getJson('http://a.test/wilayah/daftar')->assertOk();
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->getJson('http://a.test/sekolah-asal/cari?q=berta')->assertOk();
});

it('is not found when the module is off', function (): void {
    resolve(ModuleManager::class)->disable('referensi');

    $this->getJson('http://a.test/sekolah-asal/cari?q=berta')->assertNotFound();
});
