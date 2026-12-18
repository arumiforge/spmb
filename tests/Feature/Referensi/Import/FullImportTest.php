<?php

declare(strict_types=1);

use App\Modules\Referensi\Import\BundledLists;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Referensi\Import\ScratchReference;
use Tests\Unit\Referensi\ListFolder;

it('imports the whole bundled lists with the counts of their manifests', function (): void {
    $scratch = new ScratchReference('reffull');
    $scratch->create();

    try {
        $this->artisan('referensi:import')->assertSuccessful();

        $db = DB::connection('reference_owner');
        $regions = ListFolder::manifest(database_path('reference'), BundledLists::WILAYAH);
        $schools = ListFolder::manifest(database_path('reference'), BundledLists::SCHOOLS);
        $levels = $db->table('regions')->selectRaw('level, count(*) as total')->groupBy('level')->orderBy('level')->pluck('total', 'level')->all();
        $stored = $db->table('schools_reference')->selectRaw('level, count(*) as total')->groupBy('level')->orderBy('level')->pluck('total', 'level')->all();
        $listed = array_sum(array_column($schools['files'], 'schools'));
        // Rows that share an NPSN in the lists are one school.
        $duplicates = $listed - $db->table('schools_reference')->count();

        expect($levels)->toBe([1 => $regions['provinces'], 2 => $regions['regencies'], 3 => $regions['districts'], 4 => $regions['villages']])
            ->and($stored['mi'])->toBe(array_sum(array_column($schools['files'], 'mi')))
            ->and($stored['sd'] + $duplicates)->toBe(array_sum(array_column($schools['files'], 'sd')))
            ->and($duplicates)->toBeLessThanOrEqual(1)
            ->and($db->table('schools_reference')->whereNull('province_code')->count())->toBe(0)
            ->and($db->table('reference_versions')->orderBy('dataset')->pluck('version', 'dataset')->all())
            ->toBe([BundledLists::SCHOOLS => $schools['version'], BundledLists::WILAYAH => $regions['version']]);
    } finally {
        $scratch->drop();
    }
})->group('slow');
