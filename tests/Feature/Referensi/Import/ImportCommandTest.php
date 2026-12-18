<?php

declare(strict_types=1);

use App\Modules\Referensi\Import\ReferenceImport;
use App\Platform\Audit\AuditEvent;
use App\Platform\Audit\Contracts\AuditActorType;
use App\Platform\Audit\Models\CentralAuditLog;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Feature\Referensi\Import\ScratchReference;
use Tests\Unit\Referensi\FixtureLists;
use Tests\Unit\Referensi\ListFolder;

beforeEach(function (): void {
    $this->scratch = new ScratchReference;
    $this->scratch->create();
    $this->path = ListFolder::copyOfFixtures();
});

afterEach(function (): void {
    ListFolder::remove($this->path);
    $this->scratch->drop();
});

function owner(): Connection
{
    return DB::connection('reference_owner');
}

/**
 * @return array<string, mixed>
 */
function storedSchool(string $name): array
{
    return (array) owner()->table('schools_reference')->where('name', $name)->sole();
}

/**
 * @return Collection<int, CentralAuditLog>
 */
function importAudits(): Collection
{
    return CentralAuditLog::query()->where('auditable_type', ReferenceImport::AUDITABLE_TYPE)->orderBy('id')->get();
}

it('imports the regions and the schools from the lists', function (): void {
    $this->artisan('referensi:import', ['--path' => $this->path])
        ->expectsOutputToContain('wilayah 2026-01-01: 22 inserted, 0 updated.')
        ->expectsOutputToContain('sekolah-sd-mi 2026-01-02: 8 inserted, 0 updated, 0 skipped, 1 duplicates, 1 unmatched.')
        ->assertSuccessful();

    $levels = owner()->table('regions')->selectRaw('level, count(*) as total')->groupBy('level')->orderBy('level')->pluck('total', 'level')->all();
    $kricak = (array) owner()->table('regions')->where('code', '34.71.01.1001')->sole();

    expect($levels)->toBe([1 => 3, 2 => 5, 3 => 6, 4 => 8])
        ->and($kricak)->toMatchArray(['parent_code' => '34.71.01', 'level' => 4, 'name' => 'Kricak', 'search_name' => 'kricak', 'version' => '2026-01-01'])
        ->and(owner()->table('reference_versions')->orderBy('dataset')->pluck('version', 'dataset')->all())
        ->toBe(['sekolah-sd-mi' => '2026-01-02', 'wilayah' => '2026-01-01'])
        ->and(owner()->table('schools_reference')->count())->toBe(8)
        ->and(owner()->table('schools_reference')->where('source', 'bundled')->where('version', '2026-01-02')->where('is_active', true)->count())->toBe(8);

    expect(storedSchool('SD Negeri Contoh Berta'))->toMatchArray([
        'npsn' => '99100001', 'level' => 'sd', 'status' => 'negeri', 'search_name' => 'sd negeri contoh berta',
        'province_code' => '33', 'regency_code' => '33.04', 'district_code' => '33.04.01', 'village_code' => '33.04.01.2001',
        'province_name' => 'Prov. Jawa Tengah', 'regency_name' => 'Kab. Banjarnegara', 'district_name' => 'Kec. Susukan', 'village_name' => 'Desa Berta',
    ])
        ->and(storedSchool('MI Contoh Darul Ilmi'))->toMatchArray(['npsn' => null, 'level' => 'mi', 'status' => 'swasta', 'village_code' => '33.04.02.2001'])
        ->and(storedSchool('SD Negeri Contoh Tajuk')['village_code'])->toBe('33.22.01.2001')
        ->and(storedSchool('SD Contoh Miroto')['village_code'])->toBe('33.74.01.1001')
        ->and(storedSchool('SD Contoh Tanpa Desa'))->toMatchArray(['district_code' => '33.04.01', 'village_code' => null, 'village_name' => 'Desa Antah Berantah'])
        ->and(storedSchool('MI Contoh Ganda')['npsn'])->toBe('99100006')
        ->and(storedSchool('SD Contoh Matraman')['village_code'])->toBe('31.75.01.1001')
        ->and(storedSchool('MI Contoh Kricak')['village_code'])->toBe('34.71.01.1001');

    $audits = importAudits();

    expect($audits)->toHaveCount(1)
        ->and($audits[0]->event)->toBe(AuditEvent::Imported)
        ->and($audits[0]->auditable_id)->toBe('wilayah,sekolah-sd-mi')
        ->and($audits[0]->actor_type)->toBe(AuditActorType::Console)
        ->and($audits[0]->actor_name)->toBe('referensi:import')
        ->and($audits[0]->old_values)->toBe(['wilayah' => ['version' => null], 'sekolah-sd-mi' => ['version' => null]])
        ->and($audits[0]->new_values['wilayah'])->toHaveCount(3)->toMatchArray(['version' => '2026-01-01', 'inserted' => 22, 'updated' => 0])
        ->and($audits[0]->new_values['sekolah-sd-mi'])->toMatchArray(['version' => '2026-01-02', 'inserted' => 8, 'duplicates' => 1]);
});

