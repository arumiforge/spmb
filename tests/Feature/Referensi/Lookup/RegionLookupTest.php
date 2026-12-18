<?php

declare(strict_types=1);

use App\Platform\Modules\ModuleManager;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * Public region lookups (GET /wilayah/daftar, GET /wilayah/cari) against the shared reference fixtures
 * (tests/Support/ReferenceFixtures.php).
 */
function searchRegions(string $query, array $extra = []): array
{
    $url = 'http://a.test/wilayah/cari?'.http_build_query(['q' => $query, ...$extra]);

    return test()->getJson($url)->assertOk()->json('data');
}

function setHomeRegion(string $code): void
{
    school('a');
    resolve(SchoolSettings::class)->set('school.identity.region_code', $code);
}

beforeEach(function (): void {
    school('a');
});

it('lists the provinces without a parent', function (): void {
    $this->assertGuest();

    $this->getJson('http://a.test/wilayah/daftar')
        ->assertOk()
        ->assertExactJson(['data' => [
            ['code' => '34', 'name' => 'Daerah Istimewa Yogyakarta', 'level' => 1],
            ['code' => '33', 'name' => 'Jawa Tengah', 'level' => 1],
        ]]);
});

it('lists the children of a region by name, cities among the regencies', function (): void {
    expect($this->getJson('http://a.test/wilayah/daftar?induk=33')->assertOk()->json('data'))->toBe([
        ['code' => '33.04', 'name' => 'Kabupaten Banjarnegara', 'level' => 2],
        ['code' => '33.74', 'name' => 'Kota Semarang', 'level' => 2],
    ])
        ->and(array_column($this->getJson('http://a.test/wilayah/daftar?induk=33.04.01')->json('data'), 'name'))->toBe(['Berta', 'Derik'])
        ->and($this->getJson('http://a.test/wilayah/daftar?induk=33.04.01.2001')->assertOk()->json('data'))->toBe([]);
});

it('is not found for an unknown parent', function (string $parent): void {
    $this->getJson('http://a.test/wilayah/daftar?induk='.urlencode($parent))->assertNotFound();
})->with(['99', '33.99', 'abc', '33.04.01.2001.1']);

it('lets the browser keep a list', function (): void {
    $response = $this->getJson('http://a.test/wilayah/daftar?induk=33.04')->assertOk();

    expect($response->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=86400')
        ->and($response->headers->get('ETag'))->not->toBeNull();

    $this->getJson('http://a.test/wilayah/daftar?induk=33.04', ['If-None-Match' => (string) $response->headers->get('ETag')])
        ->assertStatus(304);
});

it('finds a region with its parents', function (): void {
    expect(searchRegions('berta')[0])->toBe([
        'code' => '33.04.01.2001',
        'name' => 'Berta',
        'level' => 4,
        'path' => 'Berta, Susukan, Kabupaten Banjarnegara, Jawa Tengah',
        'parents' => [
            ['code' => '33', 'name' => 'Jawa Tengah', 'level' => 1],
            ['code' => '33.04', 'name' => 'Kabupaten Banjarnegara', 'level' => 2],
            ['code' => '33.04.01', 'name' => 'Susukan', 'level' => 3],
        ],
    ])
        ->and(searchRegions('Jawa Tengah')[0]['path'])->toBe('Jawa Tengah');
});

it('finds a region despite typos and region words', function (): void {
    expect(array_column(searchRegions('desa brumbugan'), 'name'))->toContain('Brumbungan')
        ->and(array_column(searchRegions('kec. purworejo klampok'), 'name')[0])->toBe('Purworeja Klampok')
        ->and(array_column(searchRegions('kab banjarnegara'), 'name')[0])->toBe('Kabupaten Banjarnegara');
});

it('filters by level', function (): void {
    expect(array_unique(array_column(searchRegions('semarang', ['tingkat' => 3]), 'level')))->toBe([3])
        ->and(array_column(searchRegions('semarang', ['tingkat' => 2]), 'name'))->toBe(['Kota Semarang']);

    $this->getJson('http://a.test/wilayah/cari?q=semarang&tingkat=5')->assertUnprocessable();
});

it('ranks the school\'s own regency first', function (): void {
    $codes = static fn (): array => array_column(searchRegions('kota', ['tingkat' => 2]), 'code');

    setHomeRegion('34.71.01.1001');
    expect($codes()[0])->toBe('34.71');

    setHomeRegion('33.74');
    expect($codes()[0])->toBe('33.74');
});

it('gives an empty list for a short query', function (string $query): void {
    expect(searchRegions($query))->toBe([]);
})->with(['', 'be', 'desa ab', 'kec']);

it('limits lookups per visitor', function (): void {
    foreach (range(1, 60) as $ignored) {
        $this->getJson('http://a.test/wilayah/cari?q=berta')->assertOk();
    }

    $this->getJson('http://a.test/wilayah/cari?q=berta')->assertTooManyRequests();
    $this->getJson('http://a.test/sekolah-asal/cari?q=berta')->assertOk();
});

it('limits region lists per visitor', function (): void {
    foreach (range(1, 120) as $ignored) {
        $this->getJson('http://a.test/wilayah/daftar')->assertOk();
    }

    $this->getJson('http://a.test/wilayah/daftar')->assertTooManyRequests();
});

it('is not found when the module is off', function (): void {
    resolve(ModuleManager::class)->disable('referensi');

    $this->getJson('http://a.test/wilayah/daftar')->assertNotFound();
    $this->getJson('http://a.test/wilayah/cari?q=berta')->assertNotFound();
});
