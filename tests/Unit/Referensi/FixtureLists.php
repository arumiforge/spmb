<?php

declare(strict_types=1);

namespace Tests\Unit\Referensi;

/**
 * The small lists in `tests/Fixtures/referensi`: real region names and codes (a part of the bundled list) and fictional
 * schools with NPSNs from the test range 99xxxxxx. Rewrite the folder with {@see self::write()} after a change here.
 */
final class FixtureLists
{
    public const string REGION_VERSION = '2026-01-01';

    public const string SCHOOL_VERSION = '2026-01-02';

    /** @var list<array{0: string, 1: string}> */
    public const array REGIONS = [
        ['31', 'Daerah Khusus Ibukota Jakarta'],
        ['31.75', 'Kota Administrasi Jakarta Timur'],
        ['31.75.01', 'Matraman'],
        ['31.75.01.1001', 'Pisangan Baru'],
        ['31.75.01.1002', 'Utan Kayu Utara'],
        ['33', 'Jawa Tengah'],
        ['33.04', 'Kabupaten Banjarnegara'],
        ['33.04.01', 'Susukan'],
        ['33.04.01.2001', 'Berta'],
        ['33.04.01.2002', 'Derik'],
        ['33.04.02', 'Purworeja Klampok'],
        ['33.04.02.2001', 'Sirkandi'],
        ['33.22', 'Kabupaten Semarang'],
        ['33.22.01', 'Getasan'],
        ['33.22.01.2001', 'Tajuk'],
        ['33.74', 'Kota Semarang'],
        ['33.74.01', 'Semarang Tengah'],
        ['33.74.01.1001', 'Miroto'],
        ['34', 'Daerah Istimewa Yogyakarta'],
        ['34.71', 'Kota Yogyakarta'],
        ['34.71.01', 'Tegalrejo'],
        ['34.71.01.1001', 'Kricak'],
    ];

    /**
     * Rows as the source writes them. One school without an NPSN (an `NP…` number), one listed twice, one in a village
     * that is not in the region list.
     *
     * @var array<string, list<array<string, string>>>
     */
    public const array SCHOOLS = [
        'jawa-tengah' => [
            self::BERTA,
            ['npsn' => 'NP900001', 'nama' => 'MI Contoh Darul Ilmi', 'bentuk_pendidikan' => 'MI', 'status_sekolah' => 'SWASTA', 'desa' => 'Desa Sirkandi', 'kecamatan' => 'Kec. Purworeja Klampok', 'kabupaten' => 'Kab. Banjarnegara', 'provinsi' => 'Prov. Jawa Tengah'],
            ['npsn' => '99100003', 'nama' => 'SD Negeri Contoh Tajuk', 'bentuk_pendidikan' => 'SD', 'status_sekolah' => 'NEGERI', 'desa' => 'Tajuk', 'kecamatan' => 'Kec. Getasan', 'kabupaten' => 'Kab. Semarang', 'provinsi' => 'Prov. Jawa Tengah'],
            ['npsn' => '99100004', 'nama' => 'SD Contoh Miroto', 'bentuk_pendidikan' => 'SD', 'status_sekolah' => 'SWASTA', 'desa' => 'Miroto', 'kecamatan' => 'Kec. Semarang Tengah', 'kabupaten' => 'Kota Semarang', 'provinsi' => 'Prov. Jawa Tengah'],
            ['npsn' => '99100005', 'nama' => 'SD Contoh Tanpa Desa', 'bentuk_pendidikan' => 'SD', 'status_sekolah' => 'SWASTA', 'desa' => 'Desa Antah Berantah', 'kecamatan' => 'Kec. Susukan', 'kabupaten' => 'Kab. Banjarnegara', 'provinsi' => 'Prov. Jawa Tengah'],
            ['npsn' => '99100006', 'nama' => 'MI Contoh Ganda', 'bentuk_pendidikan' => 'MI', 'status_sekolah' => 'SWASTA', 'desa' => 'Derik', 'kecamatan' => 'Kec. Susukan', 'kabupaten' => 'Kab. Banjarnegara', 'provinsi' => 'Prov. Jawa Tengah'],
            ['npsn' => '99100006', 'nama' => 'MI Contoh Ganda', 'bentuk_pendidikan' => 'MI', 'status_sekolah' => 'SWASTA', 'desa' => 'Derik', 'kecamatan' => 'Kec. Susukan', 'kabupaten' => 'Kab. Banjarnegara', 'provinsi' => 'Prov. Jawa Tengah'],
        ],
        'dki-jakarta' => [
            ['npsn' => '99200001', 'nama' => 'SD Contoh Matraman', 'bentuk_pendidikan' => 'SD', 'status_sekolah' => 'NEGERI', 'desa' => 'Pisangan Baru', 'kecamatan' => 'Kec. Matraman', 'kabupaten' => 'Kota Adm. Jakarta Timur', 'provinsi' => 'Prov. D.K.I. Jakarta'],
        ],
        'di-yogyakarta' => [
            ['npsn' => '99300001', 'nama' => 'MI Contoh Kricak', 'bentuk_pendidikan' => 'MI', 'status_sekolah' => 'SWASTA', 'desa' => 'Kricak', 'kecamatan' => 'Kec. Tegalrejo', 'kabupaten' => 'Kota Yogyakarta', 'provinsi' => 'Prov. D.I. Yogyakarta'],
        ],
    ];

    /** @var array<string, string> */
    public const array BERTA = ['npsn' => '99100001', 'nama' => 'SD Negeri Contoh Berta', 'bentuk_pendidikan' => 'SD', 'status_sekolah' => 'NEGERI', 'desa' => 'Desa Berta', 'kecamatan' => 'Kec. Susukan', 'kabupaten' => 'Kab. Banjarnegara', 'provinsi' => 'Prov. Jawa Tengah'];

    public static function write(string $path): void
    {
        ListFolder::writeRegions($path, self::REGION_VERSION, self::REGIONS);
        ListFolder::writeSchools($path, self::SCHOOL_VERSION, self::SCHOOLS);
    }
}
