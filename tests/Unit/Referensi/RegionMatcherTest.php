<?php

declare(strict_types=1);

use App\Modules\Referensi\Import\RegionMatcher;
use App\Modules\Referensi\Import\SchoolImporter;
use Tests\Unit\Referensi\FixtureLists;

function regionMatcher(array $extra = []): RegionMatcher
{
    return new RegionMatcher([...FixtureLists::REGIONS, ...$extra]);
}

/**
 * @return array{province: string|null, regency: string|null, district: string|null, village: string|null}
 */
function codes(?string $province, ?string $regency, ?string $district, ?string $village): array
{
    return ['province' => $province, 'regency' => $regency, 'district' => $district, 'village' => $village];
}

it('matches names written with the usual prefixes', function (?string $province, ?string $regency, ?string $district, ?string $village): void {
    expect(regionMatcher()->match($province, $regency, $district, $village))
        ->toBe(codes('33', '33.04', '33.04.01', '33.04.01.2001'));
})->with([
    'source style' => ['Prov. Jawa Tengah', 'Kab. Banjarnegara', 'Kec. Susukan', 'Desa Berta'],
    'full words' => ['Provinsi Jawa Tengah', 'Kabupaten Banjarnegara', 'Kecamatan Susukan', 'Kelurahan Berta'],
    'no prefixes' => ['jawa tengah', 'BANJARNEGARA', 'susukan', 'berta'],
    'short forms' => ['Jateng', 'Kab Banjarnegara', 'Kec.Susukan', 'Ds. Berta'],
    'extra spaces and notes' => ['  Prov.  Jawa   Tengah ', 'Kab. Banjarnegara (lama)', 'Kec. Susukan, Banjarnegara', 'Desa Berta'],
    'no province' => [null, 'Kab. Banjarnegara', 'Kec. Susukan', 'Desa Berta'],
]);

it('reads the province names of Jakarta and Yogyakarta as the source writes them', function (): void {
    $matcher = regionMatcher();

    expect($matcher->match('Prov. D.K.I. Jakarta', 'Kota Adm. Jakarta Timur', 'Kec. Matraman', 'Pisangan Baru'))
        ->toBe(codes('31', '31.75', '31.75.01', '31.75.01.1001'))
        ->and($matcher->match('Prov. D.I. Yogyakarta', 'Kota Yogyakarta', 'Kec. Tegalrejo', 'Kricak'))
        ->toBe(codes('34', '34.71', '34.71.01', '34.71.01.1001'))
        ->and($matcher->match('DIY', 'Kota Yogyakarta', null, null))
        ->toBe(codes('34', '34.71', null, null));
});

it('matches names written without spaces or with other punctuation', function (): void {
    expect(regionMatcher()->match('Jawa Tengah', 'Kab. Banjarnegara', 'Kec. Purworejaklampok', 'Sirkandi'))
        ->toBe(codes('33', '33.04', '33.04.02', '33.04.02.2001'))
        ->and(regionMatcher()->match('Jawa Tengah', 'Kab. Banjar-Negara', 'Kec. Purworeja Klampok', null))
        ->toBe(codes('33', '33.04', '33.04.02', null));
});

it('tells a city from the regency of the same name', function (): void {
    $matcher = regionMatcher();

    expect($matcher->match('Jawa Tengah', 'Kota Semarang', 'Kec. Semarang Tengah', 'Miroto'))
        ->toBe(codes('33', '33.74', '33.74.01', '33.74.01.1001'))
        ->and($matcher->match('Jawa Tengah', 'Kab. Semarang', 'Kec. Getasan', 'Tajuk'))
        ->toBe(codes('33', '33.22', '33.22.01', '33.22.01.2001'))
        // A bare name is the regency, as in the old matcher.
        ->and($matcher->match('Jawa Tengah', 'Semarang', null, null))
        ->toBe(codes('33', '33.22', null, null))
        // A city written as a regency finds the only region of that name, in the right province only.
        ->and($matcher->match('Jawa Tengah', 'Kab. Yogyakarta', null, null))
        ->toBe(codes('33', null, null, null))
        ->and($matcher->match('DIY', 'Kab. Yogyakarta', null, null))
        ->toBe(codes('34', '34.71', null, null));
});

it('accepts a one-letter typo only where the parent is known', function (): void {
    $matcher = regionMatcher();

    expect($matcher->match('Jawa Tengah', 'Kab. Banjarnegara', 'Kec. Susukan', 'Desa Bertha'))
        ->toBe(codes('33', '33.04', '33.04.01', '33.04.01.2001'))
        ->and($matcher->match(null, null, null, 'Desa Bertha'))
        ->toBe(codes(null, null, null, null));
});

it('leaves a level empty when its name is ambiguous or unknown', function (): void {
    $matcher = regionMatcher([
        ['33.04.01.2099', 'Berta'],
        ['33.22.02', 'Susukan'],
    ]);

    expect($matcher->match('Jawa Tengah', 'Kab. Banjarnegara', 'Kec. Susukan', 'Desa Berta'))
        ->toBe(codes('33', '33.04', '33.04.01', null))
        ->and($matcher->match('Jawa Tengah', null, 'Kec. Susukan', null))
        ->toBe(codes('33', null, null, null))
        ->and($matcher->match('Jawa Tengah', 'Kab. Banjarnegara', 'Kec. Antah', 'Derik'))
        ->toBe(codes('33', '33.04', null, null))
        ->and($matcher->match('Prov. Antah Berantah', 'Kab. Banjarnegara', null, null))
        ->toBe(codes(null, null, null, null));
});

it('finds the parents from a unique child name', function (): void {
    expect(regionMatcher()->match(null, null, 'Kec. Purworeja Klampok', null))
        ->toBe(codes('33', '33.04', '33.04.02', null))
        ->and(regionMatcher()->match(null, null, null, 'Kricak'))
        ->toBe(codes('34', '34.71', '34.71.01', '34.71.01.1001'));
});

it('is empty without regions', function (): void {
    $matcher = new RegionMatcher([]);

    expect($matcher->isEmpty())->toBeTrue()
        ->and($matcher->match('Jawa Tengah', 'Kab. Banjarnegara', 'Kec. Susukan', 'Berta'))->toBe(codes(null, null, null, null))
        ->and(regionMatcher()->isEmpty())->toBeFalse();
});

it('keeps only eight-digit NPSNs', function (mixed $value, ?string $expected): void {
    expect(SchoolImporter::npsn($value))->toBe($expected);
})->with([
    ['99100001', '99100001'],
    [' 99100001 ', '99100001'],
    [99100001, '99100001'],
    ['NP900001', null],
    ['', null],
    [null, null],
    ['9910001', null],
]);

it('builds the same name key however the region names are written', function (): void {
    $key = SchoolImporter::nameKey('SD Negeri Contoh Berta', 'Kec. Susukan', 'Kab. Banjarnegara');

    expect(SchoolImporter::nameKey('SD  NEGERI contoh berta', 'Kecamatan Susukan', 'Kabupaten Banjarnegara'))->toBe($key)
        ->and(SchoolImporter::nameKey('SD Negeri Contoh Berta', 'Susukan', 'Banjarnegara'))->toBe($key)
        ->and(SchoolImporter::nameKey('SD Negeri Contoh Berta', 'Kec. Susukan', 'Kota Banjarnegara'))->not->toBe($key)
        ->and(SchoolImporter::nameKey('SD Negeri Contoh Berta', 'Kec. Derik', 'Kab. Banjarnegara'))->not->toBe($key);
});
