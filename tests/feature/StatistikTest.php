<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Statistik\Libraries\Angka;
use Modules\Statistik\Libraries\StatistikFilter;
use Modules\Statistik\Libraries\StatistikQuery;
use Modules\Statistik\Libraries\StatistikReport;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\PendaftaranFixtures;

/**
 * Statistik (D-111): aggregates (location drill-down, origin schools, income
 * order, cross-tabs, filters), small-count masking, access (Admin Sekolah and
 * the read-only Pimpinan; Panitia and Petugas Tes denied), the React page
 * props, CSV download and the module switch.
 *
 * @internal
 */
final class StatistikTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use PendaftaranFixtures;

    protected $namespace;
    protected $refresh    = true;
    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetVisitor();
        $this->resetServices();
    }

    protected function tearDown(): void
    {
        $this->forgetPendaftaranSettings();
        setting()->forget('Features.disabled');
        // Routes built while a module was off must not leak into the next test class.
        $this->resetServices();
        parent::tearDown();
    }

    /**
     * One registration with its student, from old applicant-style columns (see makeFromApplicantColumns()).
     *
     * @param array<string, mixed> $overrides
     */
    private function applicant(array $overrides = []): void
    {
        $n       = ++$this->sequence;
        $deleted = $overrides['deleted_at'] ?? null;
        unset($overrides['deleted_at']);

        $row = $this->makeFromApplicantColumns($overrides + [
            'full_name'     => 'Calon ' . $n,
            'name_key'      => 'calon ' . $n,
            'birth_date'    => '2015-03-01',
            'registered_at' => '2026-11-10 09:00:00',
        ]);

        if ($deleted !== null) {
            db_connect()->table('registrations')->where('id', $row['id'])->update(['deleted_at' => $deleted]);
        }
    }

    /**
     * @param array<string, string> $get
     */
    private function query(array $get = []): StatistikQuery
    {
        return new StatistikQuery(StatistikFilter::fromQuery($get));
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array<string, int> label => count, in order
     */
    private static function counts(array $rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            $out[$row['label']] = $row['count'];
        }

        return $out;
    }

    /**
     * @param array<string, int> $cells
     *
     * @return array<string, int>
     */
    private static function sorted(array $cells): array
    {
        ksort($cells, SORT_STRING);

        return $cells;
    }

    private function school(string $name, string $district, string $regency, string $level = 'SD', ?string $ownership = 'negeri'): int
    {
        db_connect()->table('ref_sekolah')->insert(['name' => $name, 'level' => $level, 'ownership' => $ownership, 'province' => 'Jawa Tengah', 'regency' => $regency, 'district' => $district]);

        return (int) db_connect()->insertID();
    }

    private function seedPlaces(): void
    {
        foreach ([['Kudus', 'Jati', 'Getas Pejaten'], [' kudus ', 'JATI', 'getas pejaten '], ['Kudus', 'Jati', 'Ploso'], ['Kudus', 'Bae', 'Dersalam'], ['Pati', 'Juwana', 'Bakaran'], ['Pati', 'Juwana', 'Bakaran'], ['Pati', 'Juwana', 'Bakaran'], [null, null, null]] as [$regency, $district, $village]) {
            $this->applicant(['regency' => $regency, 'district' => $district, 'village' => $village]);
        }
    }

    public function testLocationDrillsDownFromRegencyToVillage(): void
    {
        $this->seedPlaces();

        $top = $this->query()->location();
        $this->assertSame('regency', $top['level']);
        $this->assertSame(['Kudus' => 4, 'Pati' => 3, '' => 1], self::counts($top['rows']), 'trimmed and case-insensitive; not filled in last');
        $this->assertSame('t:kudus', $top['rows'][0]['key']);
        $this->assertSame('', $top['rows'][2]['key'], 'an empty place cannot be opened');

        $regency = $this->query(['kab' => 't:kudus'])->location();
        $this->assertSame('district', $regency['level']);
        $this->assertSame('Kudus', $regency['regency']['label']);
        $this->assertSame(['jati' => 3, 'bae' => 1], array_change_key_case(self::counts($regency['rows'])));

        $district = $this->query(['kab' => 't:kudus', 'kec' => $regency['rows'][0]['key']])->location();
        $this->assertSame('village', $district['level']);
        $this->assertSame(['getas pejaten' => 2, 'ploso' => 1], array_change_key_case(self::counts($district['rows'])));

        $unknown = $this->query(['kab' => 't:tidak-ada'])->location();
        $this->assertSame('regency', $unknown['level'], 'a stale drill-down value falls back to the top level');
    }

    public function testLocationUsesRegionCodes(): void
    {
        $this->applicant(['regency' => 'KABUPATEN KUDUS', 'regency_code' => '33.19']);
        $this->applicant(['regency' => 'Kudus', 'regency_code' => '33.19']);
        $this->applicant(['regency' => 'Kudus']);

        $rows = $this->query()->location()['rows'];

        $this->assertSame([2, 1], array_column($rows, 'count'));
        $this->assertSame('33.19', $rows[0]['key']);
        $this->assertSame('t:kudus', $rows[1]['key'], 'rows without a code keep the text grouping');
        $this->assertSame('district', $this->query(['kab' => '33.19'])->location()['level']);
    }

    public function testOriginSchoolsByDistrictRegencyAndSchool(): void
    {
        $jati1 = $this->school('SD Negeri 1 Jati', 'Jati', 'Kab. Kudus');
        $jati2 = $this->school('MI NU Jati', 'Jati', 'Kab. Kudus', 'MI', 'swasta');
        $bae   = $this->school('SD Negeri 1 Bae', 'Bae', 'Kab. Kudus');
        $pati  = $this->school('MI Juwana', 'Juwana', 'Kab. Pati', 'MI', null);

        foreach ([$jati1, $jati1, $jati2, $bae, $pati] as $id) {
            $this->applicant(['previous_school_id' => $id]);
        }

        $this->applicant(['previous_school_name' => 'SD IT Contoh']);
        $this->applicant(['previous_school_name' => ' sd it contoh']);
        $this->applicant();

        $query = $this->query();

        $this->assertSame(['Jati, Kab. Kudus' => 3, 'Bae, Kab. Kudus' => 1, 'Juwana, Kab. Pati' => 1, '' => 1], self::counts(array_filter($query->schools('kecamatan'), static fn (array $r): bool => $r['key'] !== 'lain')));
        $this->assertSame(2, array_column($query->schools('kecamatan'), 'count', 'key')['lain'], 'typed-in schools form one group');
        $this->assertSame([4, 1, 2, 1], array_column($query->schools('kabupaten'), 'count'), 'Kab. Kudus, Kab. Pati, other, not filled in');

        $bySchool = $query->schools('nama');
        $this->assertSame(['SD IT Contoh' => 2, 'SD Negeri 1 Jati' => 2], self::counts(array_slice($bySchool, 0, 2)), 'typed names grouped case-insensitively; ties by name');
        $this->assertSame('lain', $bySchool[0]['note']);
        $this->assertSame('Jati, Kab. Kudus', $bySchool[1]['note']);

        $this->assertSame(['SD' => 3, 'MI' => 2, 'lain' => 2, '' => 1], array_column($query->schoolLevels(), 'count', 'key'));
        $this->assertSame(['negeri' => 3, 'swasta' => 1, 'lain' => 2, '?' => 1, '' => 1], array_column($query->schoolOwnership(), 'count', 'key'));
    }

    public function testIncomeAndOccupationAreNotStored(): void
    {
        // The new schema keeps no income or occupation (D-126): the cards show "not filled in" only.
        $this->applicant();
        $this->applicant();

        $this->assertSame(['' => 2], array_column($this->query()->incomeCounts('father_income'), 'count', 'key'));
        $this->assertSame([''], array_column($this->query()->incomeByWave('mother_income')['income'], 'key'));
    }

    public function testFiltersByYearWaveAndStatus(): void
    {
        $wave  = $this->makeWave();
        $other = $this->makeWave();
        $this->applicant(['wave_id' => $wave]);
        $this->applicant(['wave_id' => $wave, 'status' => 'verified', 'method' => 'offline', 'document_status' => 'complete']);
        $this->applicant(['wave_id' => $other, 'status' => 'cancelled']);
        $this->applicant(['academic_year' => '2026/2027']);
        $this->applicant(['wave_id' => $other, 'deleted_at' => '2026-11-11 10:00:00']);

        $this->assertSame(['total' => 2, 'online' => 1, 'offline' => 1, 'complete' => 1], $this->query()->totals(), 'cancelled, other years and deleted rows left out');
        $this->assertSame(3, $this->query(['status' => 'semua'])->totals()['total']);
        $this->assertSame(1, $this->query(['status' => 'cancelled'])->totals()['total']);
        $this->assertSame(1, $this->query(['status' => 'verified'])->totals()['total']);
        $this->assertSame(2, $this->query(['gelombang' => (string) $wave])->totals()['total']);
        $this->assertSame(0, $this->query(['gelombang' => 'tanpa'])->totals()['total'], 'every registration has a wave');
        $this->assertSame(1, $this->query(['tahun' => '2026/2027'])->totals()['total']);
        $this->assertSame(2, $this->query(['tahun' => '1999/2000', 'gelombang' => '999', 'status' => 'x'])->totals()['total'], 'unknown values fall back to the defaults');
    }

    public function testAgesAndTimeline(): void
    {
        $this->applicant(['birth_date' => '2014-11-11', 'registered_at' => '2026-11-10 08:00:00']);
        $this->applicant(['birth_date' => '2014-11-10', 'registered_at' => '2026-11-10 09:00:00']);
        $this->applicant(['birth_date' => '2009-01-01', 'registered_at' => '2026-11-13 09:00:00']);

        $this->assertSame([11 => 1, 12 => 1, 17 => 1], $this->query()->ages());

        $days = $this->query()->timeline('hari');
        $this->assertSame(['2026-11-10', '2026-11-11', '2026-11-12', '2026-11-13'], array_column($days, 'date'));
        $this->assertSame([2, 0, 0, 1], array_column($days, 'count'));
        $this->assertSame([['date' => '2026-11-09', 'count' => 3]], $this->query()->timeline('minggu'), 'weeks start on Monday');

        $report = new StatistikReport(StatistikFilter::fromQuery([]), $this->query(), site_url('admin/statistik'));
        $ages   = $report->section('murid')['cards'][2];
        $this->assertSame(['Di bawah 11 tahun' => 0, '11 tahun' => 1, '12 tahun' => 1, '13 tahun' => 0, '14 tahun' => 0, '15 tahun atau lebih' => 1], self::counts($ages['rows']));
    }

    public function testSmallCountsAreHidden(): void
    {
        $this->assertSame('0', Angka::show(0));
        $this->assertSame('< 3', Angka::show(1));
        $this->assertSame('< 3', Angka::show(2));
        $this->assertSame('3', Angka::show(3));
        $this->assertSame('1.250', Angka::show(1250));
        $this->assertSame('', Angka::percent(2, 10));
        $this->assertSame('30%', Angka::percent(3, 10));
        $this->assertSame('2,5%', Angka::percent(3, 120));

        foreach (['L', 'L', 'L', 'L', 'P', 'P'] as $gender) {
            $this->applicant(['gender' => $gender]);
        }

        $this->assertInertia($this->actingAs($this->makeUser('admin'))->get('admin/statistik'), 'Statistik/Index', function (array $props): void {
            $cards  = array_merge(...array_column($props['sections'], 'cards'));
            $gender = array_values(array_filter($cards, static fn (array $c): bool => $c['id'] === 'jenis-kelamin'))[0];
            $rows   = array_column($gender['rows'], null, 'label');

            $this->assertSame(['value' => null, 'text' => '< 3'], ['value' => $rows['Perempuan']['value'], 'text' => $rows['Perempuan']['text']], 'the exact small number is not sent');
            $this->assertSame('', $rows['Perempuan']['percent']);
            $this->assertSame(4, $rows['Laki-laki']['value']);
            $this->assertSame('67%', $rows['Laki-laki']['percent']);

            foreach ($cards as $card) {
                foreach ([...$card['rows'], ...$card['chartRows']] as $row) {
                    $this->assertFalse(is_int($row['value']) && $row['value'] > 0 && $row['value'] < 3, 'no count of 1 or 2 in ' . $card['id']);
                }

                foreach ($card['groups'] ?? [] as $group) {
                    foreach ($group['cells'] as $cell) {
                        $this->assertFalse(is_int($cell['value']) && $cell['value'] > 0 && $cell['value'] < 3, 'no small cell in ' . $card['id']);
                    }
                }

                $this->assertNotSame('', $card['summary'], 'every chart has a text alternative');
            }

            $this->assertStringNotContainsString('Calon 1', json_encode($props, JSON_THROW_ON_ERROR), 'no names on the page');
        });
    }

    public function testAccessByPermission(): void
    {
        $this->get('admin/statistik')->assertRedirectTo(site_url('masuk'));

        foreach (['panitia', 'petugas_tes'] as $group) {
            $user = $this->makeUser($group);
            $this->actingAs($user)->get('admin/statistik')->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->get('admin/statistik/unduh/asal')->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        $this->seedPlaces();
        $page = $this->assertInertia($this->actingAs($this->makeUser('admin'))->get('admin/statistik?kab=t%3Akudus'), 'Statistik/Index', function (array $props): void {
            $this->assertSame('Statistik pendaftar', $props['title']);
            $this->assertSame(['Asal calon murid', 'Orang tua dan wali', 'Calon murid', 'Pendaftaran', 'Perbandingan'], array_column($props['sections'], 'title'));
            $this->assertSame(['kab' => 't:kudus'], $props['filter']['keep'], 'the drill-down stays when the filters change');
            $this->assertSame(site_url('admin/statistik/unduh/asal') . '?kab=t%3Akudus', $props['sections'][0]['download'], 'the download keeps the view');

            $location = $props['sections'][0]['cards'][0];
            $this->assertSame('tempat-tinggal', $location['id']);
            $this->assertSame('Semua kabupaten/kota', $location['trail'][0]['label']);
            $this->assertStringStartsWith(site_url('admin/statistik') . '?kab=t%3Akudus&kec=', (string) $location['rows'][0]['url'], 'districts link to their villages');
            $this->assertContains('Penghasilan per kecamatan', array_column($props['sections'][4]['cards'], 'title'));
            $this->assertSame('Unduh CSV', $props['t']['Statistik']['download']);
            $this->assertSame(['Jumlah pendaftar', 'Daftar online', 'Daftar di sekolah', 'Berkas lengkap'], array_column($props['tiles'], 'label'));
        });
        $this->assertSame('Laporan', $page['props']['breadcrumbs'][1]['label']);
    }

    public function testPimpinanReadsAndDownloads(): void
    {
        $this->seedPlaces();
        $pimpinan = $this->makeUser('pimpinan');

        $this->assertInertia($this->actingAs($pimpinan)->get('admin/statistik'), 'Statistik/Index', function (array $props): void {
            $this->assertCount(5, $props['sections']);
            $this->assertNotNull($props['sections'][0]['download']);
            $this->assertContains('laporan.export', $props['can']);
            $this->assertNotContains('pengaturan.sekolah', $props['can']);
        });

        $csv = $this->actingAs($pimpinan)->get('admin/statistik/unduh/murid');
        $csv->assertOK();
        $this->assertStringStartsWith('text/csv', $csv->response()->getHeaderLine('Content-Type'));
    }

    public function testNoDownloadsWithoutExport(): void
    {
        $this->seedPlaces();
        // Laporan.view alone, given per user (no role has it without laporan.export today).
        $user = $this->makeUser('bendahara');
        $user->addPermission('laporan.view');

        $this->assertInertia($this->actingAs($user)->get('admin/statistik'), 'Statistik/Index', function (array $props): void {
            $this->assertSame([null], array_values(array_unique(array_column($props['sections'], 'download'))));
        });
        $this->actingAs($user)->get('admin/statistik/unduh/asal')->assertRedirectTo(site_url('admin/akses-ditolak'));
    }

    public function testEmptyYearShowsTheEmptyState(): void
    {
        $this->assertInertia($this->actingAs($this->makeUser('admin'))->get('admin/statistik'), 'Statistik/Index', function (array $props): void {
            $this->assertSame([], $props['sections']);
            $this->assertSame('0', $props['tiles'][0]['value']['text']);
            $this->assertFalse($props['filter']['filtered']);
            $this->assertSame('Belum ada pendaftar', $props['t']['Statistik']['emptyTitle']);
        });
    }

    public function testCsvDownload(): void
    {
        $this->seedPlaces();
        $admin = $this->makeUser('admin');

        $result = $this->actingAs($admin)->get('admin/statistik/unduh/asal?kab=t%3Akudus');
        $result->assertOK();
        $this->assertStringStartsWith('text/csv', $result->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('attachment; filename="statistik-asal-', $result->response()->getHeaderLine('Content-Disposition'));

        $csv = (string) $result->response()->getBody();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Tempat tinggal', $csv);
        $this->assertStringContainsString('Kecamatan,Jumlah,Persen', $csv);
        $this->assertMatchesRegularExpression('/^jati,3,75%$/mi', $csv);
        $this->assertStringContainsString('Bae,"< 3",', $csv, 'small counts stay hidden in the file');
        $this->assertStringNotContainsString('Calon 1', $csv);

        foreach (StatistikReport::SECTIONS as $section) {
            $this->actingAs($admin)->get('admin/statistik/unduh/' . $section)->assertOK();
        }

        $this->actingAs($admin)->get('admin/statistik/unduh/lain')->assertStatus(404);
    }

    public function testHiddenWhileTheModuleIsOff(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->get('admin')->assertSee('admin/statistik');

        foreach (['Statistik', 'Pendaftaran'] as $module) {
            setting('Features.disabled', [$module]);
            $this->resetServices();
            $this->actingAs($admin)->get('admin/statistik')->assertStatus(404);
            $this->actingAs($admin)->get('admin')->assertDontSee('admin/statistik');
        }
    }
}
