<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Panduan\Libraries\GuideBuilder;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Data Daftar Ulang (overhaul stage 15, D-160): who may open the list and its Excel download, only eligible
 * children of the chosen year, filters and search, counts per re-registration status, the workspace link for
 * users who process re-registration, and an export without any economic data (D-126).
 *
 * @internal
 */
final class DaftarUlangDataTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh        = true;
    private int $announcement = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();
    }

    protected function tearDown(): void
    {
        $this->fresh();
        parent::tearDown();
    }

    private function fresh(): void
    {
        $_SESSION = [];
        Services::resetSingle('auth');
    }

    private function staff(string $group): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        return $user;
    }

    /**
     * A result announcement of the current year, visible since an hour ago unless overridden.
     *
     * @param array<string, mixed> $overrides
     */
    private function resultAnnouncement(array $overrides = []): int
    {
        $this->announcement++;

        return (int) model(AnnouncementModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-daftar-ulang-' . $this->announcement,
            'title'            => 'Hasil Seleksi ' . $this->announcement,
            'body'             => 'Isi pengumuman.',
            'status'           => 'published',
            'publish_at'       => Time::now()->subHours(1)->toDateTimeString(),
        ]);
    }

    /**
     * A registration with an admission result attached to the announcement.
     *
     * @param array<string, mixed> $registration
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>
     */
    private function accepted(int $announcementId, array $registration = [], array $result = []): array
    {
        $row = $this->makeRegistration($registration);
        model(AdmissionResultModel::class, false)->insert($result + [
            'registration_id' => $row['id'],
            'outcome'         => 'diterima',
            'class_type_id'   => $this->regularClassId(),
            'status'          => 'published',
            'announcement_id' => $announcementId,
        ]);

        return $row;
    }

    /**
     * @return array<string, mixed>
     */
    private function setUpChildren(): array
    {
        $shown  = $this->resultAnnouncement();
        $hidden = $this->resultAnnouncement(['status' => 'approved', 'publish_at' => Time::now()->addDays(2)->toDateTimeString()]);
        $wave2  = $this->makeWave(['name' => 'Gelombang Dua']);
        $tahfiz = $this->makeClassType(2, 'Kelas Tahfiz');

        $budi  = $this->accepted($shown, ['full_name' => 'Budi Santoso', 'name_key' => 'budi santoso']);
        $citra = $this->accepted($shown, ['full_name' => 'Citra Lestari', 'name_key' => 'citra lestari', 'wave_id' => $wave2], ['class_type_id' => $tahfiz]);
        $dewi  = $this->accepted($shown, ['full_name' => 'Dewi Anggraini', 'name_key' => 'dewi anggraini']);

        // Not eligible: a reserve, a cancelled registration, a result the parents cannot see yet, no result.
        $reserve   = $this->accepted($shown, ['full_name' => 'Eko Cadangan'], ['outcome' => 'cadangan', 'class_type_id' => null]);
        $cancelled = $this->accepted($shown, ['full_name' => 'Fajar Batal', 'status' => 'cancelled']);
        $early     = $this->accepted($hidden, ['full_name' => 'Gita Belum Diumumkan']);
        $none      = $this->makeRegistration(['full_name' => 'Hana Tanpa Hasil']);

        $db = db_connect();
        $db->table('registrations')->where('id', $citra['id'])->update(['reregistration_status' => 'sudah', 'interview_status' => 'selesai', 'administration_status' => 'lengkap']);
        $db->table('registrations')->where('id', $dewi['id'])->update(['reregistration_status' => 'dalam_proses', 'interview_status' => 'dalam_proses']);

        $admin = $this->staff('admin');
        $db->table('reregistrations')->insert(['registration_id' => $citra['id'], 'status' => 'sudah', 'confirmed_at' => '2027-03-02 09:15:00', 'confirmed_by' => $admin->id, 'proof_number' => 'DU-2027-0001']);
        $db->table('reregistrations')->insert(['registration_id' => $dewi['id'], 'status' => 'dalam_proses', 'started_at' => '2027-03-02 10:00:00']);

        return [
            'admin' => $admin, 'wave2' => $wave2, 'tahfiz' => $tahfiz,
            'budi'  => (int) $budi['id'], 'citra' => (int) $citra['id'], 'dewi' => (int) $dewi['id'],
            'out'   => array_map(static fn (array $r): int => (int) $r['id'], [$reserve, $cancelled, $early, $none]),
        ];
    }

    public function testRolesAndGuests(): void
    {
        foreach (['admin/daftar-ulang/data', 'admin/daftar-ulang/data/unduh'] as $url) {
            $this->fresh();
            $this->get($url)->assertRedirectTo(site_url('masuk'));

            foreach (['petugas_tes', 'bendahara', 'petugas_perlengkapan'] as $group) {
                $this->fresh();
                $this->actingAs($this->staff($group))->get($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }

            foreach (['admin', 'panitia', 'pimpinan', 'superadmin'] as $group) {
                $this->fresh();
                $this->actingAs($this->staff($group))->get($url)->assertOK();
            }
        }
    }

    public function testListShowsOnlyEligibleChildrenWithCountsAndLinks(): void
    {
        $data = $this->setUpChildren();

        $result = $this->actingAs($data['admin'])->get('admin/daftar-ulang/data');
        $this->assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));
        $this->assertStringContainsString('private', $result->response()->getHeaderLine('Cache-Control'));

        $this->assertInertia($result, 'DaftarUlang/Data', function (array $props) use ($data): void {
            $rows = array_column($props['reregistrations']['data'], null, 'id');
            $ids  = array_keys($rows);
            sort($ids);
            $this->assertSame([$data['budi'], $data['citra'], $data['dewi']], $ids);

            foreach ($data['out'] as $id) {
                $this->assertArrayNotHasKey($id, $rows);
            }

            $citra = $rows[$data['citra']];
            $this->assertSame('Kelas Tahfiz', $citra['className'], 'the class accepted into');
            $this->assertSame('Gelombang Dua', $citra['waveName']);
            $this->assertSame('sudah', $citra['status']);
            $this->assertSame('lengkap', $citra['administrationStatus']);
            $this->assertSame('selesai', $citra['interviewStatus']);
            $this->assertSame('belum_bayar', $citra['paymentStatus']);
            $this->assertSame('belum', $citra['equipmentStatus']);
            $this->assertSame('2 Maret 2027, 09.15 WIB', $citra['confirmedAt']);
            $this->assertSame('DU-2027-0001', $citra['proofNumber']);
            $this->assertSame(site_url('admin/daftar-ulang/' . $data['citra']), $citra['url']);

            // No re-registration row yet: the status comes from the registration (default "belum").
            $this->assertSame('belum', $rows[$data['budi']]['status']);
            $this->assertNull($rows[$data['budi']]['confirmedAt']);
            $this->assertNull($rows[$data['budi']]['proofNumber']);

            $this->assertSame(3, $props['counts']['total']);
            $this->assertSame(1, $props['counts']['interviewDone']);
            $this->assertSame(
                ['belum' => 1, 'dalam_proses' => 1, 'sudah' => 1, 'mengundurkan_diri' => 0, 'batal' => 0],
                array_column($props['counts']['statuses'], 'count', 'value'),
            );
            $this->assertStringContainsString('filter%5Bstatus%5D=sudah', $props['counts']['statuses'][2]['url']);

            $this->assertSame(site_url('admin/daftar-ulang/data/unduh'), $props['links']['export']);
            $this->assertSame(site_url('admin/daftar-ulang'), $props['links']['lookup']);
            $this->assertSame('Data Daftar Ulang', $props['breadcrumbs'][2]['label']);
            $this->assertSame('Sudah daftar ulang', $props['t']['Status']['reregistration']['sudah']);
        });
    }

    public function testPimpinanReadsWithoutWorkspaceLinks(): void
    {
        $data = $this->setUpChildren();

        $this->assertInertia($this->actingAs($this->staff('pimpinan'))->get('admin/daftar-ulang/data'), 'DaftarUlang/Data', function (array $props): void {
            $this->assertCount(3, $props['reregistrations']['data']);
            $this->assertSame([null], array_values(array_unique(array_column($props['reregistrations']['data'], 'url'))));
            $this->assertNull($props['links']['lookup']);
            $this->assertArrayNotHasKey('url', $props['breadcrumbs'][1]);
        });
        unset($data);
    }

    public function testFiltersAndSearch(): void
    {
        $data     = $this->setUpChildren();
        $filtered = [
            'filter[gelombang]=' . $data['wave2']      => [$data['citra']],
            'filter[kelas]=' . $data['tahfiz']         => [$data['citra']],
            'filter[kelas]=' . $this->regularClassId() => [$data['budi'], $data['dewi']],
            'filter[status]=belum'                     => [$data['budi']],
            'filter[status]=dalam_proses'              => [$data['dewi']],
            'filter[berkas]=lengkap'                   => [$data['citra']],
            'filter[berkas]=belum_lengkap'             => [$data['budi'], $data['dewi']],
            'filter[wawancara]=selesai'                => [$data['citra']],
            'filter[wawancara]=belum'                  => [$data['budi']],
            'q=lestari'                                => [$data['citra']],
            'q=Gita'                                   => [],
            'filter[status]=tidak-ada'                 => [$data['budi'], $data['citra'], $data['dewi']],
        ];

        foreach ($filtered as $query => $expected) {
            $this->assertInertia($this->actingAs($data['admin'])->get('admin/daftar-ulang/data?' . $query), 'DaftarUlang/Data', function (array $props) use ($expected, $query): void {
                $ids = array_column($props['reregistrations']['data'], 'id');
                sort($ids);
                $this->assertSame($expected, $ids, $query);
                $this->assertSame(3, $props['counts']['total'], 'the counts cover the whole year');
            });
        }

        $this->assertInertia($this->actingAs($data['admin'])->get('admin/daftar-ulang/data?sort=-konfirmasi'), 'DaftarUlang/Data', function (array $props) use ($data): void {
            $this->assertSame($data['citra'], $props['reregistrations']['data'][0]['id']);
        });
    }

    public function testOtherYearIsChosenWithTahun(): void
    {
        $data   = $this->setUpChildren();
        $other  = $this->makeAcademicYear('2026/2027');
        $wave   = $this->makeWave(['academic_year_id' => $other]);
        $shown  = $this->resultAnnouncement(['academic_year_id' => $other, 'slug' => 'hasil-lama']);
        $oldOne = $this->accepted($shown, ['full_name' => 'Indra Tahun Lalu', 'wave_id' => $wave]);

        $this->assertInertia($this->actingAs($data['admin'])->get('admin/daftar-ulang/data?tahun=' . $other), 'DaftarUlang/Data', function (array $props) use ($oldOne, $other): void {
            $this->assertSame([(int) $oldOne['id']], array_column($props['reregistrations']['data'], 'id'));
            $this->assertSame($other, $props['year']['id']);
            $this->assertSame(1, $props['counts']['total']);
        });
    }

    public function testExportHasTheFilteredRowsAndNoEconomicData(): void
    {
        $data = $this->setUpChildren();
        $db   = db_connect();

        // An interview with income, occupation, education and dependants for Citra's father.
        $citra    = $db->table('registrations')->where('id', $data['citra'])->get()->getRowArray();
        $guardian = (int) model(GuardianModel::class, false)->insert(['student_id' => $citra['student_id'], 'relation' => 'father', 'name' => 'Bapak Lestari']);
        $db->table('interviews')->insert(['registration_id' => $data['citra'], 'status' => 'selesai', 'notes' => 'Catatan rahasia wawancara']);
        $interviewId = (int) $db->insertID();
        $band        = (int) $db->table('income_bands')->select('id')->orderBy('id')->get(1)->getRow()->id;
        $db->table('interview_guardians')->insert([
            'interview_id'       => $interviewId,
            'guardian_id'        => $guardian,
            'occupation_id'      => (int) $db->table('occupations')->select('id')->get(1)->getRow()->id,
            'education_level_id' => (int) $db->table('education_levels')->select('id')->get(1)->getRow()->id,
            'income_status'      => 'known',
            'income_amount'      => '7654321.00',
            'dependants'         => 4,
        ]);
        $db->table('interview_guardians')->where('guardian_id', $guardian)->update(['income_band_id' => $band]);
        $bandLabel = (string) $db->table('income_bands')->where('id', $band)->get()->getRow()->label;

        $db->table('document_types')->insert(['code' => 'kk_asli', 'name' => 'Kartu Keluarga Asli', 'is_required' => 1]);
        $typeId = (int) $db->insertID();
        $db->table('reregistration_documents')->insert(['registration_id' => $data['citra'], 'document_type_id' => $typeId, 'received_at' => '2027-03-02 09:00:00', 'received_by' => $data['admin']->id]);

        $result = $this->actingAs($data['admin'])->get('admin/daftar-ulang/data/unduh?filter[status]=sudah&page=2');
        $result->assertOK();
        $this->assertStringContainsString('spreadsheetml', $result->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('data-daftar-ulang-2027-2028-', $result->response()->getHeaderLine('Content-Disposition'));
        $this->assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));

        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, (string) $result->response()->getBody());
        $sheet = IOFactory::load($file)->getActiveSheet()->toArray();
        unlink($file);

        $this->assertCount(2, $sheet, 'header and the one filtered row');
        $header = $sheet[0];

        foreach ($header as $column) {
            $this->assertDoesNotMatchRegularExpression('/penghasilan|pekerjaan|pendidikan|tanggungan|catatan|alasan/i', (string) $column);
        }

        $row = array_combine($header, $sheet[1]);
        $this->assertSame('Citra Lestari', $row['Nama lengkap']);
        $this->assertSame('Kelas Tahfiz', $row['Kelas diterima']);
        $this->assertSame('Sudah daftar ulang', $row['Status daftar ulang']);
        $this->assertSame('Selesai', $row['Status wawancara']);
        $this->assertSame('1', $row['Jumlah berkas asli diterima']);
        $this->assertSame('DU-2027-0001', $row['Nomor bukti daftar ulang']);
        $this->assertSame('2 Maret 2027, 09.15 WIB', $row['Waktu konfirmasi']);
        $this->assertSame('Petugas admin', $row['Dikonfirmasi oleh']);

        $cells = implode('|', array_map('strval', $sheet[1]));
        $this->assertStringNotContainsString('7654321', $cells);
        $this->assertStringNotContainsString('7.654.321', $cells);
        $this->assertStringNotContainsString($bandLabel, $cells);
        $this->assertStringNotContainsString('Catatan rahasia', $cells);

        $log = $db->table('audit_logs')->where('event', 'reregistrations_exported')->get()->getRowArray();
        $this->assertSame('Data daftar ulang diunduh', $log['description']);
        $new = json_decode((string) $log['new_values'], true);
        $this->assertSame(1, $new['rows']);
        $this->assertSame(['status' => 'sudah'], $new['filters']['filter']);
    }

    public function testGuidesCoverTheRoles(): void
    {
        $builder = new GuideBuilder(service('modules'), require APPPATH . 'Modules/Panduan/Config/Roles.php');
        $text    = static fn (string $slug, string $locale = 'id'): string => implode("\n", array_map('file_get_contents', $builder->files($slug, $locale)));

        $this->assertStringContainsString('## Mencatat berkas asli', $text('panitia'));
        $this->assertStringContainsString('## Melihat data daftar ulang', $text('panitia'));
        $this->assertStringContainsString('## Mengonfirmasi daftar ulang dengan pengecualian', $text('admin-sekolah'));
        $this->assertStringContainsString('## Memberi izin wawancara kepada petugas', $text('admin-sekolah'));
        $this->assertStringContainsString('## Melihat perkembangan daftar ulang', $text('pimpinan'));
        $this->assertStringContainsString('## Daftar ulang setelah diterima', $text('calon-murid'));
        $this->assertStringContainsString('## Re-registration after acceptance', $text('calon-murid', 'en'));
        $this->assertStringContainsString('## إعادة التسجيل بعد القبول', $text('calon-murid', 'ar'));
    }
}