it('skips a version that is already loaded unless forced', function (): void {
    $this->artisan('referensi:import', ['--path' => $this->path])->assertSuccessful();
    owner()->table('schools_reference')->where('name', 'SD Contoh Miroto')->update(['name' => 'SD Contoh Miroto Lama']);

    $this->artisan('referensi:import', ['--path' => $this->path])
        ->expectsOutputToContain('wilayah: version 2026-01-01 is already loaded (use --force to load it again).')
        ->expectsOutputToContain('sekolah-sd-mi: version 2026-01-02 is already loaded (use --force to load it again).')
        ->assertSuccessful();

    expect(importAudits())->toHaveCount(1)
        ->and(owner()->table('schools_reference')->where('name', 'SD Contoh Miroto Lama')->exists())->toBeTrue();

    $this->artisan('referensi:import', ['--path' => $this->path, '--force' => true, '--only' => 'sekolah-sd-mi'])
        ->expectsOutputToContain('sekolah-sd-mi 2026-01-02: 0 inserted, 8 updated')
        ->assertSuccessful();

    expect(importAudits())->toHaveCount(2)
        ->and(importAudits()[1]->auditable_id)->toBe('sekolah-sd-mi')
        ->and(owner()->table('schools_reference')->count())->toBe(8)
        ->and(storedSchool('SD Contoh Miroto')['npsn'])->toBe('99100004');
});

it('imports one list with --only', function (): void {
    $this->artisan('referensi:import', ['--path' => $this->path, '--only' => 'wilayah'])->assertSuccessful();

    expect(owner()->table('regions')->count())->toBe(22)
        ->and(owner()->table('schools_reference')->count())->toBe(0)
        ->and(owner()->table('reference_versions')->pluck('dataset')->all())->toBe(['wilayah']);
});

