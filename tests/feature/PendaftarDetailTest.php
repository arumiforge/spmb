<?php

declare(strict_types=1);

use App\Libraries\ModuleRegistry;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Pendaftaran\Controllers\Admin\Pendaftar;
use Modules\Pendaftaran\Models\ConsentRecordModel;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;

/**
 * Registration detail page for staff (/admin/pendaftar/<id>, overhaul stage 8): tabs, masking, duplicates,
 * the private link shown once and the WhatsApp buttons.
 *
 * @internal
 */
final class PendaftarDetailTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
        service('routes')->loadRoutes();
    }

    protected function tearDown(): void
    {
        Services::resetSingle('modules');
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $props
     *
     * @return array<string, string> label => value of one Data section
     */
    private static function section(array $props, string $key): array
    {
        foreach ($props['sections'] as $section) {
            if ($section['key'] === $key) {
                return array_column($section['rows'], 'value', 'label');
            }
        }

        return [];
    }

    public function testPermissionsPerRole(): void
    {
        $reg = $this->makeRegistration(['possible_duplicate' => 1]);
        $id  = (int) $reg['id'];

        $this->get("admin/pendaftar/{$id}")->assertRedirectTo(site_url('masuk'));
        $this->post("admin/pendaftar/{$id}/tautan")->assertRedirectTo(site_url('masuk'));

        foreach (['petugas_tes', 'petugas_perlengkapan'] as $role) {
            $this->actingAs($this->makeStaff($role))->get("admin/pendaftar/{$id}")->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        foreach (['admin', 'panitia'] as $role) {
            $this->assertInertia($this->actingAs($this->makeStaff($role))->get("admin/pendaftar/{$id}"), 'Pendaftaran/Admin/Detail', function (array $props) use ($id, $role): void {
                $this->assertSame(site_url("admin/pendaftar/{$id}/tautan"), $props['links']['privateLink'], $role);
                $this->assertSame(site_url("admin/pendaftar/{$id}/data-ganda"), $props['links']['reviewDuplicate'], $role);
                $this->assertSame(site_url("admin/pendaftar/{$id}/kartu"), $props['links']['card'], $role);
            });
        }

        foreach (['pimpinan', 'bendahara'] as $role) {
            $user = $this->makeStaff($role);
            $this->assertInertia($this->actingAs($user)->get("admin/pendaftar/{$id}"), 'Pendaftaran/Admin/Detail', function (array $props) use ($role): void {
                $this->assertNull($props['links']['privateLink'], $role);
                $this->assertNull($props['links']['reviewDuplicate'], $role);
                $this->assertNull($props['links']['card'], $role);
            });
            $this->actingAs($user)->post("admin/pendaftar/{$id}/tautan")->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->post("admin/pendaftar/{$id}/data-ganda", ['note' => 'x'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        }
    }

    public function testUnknownOrDeletedRegistrationIs404(): void
    {
        $admin = $this->makeStaff('admin');
        $reg   = $this->makeRegistration();
        model(RegistrationModel::class, false)->delete($reg['id']);

        foreach ([999_999, $reg['id']] as $id) {
            $this->actingAs($admin)->get("admin/pendaftar/{$id}")->assertStatus(404);
            $this->actingAs($admin)->post("admin/pendaftar/{$id}/tautan")->assertStatus(404);
            $this->actingAs($admin)->post("admin/pendaftar/{$id}/data-ganda", ['note' => 'x'])->assertStatus(404);
        }
    }

    public function testDetailPropsDataTabAndMasking(): void
    {
        $reg = $this->makeRegistration([
            'full_name'     => 'Ahmad Fauzi', 'nik' => '3319011705150001', 'nisn' => '0012345678', 'kk_number' => '3319010101010001',
            'address'       => 'Jl. Melati 5', 'rt' => '001', 'rw' => '002', 'village' => 'Jati', 'origin_school_name' => 'SD Negeri 1 Kudus',
            'contact_phone' => '0812-3456-7890', 'notes' => 'Datang bersama kakek.',
        ]);
        $id = (int) $reg['id'];
        model(GuardianModel::class, false)->insert(['student_id' => $reg['student_id'], 'relation' => 'father', 'name' => 'Budi Santoso', 'nik' => '3319010101800001', 'is_alive' => 1]);
        model(GuardianModel::class, false)->insert(['student_id' => $reg['student_id'], 'relation' => 'mother', 'name' => 'Siti Aminah', 'is_alive' => 0]);
        model(ConsentRecordModel::class, false)->insert([
            'registration_id' => $id, 'statement_id' => 1, 'statement_code' => 'data_benar', 'text' => 'Data yang saya isi benar.',
            'version'         => 2, 'answer' => 1, 'answered_at' => '2027-01-02 08:00:00',
        ]);
        $admin = $this->makeStaff('admin');
        (new RegistrationService())->changeClass($id, $this->makeClassType(2, 'Kelas Tahfidz'), 'Pindah atas permintaan orang tua', (int) $admin->id);

        $this->assertInertia($this->actingAs($admin)->get("admin/pendaftar/{$id}"), 'Pendaftaran/Admin/Detail', function (array $props) use ($reg): void {
            $this->assertSame('Ahmad Fauzi', $props['title']);
            $this->assertSame($reg['registration_number'], $props['breadcrumbs'][2]['label']);
            $this->assertSame(site_url('admin/pendaftar'), $props['breadcrumbs'][1]['url']);
            $this->assertSame('Kelas Tahfidz', $props['registration']['className']);
            $this->assertSame(['registration', 'documents', 'test'], array_column($props['areas'], 'key'));
            $this->assertSame(['result', 'reregistration', 'payment', 'equipment'], array_column($props['later'], 'key'));
            $this->assertSame('belum_bayar', $props['later'][2]['status']);

            $student = self::section($props, 'student');
            $this->assertSame('3319011705150001', $student['NIK']);
            $this->assertSame('0012345678', $student['NISN']);
            $this->assertSame('Kudus, 17 Mei 2015', $student['Tempat dan tanggal lahir']);
            $this->assertSame('001/002', self::section($props, 'address')['RT/RW']);
            $this->assertSame('Budi Santoso', self::section($props, 'father')['Nama ayah']);
            $this->assertSame('Sudah meninggal', self::section($props, 'mother')['Masih hidup']);
            $this->assertSame('Ibu', self::section($props, 'contact')['Pemilik nomor WhatsApp utama']);
            $this->assertSame('SD Negeri 1 Kudus', self::section($props, 'school')['Sekolah asal']);
            $registration = self::section($props, 'registration');
            $this->assertSame('Daftar sendiri', $registration['Cara daftar']);
            $this->assertSame('Kelas Reguler', $registration['Kelas saat mendaftar']);
            $this->assertSame('Datang bersama kakek.', $registration['Catatan petugas']);

            $this->assertSame([['id' => $props['statements'][0]['id'], 'text' => 'Data yang saya isi benar.', 'version' => 2, 'agreed' => true, 'answeredAt' => '2 Januari 2027, 08.00 WIB']], $props['statements']);

            $this->assertSame('Kelas', $props['history'][0]['label']);
            $this->assertSame('Kelas Reguler', $props['history'][0]['from']);
            $this->assertSame('Kelas Tahfidz', $props['history'][0]['to']);
            $this->assertSame('Pindah atas permintaan orang tua', $props['history'][0]['reason']);
            $this->assertSame('Petugas admin', $props['history'][0]['by']);

            $this->assertSame([], $props['documents']);
            $this->assertSame(['editUrl', 'classChange', 'waveChange', 'statusChange', 'deleteAction'], array_keys($props['changes']));
            $this->assertNull($props['privateLink']);
            $this->assertSame([], $props['duplicates']);
            $this->assertStringNotContainsString('access_token_hash', json_encode($props));

            $this->assertSame('0812-3456-7890', $props['whatsapp']['phone']);
            $this->assertSame(['number'], array_column($props['whatsapp']['links'], 'key'));
            $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $props['whatsapp']['links'][0]['url']);
            $this->assertStringContainsString(rawurlencode((string) $reg['registration_number']), $props['whatsapp']['links'][0]['url']);
            $this->assertArrayHasKey('Pendaftar', $props['t']);
        });

        // Without pendaftar.edit: identity numbers masked.
        $this->assertInertia($this->actingAs($this->makeStaff('pimpinan'))->get("admin/pendaftar/{$id}"), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $student = self::section($props, 'student');
            $this->assertSame('3319••••••••0001', $student['NIK']);
            $this->assertSame('••••••5678', $student['NISN']);
            $this->assertSame('3319••••••••0001', self::section($props, 'father')['NIK']);
            $this->assertStringNotContainsString('3319011705150001', json_encode($props));
        });
    }

    public function testTestTab(): void
    {
        $pendingWave = $this->makeWave(['test_schedule_pending' => 1]);
        $pending     = $this->makeRegistration(['wave_id' => $pendingWave]);
        $seated      = $this->makeRegistration(['test_status' => 'present']);
        $this->makeAssignment((int) $seated['id'], $this->makeSession(['label' => 'Sesi Pagi']), ['seat_number' => 7, 'status' => 'present', 'attended_at' => '2027-06-12 07:35:00']);
        $panitia = $this->makeStaff('panitia');

        $this->assertInertia($this->actingAs($panitia)->get('admin/pendaftar/' . $pending['id']), 'Pendaftaran/Admin/Detail', function (array $props) use ($pending): void {
            $this->assertNull($props['test']['schedule']);
            $this->assertTrue($props['test']['pending']);
            $this->assertSame(site_url('admin/pendaftar/' . $pending['id'] . '/tes'), $props['test']['manageUrl']);
            $this->assertSame('Beri jadwal tes', $props['test']['manageLabel']);
        });

        $this->assertInertia($this->actingAs($panitia)->get('admin/pendaftar/' . $seated['id']), 'Pendaftaran/Admin/Detail', function (array $props) use ($seated): void {
            $schedule = $props['test']['schedule'];
            $this->assertSame(7, $schedule['seat']);
            $this->assertSame('present', $schedule['attendance']);
            $this->assertSame('Sesi Pagi', $schedule['session']);
            $this->assertStringContainsString('12 Juni 2027', $schedule['day']);
            $this->assertFalse($props['test']['pending']);
            $this->assertSame(site_url('admin/pendaftar/' . $seated['id'] . '/tes'), $props['test']['manageUrl']);
            $this->assertSame('Ubah jadwal tes', $props['test']['manageLabel']);
        });

        // No link without tes.kehadiran (Bendahara) or for a cancelled registration.
        $this->assertInertia($this->actingAs($this->makeStaff('bendahara'))->get('admin/pendaftar/' . $seated['id']), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $this->assertNull($props['test']['manageUrl']);
            $this->assertNull($props['test']['manageLabel']);
        });
        $cancelled = $this->makeRegistration(['status' => 'cancelled']);
        $this->assertInertia($this->actingAs($panitia)->get('admin/pendaftar/' . $cancelled['id']), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $this->assertNull($props['test']['manageUrl']);
        });
    }

    public function testTabsOfSwitchedOffModulesAreLeftOut(): void
    {
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, ['Berkas', 'Tes', 'Kartu']));
        $reg = $this->makeRegistration();

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/pendaftar/' . $reg['id']), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $this->assertNull($props['documents']);
            $this->assertNull($props['test']);
            $this->assertNull($props['links']['card']);
            $this->assertSame(['registration'], array_column($props['areas'], 'key'));
        });
    }

    public function testCancelledRegistrationHasNoCardButton(): void
    {
        $reg = $this->makeRegistration(['status' => 'cancelled']);

        $this->assertInertia($this->actingAs($this->makeStaff('panitia'))->get('admin/pendaftar/' . $reg['id']), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $this->assertTrue($props['registration']['cancelled']);
            $this->assertNull($props['links']['card']);
        });
    }

    public function testNoWhatsAppWithoutAValidNumber(): void
    {
        $reg = $this->makeRegistration(['contact_phone' => '12345']);

        $this->assertInertia($this->actingAs($this->makeStaff('panitia'))->get('admin/pendaftar/' . $reg['id']), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $this->assertNull($props['whatsapp']);
        });
    }

    public function testPrivateLinkIsShownOnceAndAudited(): void
    {
        $reg     = $this->makeRegistration(['contact_phone' => '081234567890']);
        $id      = (int) $reg['id'];
        $panitia = $this->makeStaff('panitia');

        $result = $this->actingAs($panitia)->post("admin/pendaftar/{$id}/tautan");
        $result->assertRedirectTo(site_url("admin/pendaftar/{$id}"));
        $stored = $_SESSION[Pendaftar::NEW_LINK_KEY];
        $this->assertSame($id, $stored['id']);
        $this->assertSame(hash('sha256', $stored['token']), model(RegistrationModel::class, false)->find($id)['access_token_hash']);
        $this->seeInDatabase('audit_logs', ['event' => 'private_link_created', 'subject_type' => 'registrations', 'subject_id' => $id]);

        // Another registration's page does not take the link.
        $other = $this->makeRegistration();
        $this->assertInertia($this->actingAs($panitia)->withSession([Pendaftar::NEW_LINK_KEY => $stored])->get('admin/pendaftar/' . $other['id']), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $this->assertNull($props['privateLink']);
        });

        $page = $this->assertInertia($this->actingAs($panitia)->withSession([Pendaftar::NEW_LINK_KEY => $stored])->get("admin/pendaftar/{$id}"), 'Pendaftaran/Admin/Detail', function (array $props) use ($stored): void {
            $this->assertSame(site_url('tautan/' . $stored['token']), $props['privateLink']['url']);
            $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $props['privateLink']['whatsapp']);
            $this->assertStringContainsString(rawurlencode(site_url('tautan/' . $stored['token'])), $props['privateLink']['whatsapp']);
        });
        $this->assertArrayNotHasKey(Pendaftar::NEW_LINK_KEY, $_SESSION);
        $this->assertNotEmpty($page);

        // The next visit (session as the page left it) shows no link.
        $this->assertInertia($this->withSession()->actingAs($panitia)->get("admin/pendaftar/{$id}"), 'Pendaftaran/Admin/Detail', function (array $props): void {
            $this->assertNull($props['privateLink']);
        });
    }

    public function testDuplicateReviewNeedsANoteAndIsAudited(): void
    {
        $first  = $this->makeRegistration(['nik' => '3319011705150001']);
        $second = $this->makeRegistration(['nik' => '3319011705150001', 'possible_duplicate' => 1]);
        $id     = (int) $second['id'];
        $admin  = $this->makeStaff('admin');

        $this->assertInertia($this->actingAs($admin)->get("admin/pendaftar/{$id}"), 'Pendaftaran/Admin/Detail', function (array $props) use ($first): void {
            $this->assertTrue($props['registration']['possibleDuplicate']);
            $this->assertSame([[
                'id'      => (int) $first['id'], 'number' => $first['registration_number'], 'name' => $first['full_name'],
                'reasons' => ['NIK sama'], 'url' => site_url('admin/pendaftar/' . $first['id']),
            ]], $props['duplicates']);
        });

        $this->actingAs($admin)->post("admin/pendaftar/{$id}/data-ganda", ['note' => '  '])->assertRedirectTo(site_url("admin/pendaftar/{$id}"));
        $this->assertSame(1, (int) model(RegistrationModel::class, false)->find($id)['possible_duplicate']);

        $this->actingAs($admin)->post("admin/pendaftar/{$id}/data-ganda", ['note' => 'Anak kembar, data berbeda.'])->assertRedirectTo(site_url("admin/pendaftar/{$id}"));
        $this->assertSame(0, (int) model(RegistrationModel::class, false)->find($id)['possible_duplicate']);
        $this->seeInDatabase('audit_logs', ['event' => 'duplicate_reviewed', 'subject_id' => $id, 'description' => 'Anak kembar, data berbeda.']);
    }
}
