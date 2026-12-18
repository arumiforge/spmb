<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Referensi\Enums\RegionLevel;
use App\Modules\Referensi\Support\SearchName;
use Illuminate\Support\Facades\DB;

/**
 * The small fixed reference set of the test reference database (rewrite plan §9.2): a few real regions (public data)
 * and fictional SD/MI with fictional NPSNs. Loaded once per test run under the database lock (TestEnvironment);
 * upserts, so every worker may call it. Tests must not write the shared reference database: a test that imports
 * uses its own database.
 */
final class ReferenceFixtures
{
    public const string VERSION = 'fixture';

    /** @var list<array{0: string, 1: string}> code, name */
    public const array REGIONS = [
        ['33', 'Jawa Tengah'],
        ['33.04', 'Kabupaten Banjarnegara'],
        ['33.04.01', 'Susukan'],
        ['33.04.01.2001', 'Berta'],
        ['33.04.01.2002', 'Derik'],
        ['33.04.02', 'Purworeja Klampok'],
        ['33.04.02.2001', 'Sirkandi'],
        ['33.74', 'Kota Semarang'],
        ['33.74.01', 'Semarang Tengah'],
        ['33.74.01.1001', 'Miroto'],
        ['33.74.01.1002', 'Brumbungan'],
        ['34', 'Daerah Istimewa Yogyakarta'],
        ['34.71', 'Kota Yogyakarta'],
        ['34.71.01', 'Tegalrejo'],
        ['34.71.01.1001', 'Kricak'],
    ];

    /**
     * Fictional schools: npsn, name, level, status, village code.
     *
     * @var list<array{0: string|null, 1: string, 2: string, 3: string, 4: string}>
     */
    public const array SCHOOLS = [
        ['99000001', 'SD Negeri 1 Berta', 'sd', 'negeri', '33.04.01.2001'],
        ['99000002', 'SD Negeri 2 Berta', 'sd', 'negeri', '33.04.01.2001'],
        ['99000003', 'MI Contoh Derik', 'mi', 'swasta', '33.04.01.2002'],
        ['99000004', 'SD Swasta Pelita Sirkandi', 'sd', 'swasta', '33.04.02.2001'],
        ['99000005', 'SD Negeri Miroto 01', 'sd', 'negeri', '33.74.01.1001'],
        ['99000006', 'MI Contoh Brumbungan', 'mi', 'swasta', '33.74.01.1002'],
        ['99000007', 'SD Negeri Kricak 1', 'sd', 'negeri', '34.71.01.1001'],
        ['99000008', 'MI Contoh Kricak', 'mi', 'swasta', '34.71.01.1001'],
    ];

    public static function load(): void
    {
        $db = DB::connection('reference_owner');
        $names = [];

        foreach (self::REGIONS as [$code, $name]) {
            $names[$code] = $name;
        }

        $db->table('regions')->upsert(array_map(static fn (array $region): array => [
            'code' => $region[0],
            'parent_code' => str_contains($region[0], '.') ? substr($region[0], 0, (int) strrpos($region[0], '.')) : null,
            'level' => RegionLevel::ofCode($region[0])->value,
            'name' => $region[1],
            'search_name' => SearchName::of($region[1]),
            'version' => self::VERSION,
        ], self::REGIONS), ['code'], ['parent_code', 'level', 'name', 'search_name', 'version']);

        $now = now();

        $db->table('schools_reference')->upsert(array_map(static function (array $school) use ($names, $now): array {
            [$npsn, $name, $level, $status, $village] = $school;
            $parts = explode('.', $village);
            $province = $parts[0];
            $regency = $province.'.'.$parts[1];
            $district = $regency.'.'.$parts[2];

            return [
                'npsn' => $npsn,
                'name' => $name,
                'search_name' => SearchName::of($name),
                'level' => $level,
                'status' => $status,
                'province_code' => $province,
                'regency_code' => $regency,
                'district_code' => $district,
                'village_code' => $village,
                'province_name' => $names[$province],
                'regency_name' => $names[$regency],
                'district_name' => $names[$district],
                'village_name' => $names[$village],
                'source' => 'fixture',
                'version' => self::VERSION,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, self::SCHOOLS), ['npsn'], ['name', 'search_name', 'level', 'status', 'province_code', 'regency_code', 'district_code', 'village_code', 'province_name', 'regency_name', 'district_name', 'village_name', 'version']);

        $db->table('reference_versions')->upsert([
            ['dataset' => 'wilayah', 'version' => self::VERSION, 'imported_at' => $now, 'created_at' => $now, 'updated_at' => $now],
            ['dataset' => 'sekolah-sd-mi', 'version' => self::VERSION, 'imported_at' => $now, 'created_at' => $now, 'updated_at' => $now],
        ], ['dataset'], ['version', 'imported_at', 'updated_at']);

        DB::purge('reference_owner');
    }
}