it('updates schools by NPSN or by name and never wipes stored values', function (): void {
    $this->artisan('referensi:import', ['--path' => $this->path])->assertSuccessful();

    $ids = owner()->table('schools_reference')->pluck('id', 'name')->all();
    owner()->table('schools_reference')->where('name', 'SD Negeri Contoh Tajuk')->update(['is_active' => false]);

    [$berta, $darulIlmi, $tajuk] = FixtureLists::SCHOOLS['jawa-tengah'];
    ListFolder::writeSchools($this->path, '2026-02-01', [
        'jawa-tengah' => [
            // Same NPSN, new name and status.
            [...$berta, 'nama' => 'SD Negeri Contoh Berta Satu', 'status_sekolah' => 'SWASTA'],
            // Still no NPSN, found by name; empty cells keep what is stored.
            [...$darulIlmi, 'desa' => '', 'status_sekolah' => ''],
            // Inactive school, listed again.
            $tajuk,
            // A new school.
            ['npsn' => '99100007', 'nama' => 'SD Contoh Derik', 'bentuk_pendidikan' => 'SD', 'status_sekolah' => 'NEGERI', 'desa' => 'Derik', 'kecamatan' => 'Kec. Susukan', 'kabupaten' => 'Kab. Banjarnegara', 'provinsi' => 'Prov. Jawa Tengah'],
        ],
    ]);

    $this->artisan('referensi:import', ['--path' => $this->path, '--only' => 'sekolah-sd-mi'])->assertSuccessful();

    expect(owner()->table('schools_reference')->count())->toBe(9)
        ->and(storedSchool('SD Negeri Contoh Berta Satu'))->toMatchArray(['id' => $ids['SD Negeri Contoh Berta'], 'npsn' => '99100001', 'status' => 'swasta', 'version' => '2026-02-01'])
        ->and(storedSchool('MI Contoh Darul Ilmi'))->toMatchArray([
            'id' => $ids['MI Contoh Darul Ilmi'], 'npsn' => null, 'status' => 'swasta',
            'village_code' => '33.04.02.2001', 'village_name' => 'Desa Sirkandi', 'version' => '2026-02-01',
        ])
        ->and(storedSchool('SD Negeri Contoh Tajuk'))->toMatchArray(['id' => $ids['SD Negeri Contoh Tajuk'], 'is_active' => false, 'version' => '2026-02-01'])
        ->and(storedSchool('SD Contoh Derik'))->toMatchArray(['npsn' => '99100007', 'village_code' => '33.04.01.2002'])
        // Schools missing from the new list stay as they were.
        ->and(storedSchool('SD Contoh Matraman'))->toMatchArray(['id' => $ids['SD Contoh Matraman'], 'version' => '2026-01-02'])
        ->and(storedSchool('SD Contoh Miroto'))->toMatchArray(['id' => $ids['SD Contoh Miroto'], 'npsn' => '99100004']);
});

it('gives a school without NPSN the number it gets later', function (): void {
    $this->artisan('referensi:import', ['--path' => $this->path])->assertSuccessful();
    $id = storedSchool('MI Contoh Darul Ilmi')['id'];

    ListFolder::writeSchools($this->path, '2026-02-01', [
        'jawa-tengah' => [[...FixtureLists::SCHOOLS['jawa-tengah'][1], 'npsn' => '99100002']],
    ]);

    $this->artisan('referensi:import', ['--path' => $this->path, '--only' => 'sekolah-sd-mi'])->assertSuccessful();

    expect(storedSchool('MI Contoh Darul Ilmi'))->toMatchArray(['id' => $id, 'npsn' => '99100002'])
        ->and(owner()->table('schools_reference')->count())->toBe(8);
});

it('refuses a list that does not match its manifest and writes nothing', function (): void {
    ListFolder::writeList("{$this->path}/wilayah/wilayah.json.gz", array_slice(FixtureLists::REGIONS, 1));

    $this->artisan('referensi:import', ['--path' => $this->path])
        ->expectsOutputToContain('The bundled list [wilayah] cannot be imported: the checksum of wilayah.json.gz does not match the manifest.')
        ->assertFailed();

    expect(owner()->table('regions')->count())->toBe(0)
        ->and(owner()->table('schools_reference')->count())->toBe(0)
        ->and(owner()->table('reference_versions')->count())->toBe(0)
        ->and(importAudits())->toHaveCount(0);
});

it('logs the lists loaded before a later list is refused', function (): void {
    File::delete("{$this->path}/sekolah-sd-mi/dki-jakarta.json.gz");

    $this->artisan('referensi:import', ['--path' => $this->path])
        ->expectsOutputToContain('the file dki-jakarta.json.gz is missing.')
        ->assertFailed();

    expect(owner()->table('regions')->count())->toBe(22)
        ->and(owner()->table('schools_reference')->count())->toBe(0)
        ->and(importAudits())->toHaveCount(1)
        ->and(importAudits()[0]->auditable_id)->toBe('wilayah');
});

it('refuses an unknown list or folder', function (): void {
    $this->artisan('referensi:import', ['--path' => $this->path, '--only' => 'sekolah-smp'])
        ->expectsOutputToContain('Unknown list [sekolah-smp]: use wilayah or sekolah-sd-mi.')
        ->assertFailed();

    $this->artisan('referensi:import', ['--path' => $this->path.'/missing'])
        ->expectsOutputToContain('does not exist.')
        ->assertFailed();
});
