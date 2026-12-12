<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Models\GuardianModel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Staff list of registrations (/admin/pendaftar) and its Excel download (overhaul stage 8).
 *
 * @internal
 */
final class PendaftarListTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
        service('routes')->loadRoutes();
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return list<string>
     */
    private static function names(array $props): array
    {
        return array_column($props['registrations']['data'], 'name');
    }

    public function testPermissionsPerRole(): void
    {
        $this->get('admin/pendaftar')->assertRedirectTo(site_url('masuk'));
        $this->get('admin/pendaftar/unduh')->assertRedirectTo(site_url('masuk'));

        foreach (['petugas_tes', 'petugas_perlengkapan'] as $role) {
            $this->actingAs($this->makeStaff($role))->get('admin/pendaftar')->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        foreach (['admin', 'panitia', 'pimpinan', 'bendahara'] as $role) {
            $user = $this->makeStaff($role);
            $this->assertInertia($this->actingAs($user)->get('admin/pendaftar'), 'Pendaftaran/Admin/Index', function (array $props) use ($role): void {
                $this->assertSame(in_array($role, ['admin', 'panitia'], true) ? site_url('admin/pendaftar/tambah') : null, $props['links']['create'], $role);
                $this->assertSame($role === 'admin' ? site_url('admin/pendaftar/unduh') : null, $props['links']['export'], $role);
            });
        }

        // Only roles with pendaftar.export may download.
        foreach (['panitia', 'pimpinan', 'bendahara'] as $role) {
            $this->actingAs($this->makeStaff($role))->get('admin/pendaftar/unduh')->assertRedirectTo(site_url('admin/akses-ditolak'));
        }
    }

    public function testListShowsRowsNewestFirstWithMaskedNisn(): void
    {
        $old = $this->makeRegistration(['full_name' => 'Budi Lama', 'nisn' => '0123456789', 'registered_at' => '2027-01-02 08:00:00']);
        $new = $this->makeRegistration(['full_name' => 'Citra Baru', 'nisn' => null, 'birth_date' => '2015-05-17', 'registered_at' => '2027-01-03 09:00:00']);

        $this->assertInertia($this->actingAs($this->makeStaff('panitia'))->get('admin/pendaftar'), 'Pendaftaran/Admin/Index', function (array $props) use ($old, $new): void {
            $this->assertSame(['Citra Baru', 'Budi Lama'], self::names($props));
            $this->assertSame('-daftar', $props['registrations']['meta']['sort']);
            $rows = $props['registrations']['data'];
            $this->assertSame('Lahir 17 Mei 2015', $rows[0]['secondLine']);
            $this->assertSame('NISN ••••••6789', $rows[1]['secondLine']);
            $this->assertSame($old['registration_number'], $rows[1]['number']);
            $this->assertSame(site_url('admin/pendaftar/' . $new['id']), $rows[0]['url']);
            $this->assertSame('registered', $rows[0]['status']);
            $this->assertSame('mandiri', $rows[0]['method']);
            $this->assertSame('Kelas Reguler', $rows[0]['className']);
            $this->assertSame($this->currentYearId(), $props['year']['id']);
            $this->assertSame('Data Pendaftar', $props['breadcrumbs'][1]['label']);
            $this->assertContains(['value' => (string) $this->regularClassId(), 'label' => 'Kelas Reguler'], $props['options']['classes']);
            $this->assertArrayHasKey('Pendaftar', $props['t']);
            $this->assertArrayHasKey('Status', $props['t']);
            $this->assertStringNotContainsString('0123456789', json_encode($props));
        });
    }

    public function testFiltersAndSearch(): void
    {
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        $wave1   = $this->makeWave();
        $wave2   = $this->makeWave(['opens_at' => '2026-01-01 00:00:00', 'closes_at' => '2026-01-31 23:59:59']);
        $this->makeRegistration(['full_name' => 'Ani Reguler', 'wave_id' => $wave1, 'nik' => '3319011705150001', 'contact_phone' => '081211112222']);
        $this->makeRegistration(['full_name' => 'Badu Tahfidz', 'wave_id' => $wave2, 'class_type_id' => $tahfidz, 'method' => 'dibantu', 'origin_school_name' => 'MI Nurul Huda']);
        $this->makeRegistration(['full_name' => 'Cici Ganda', 'wave_id' => $wave1, 'possible_duplicate' => 1, 'status' => 'verified', 'document_status' => 'complete', 'test_status' => 'present']);

        $panitia = $this->makeStaff('panitia');
        $cases   = [
            'filter[kelas]=' . $tahfidz   => ['Badu Tahfidz'],
            'filter[gelombang]=' . $wave2 => ['Badu Tahfidz'],
            'filter[cara]=dibantu'        => ['Badu Tahfidz'],
            'filter[status]=verified'     => ['Cici Ganda'],
            'filter[berkas]=complete'     => ['Cici Ganda'],
            'filter[tes]=present'         => ['Cici Ganda'],
            'filter[ganda]=1'             => ['Cici Ganda'],
            'q=3319011705150001'          => ['Ani Reguler'],
            'q=0812111122'                => ['Ani Reguler'],
            'q=nurul'                     => ['Badu Tahfidz'],
            'q=badu&filter[cara]=mandiri' => [],
            'filter[cara]=lewat-pintu'    => ['Cici Ganda', 'Badu Tahfidz', 'Ani Reguler'],
            'sort=nama'                   => ['Ani Reguler', 'Badu Tahfidz', 'Cici Ganda'],
        ];

        foreach ($cases as $query => $expected) {
            $this->assertInertia($this->actingAs($panitia)->get('admin/pendaftar?' . $query), 'Pendaftaran/Admin/Index', function (array $props) use ($expected, $query): void {
                $this->assertEqualsCanonicalizing($expected, self::names($props), $query);
            });
        }

        $this->assertInertia($this->actingAs($panitia)->get('admin/pendaftar?sort=nama'), 'Pendaftaran/Admin/Index', function (array $props): void {
            $this->assertSame(['Ani Reguler', 'Badu Tahfidz', 'Cici Ganda'], self::names($props));
            $this->assertTrue($props['registrations']['data'][2]['possibleDuplicate']);
        });
    }

    public function testYearPicker(): void
    {
        $next     = $this->makeAcademicYear('2028/2029');
        $nextWave = $this->makeWave(['academic_year_id' => $next, 'number' => 1]);
        $this->makeRegistration(['full_name' => 'Tahun Ini']);
        $this->makeRegistration(['full_name' => 'Tahun Depan', 'wave_id' => $nextWave]);
        $admin = $this->makeStaff('admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/pendaftar'), 'Pendaftaran/Admin/Index', function (array $props): void {
            $this->assertSame(['Tahun Ini'], self::names($props));
            $this->assertCount(2, $props['years']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/pendaftar?tahun=' . $next), 'Pendaftaran/Admin/Index', function (array $props) use ($next, $nextWave): void {
            $this->assertSame(['Tahun Depan'], self::names($props));
            $this->assertSame($next, $props['year']['id']);
            $this->assertSame([['value' => (string) $nextWave, 'label' => 'Gelombang 1']], $props['options']['waves']);
        });
    }

    public function testExportMatchesFiltersAndIsAudited(): void
    {
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        $one     = $this->makeRegistration(['full_name' => 'Ani Reguler', 'nik' => '3319011705150001', 'nisn' => '0012345678', 'contact_phone' => '081211112222']);
        $this->makeRegistration(['full_name' => 'Badu Tahfidz', 'class_type_id' => $tahfidz]);
        model(GuardianModel::class, false)->insert(['student_id' => $one['student_id'], 'relation' => 'mother', 'name' => 'Siti Aminah']);

        $result = $this->actingAs($this->makeStaff('admin'))->get('admin/pendaftar/unduh?filter[kelas]=' . $this->regularClassId() . '&q=ani');
        $result->assertOK();
        $this->assertStringContainsString('spreadsheetml', $result->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('data-pendaftar-2027-2028-', $result->response()->getHeaderLine('Content-Disposition'));

        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, (string) $result->response()->getBody());
        $sheet = IOFactory::load($file)->getActiveSheet()->toArray();
        unlink($file);

        $this->assertCount(2, $sheet);
        $header = $sheet[0];
        $row    = array_combine($header, $sheet[1]);
        $this->assertSame('Ani Reguler', $row['Nama lengkap']);
        $this->assertSame('3319011705150001', $row['NIK']);
        $this->assertSame('0012345678', $row['NISN']);
        $this->assertSame('081211112222', $row['Nomor WhatsApp utama']);
        $this->assertSame('Siti Aminah', $row['Nama ibu']);
        $this->assertSame('Terdaftar', $row['Status pendaftaran']);
        $this->assertSame('Daftar sendiri', $row['Cara daftar']);

        foreach ($header as $column) {
            $this->assertDoesNotMatchRegularExpression('/penghasilan|pekerjaan|wawancara|tautan/i', (string) $column);
        }

        $log = db_connect()->table('audit_logs')->where('event', 'registrations_exported')->get()->getRowArray();
        $this->assertNotNull($log);
        $this->assertSame('Data pendaftar diunduh', $log['description']);
        $new = json_decode((string) $log['new_values'], true);
        $this->assertSame(1, $new['rows']);
        $this->assertSame('ani', $new['filters']['q']);
        $this->assertSame(['kelas' => (string) $this->regularClassId()], $new['filters']['filter']);
    }
}
