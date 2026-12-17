<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\DaftarUlang\Models\ReregistrationModel;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * The re-registration workspace (overhaul stage 15, D-127, D-160): roles and guests on the page and every status
 * action, 404 for unknown or deleted registrations, the header, statuses, blockers, tabs and the links each role
 * gets, a friendly notice without actions for children who cannot re-register, and the actions through HTTP
 * (start, confirm, exception by Admin Sekolah only, withdraw, cancel, reopen by Admin Sekolah only, notes) with
 * their field errors and audit rows.
 *
 * @internal
 */
final class DaftarUlangWorkspaceTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh    = true;
    private int $slug     = 0;
    private ?int $tahfidz = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();
        db_connect()->table('document_types')->update(['is_active' => 0]);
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
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>
     */
    private function eligible(array $result = []): array
    {
        $reg = $this->makeRegistration(['full_name' => 'Ahmad Fauzi', 'name_key' => 'ahmad fauzi']);
        $this->slug++;
        $announcement = (int) model(AnnouncementModel::class, false)->insert([
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-ws-' . $this->slug,
            'title'            => 'Hasil',
            'body'             => 'Isi.',
            'status'           => 'published',
            'publish_at'       => Time::now()->subHours(1)->toDateTimeString(),
        ]);
        model(AdmissionResultModel::class, false)->insert($result + [
            'registration_id' => $reg['id'],
            'announcement_id' => $announcement,
            'outcome'         => 'diterima',
            'class_type_id'   => $this->tahfidz ??= $this->makeClassType(5, 'Kelas Tahfidz'),
            'status'          => 'published',
        ]);

        return $reg;
    }

    private function requiredType(string $name): int
    {
        return (int) model(DocumentTypeModel::class, false)->insert([
            'code'        => 'ws_' . bin2hex(random_bytes(3)), 'kind' => 'upload', 'name' => $name, 'is_required' => 1,
            'max_size_kb' => 1024, 'extensions' => 'pdf', 'sort_order' => 1, 'is_active' => 1,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rereg(int $id): array
    {
        return (array) model(ReregistrationModel::class, false)->forRegistration($id);
    }

    public function testRolesAndGuests(): void
    {
        $id     = (int) $this->eligible()['id'];
        $routes = [
            ['get', "admin/daftar-ulang/{$id}"],
            ['post', "admin/daftar-ulang/{$id}/mulai"],
            ['post', "admin/daftar-ulang/{$id}/konfirmasi"],
            ['post', "admin/daftar-ulang/{$id}/mundur"],
            ['post', "admin/daftar-ulang/{$id}/batal"],
            ['post', "admin/daftar-ulang/{$id}/buka"],
            ['post', "admin/daftar-ulang/{$id}/catatan"],
        ];
        $denied = [$this->staff('petugas_tes'), $this->staff('bendahara'), $this->staff('pimpinan')];

        foreach ($routes as [$method, $url]) {
            $this->fresh();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        // Reopening is for daftar-ulang.setujui only.
        $this->fresh();
        $this->actingAs($this->staff('panitia'))->post("admin/daftar-ulang/{$id}/buka", ['reason' => 'Buka lagi ya'])->assertRedirectTo(site_url('admin/akses-ditolak'));

        foreach (['panitia', 'admin', 'superadmin'] as $group) {
            $this->fresh();
            $response = $this->actingAs($this->staff($group))->get("admin/daftar-ulang/{$id}");
            $response->assertOK();
            $this->assertStringContainsString('no-store', $response->response()->getHeaderLine('Cache-Control'));
        }

        $this->dontSeeInDatabase('reregistrations', ['registration_id' => $id]);
    }

    public function testUnknownAndDeletedRegistrationsAre404(): void
    {
        $admin = $this->staff('admin');
        $reg   = $this->eligible();
        model(RegistrationModel::class, false)->delete($reg['id']);

        foreach ([999999, (int) $reg['id']] as $id) {
            $this->actingAs($admin)->get("admin/daftar-ulang/{$id}")->assertStatus(404);
        }
    }

    public function testPanitiaSeesTheWorkspaceWithBlockersAndNoApproverActions(): void
    {
        $reg  = $this->eligible();
        $id   = (int) $reg['id'];
        $akta = $this->requiredType('Akta Kelahiran');

        $this->assertInertia($this->actingAs($this->staff('panitia'))->get("admin/daftar-ulang/{$id}"), 'DaftarUlang/Workspace', function (array $props) use ($id, $reg, $akta): void {
            $this->assertSame('Ahmad Fauzi', $props['title']);
            $this->assertSame((string) $reg['registration_number'], $props['registration']['number']);
            $this->assertSame('Kelas Tahfidz', $props['registration']['placedClass']);
            $this->assertSame('2027/2028', $props['registration']['academicYear']);
            $this->assertTrue($props['eligible']);
            $this->assertNull($props['notice']);
            $this->assertSame(
                [['reregistration', 'belum'], ['administration', 'belum_lengkap'], ['interview', 'belum'], ['payment', 'belum_bayar'], ['equipment', 'belum']],
                array_map(static fn (array $s): array => [$s['group'], $s['status']], $props['statuses']),
            );
            $this->assertSame(['Berkas asli wajib belum diterima: Akta Kelahiran.', 'Wawancara orang tua belum selesai.'], $props['blockers']);
            $this->assertSame([$akta], array_column($props['originals'], 'typeId'));
            $this->assertSame(['pembayaran', 'perlengkapan'], array_column($props['tabs'], 'key'), 'the interview tab needs wawancara.view');
            $this->assertFalse($props['access']['approve']);

            $links = $props['links'];
            $this->assertSame(site_url("admin/daftar-ulang/{$id}/mulai"), $links['start']);
            $this->assertNull($links['confirm']);
            $this->assertNull($links['reopen']);
            $this->assertNull($links['interviewException']);
            $this->assertNull($links['proof']);
            $this->assertSame(site_url("admin/daftar-ulang/{$id}/berkas"), $links['originals']);
            $this->assertSame(site_url("admin/pendaftar/{$id}"), $links['detail']);
            $this->assertSame(['label' => (string) $reg['registration_number']], $props['breadcrumbs'][2]);
        });
    }

    public function testNotEligibleShowsTheReasonAndNoActions(): void
    {
        $reg = $this->eligible(['outcome' => 'cadangan', 'class_type_id' => null]);
        $id  = (int) $reg['id'];

        $this->assertInertia($this->actingAs($this->staff('admin'))->get("admin/daftar-ulang/{$id}"), 'DaftarUlang/Workspace', function (array $props): void {
            $this->assertFalse($props['eligible']);
            $this->assertSame('Hasil seleksi: Cadangan. Hanya murid yang diterima yang bisa daftar ulang.', $props['notice']);
            $this->assertSame([], $props['tabs']);
            $this->assertSame([], $props['originals']);
            $this->assertSame([], $props['blockers']);

            foreach (['start', 'confirm', 'withdraw', 'cancel', 'reopen', 'notes', 'interviewException', 'proof', 'originals'] as $key) {
                $this->assertNull($props['links'][$key], $key);
            }
        });

        $admin = $this->staff('admin');
        $this->actingAs($admin)->post("admin/daftar-ulang/{$id}/mulai")->assertSessionHas('error');
        $this->actingAs($admin)->post("admin/daftar-ulang/{$id}/catatan", ['notes' => 'x'])->assertSessionHas('error');
        $this->dontSeeInDatabase('reregistrations', ['registration_id' => $id]);
    }

    public function testPanitiaRunsTheWholeReRegistration(): void
    {
        $id      = (int) $this->eligible()['id'];
        $panitia = $this->staff('panitia');
        $back    = site_url("admin/daftar-ulang/{$id}");

        $result = $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/mulai");
        $result->assertRedirectTo($back);
        $result->assertSessionHas('message', 'Daftar ulang dimulai.');
        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/mulai")->assertSessionHas('message', 'Daftar ulang ini sudah dimulai.');

        // The interview still blocks: a panitia cannot confirm, even with a reason.
        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/konfirmasi", ['reason' => 'Wawancara menyusul'])
            ->assertSessionHas('error', 'Masih ada yang belum selesai. Minta Admin Sekolah mengonfirmasi dengan pengecualian.');
        $this->assertSame('dalam_proses', $this->rereg($id)['status']);

        db_connect()->table('registrations')->where('id', $id)->update(['interview_status' => 'selesai']);
        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/konfirmasi")->assertSessionHas('message', 'Daftar ulang dikonfirmasi. Nomor bukti: DU-2027-0001.');
        $this->seeInDatabase('audit_logs', ['event' => 'reregistration_confirmed', 'user_id' => $panitia->id]);

        $this->assertInertia($this->actingAs($panitia)->get("admin/daftar-ulang/{$id}"), 'DaftarUlang/Workspace', function (array $props) use ($id): void {
            $this->assertSame('sudah', $props['reregistration']['status']);
            $this->assertSame('DU-2027-0001', $props['reregistration']['proofNumber']);
            $this->assertSame('Petugas panitia', $props['reregistration']['confirmed']['by']);
            $this->assertSame(site_url("admin/daftar-ulang/{$id}/bukti"), $props['links']['proof']);
            $this->assertNull($props['links']['reopen'], 'only daftar-ulang.setujui reopens');
            $this->assertNull($props['links']['withdraw']);
            $this->assertSame([], $props['blockers']);
        });

        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/catatan", ['notes' => ' Seragam ukuran M '])->assertSessionHas('message', 'Catatan disimpan.');
        $this->assertSame('Seragam ukuran M', $this->rereg($id)['notes']);
        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/catatan", ['notes' => str_repeat('a', 2001)])
            ->assertSessionHas('errors', ['notes' => 'Catatan paling banyak 2000 huruf.']);
    }

    public function testAdminConfirmsWithAnExceptionAndReopens(): void
    {
        $id    = (int) $this->eligible()['id'];
        $admin = $this->staff('admin');
        $this->requiredType('Kartu Keluarga');
        $this->actingAs($admin)->post("admin/daftar-ulang/{$id}/mulai");

        $this->assertInertia($this->actingAs($admin)->get("admin/daftar-ulang/{$id}"), 'DaftarUlang/Workspace', function (array $props) use ($id): void {
            $this->assertTrue($props['access']['approve']);
            $this->assertSame(site_url("admin/daftar-ulang/{$id}/konfirmasi"), $props['links']['confirm']);
            $this->assertSame(site_url("admin/daftar-ulang/{$id}/wawancara/pengecualian"), $props['links']['interviewException']);
            $this->assertSame('Petugas admin', $props['reregistration']['started']['by']);
        });

        $this->actingAs($admin)->post("admin/daftar-ulang/{$id}/konfirmasi", ['reason' => 'ok'])
            ->assertSessionHas('errors', ['reason' => 'Tulis alasan, paling sedikit 5 huruf.']);
        $this->actingAs($admin)->post("admin/daftar-ulang/{$id}/konfirmasi")
            ->assertSessionHas('errors', ['reason' => 'Tulis alasan, paling sedikit 5 huruf.']);
        $this->assertSame('dalam_proses', $this->rereg($id)['status']);

        $this->actingAs($admin)->post("admin/daftar-ulang/{$id}/konfirmasi", ['reason' => 'KK menyusul, sudah janji'])
            ->assertSessionHas('message', 'Daftar ulang dikonfirmasi dengan pengecualian. Nomor bukti: DU-2027-0001.');
        $this->assertSame('KK menyusul, sudah janji', $this->rereg($id)['exception_reason']);
        $this->seeInDatabase('audit_logs', ['event' => 'reregistration_exception', 'subject_type' => 'reregistrations', 'user_id' => $admin->id]);

        $this->actingAs($admin)->post("admin/daftar-ulang/{$id}/buka", ['reason' => 'abc'])->assertSessionHas('errors', ['reason' => 'Tulis alasan, paling sedikit 5 huruf.']);
        $this->actingAs($admin)->post("admin/daftar-ulang/{$id}/buka", ['reason' => 'Salah konfirmasi'])->assertSessionHas('message', 'Daftar ulang dibuka lagi.');
        $this->assertSame('dalam_proses', $this->rereg($id)['status']);
        $this->assertSame('DU-2027-0001', $this->rereg($id)['proof_number']);
        $this->actingAs($admin)->post("admin/daftar-ulang/{$id}/buka", ['reason' => 'Sekali lagi ya'])->assertSessionHas('error');
    }

    public function testWithdrawAndCancelNeedAReason(): void
    {
        $id      = (int) $this->eligible()['id'];
        $panitia = $this->staff('panitia');

        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/mundur", ['reason' => ' a '])->assertSessionHas('errors', ['reason' => 'Tulis alasan, paling sedikit 5 huruf.']);
        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/mundur", ['reason' => str_repeat('a', 256)])->assertSessionHas('errors', ['reason' => 'Alasan paling banyak 255 huruf.']);
        $this->dontSeeInDatabase('reregistrations', ['registration_id' => $id]);

        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/mundur", ['reason' => 'Masuk pesantren lain'])->assertSessionHas('message', 'Tercatat mengundurkan diri.');
        $this->assertSame('mengundurkan_diri', $this->rereg($id)['status']);
        $this->actingAs($panitia)->post("admin/daftar-ulang/{$id}/batal", ['reason' => 'Tidak jadi daftar'])->assertSessionHas('error');
        $this->seeInDatabase('audit_logs', ['event' => 'reregistration_withdrawn', 'description' => 'Masuk pesantren lain']);

        $this->assertInertia($this->actingAs($panitia)->get("admin/daftar-ulang/{$id}"), 'DaftarUlang/Workspace', function (array $props): void {
            $this->assertSame('Masuk pesantren lain', $props['reregistration']['exceptionReason']);
            $this->assertNull($props['links']['originals'], 'originals are read only after withdrawing');
            $this->assertNull($props['links']['cancel']);
        });

        $other = (int) $this->eligible()['id'];
        $this->actingAs($panitia)->post("admin/daftar-ulang/{$other}/batal", ['reason' => 'Tidak datang sampai batas waktu'])->assertSessionHas('message', 'Daftar ulang dibatalkan.');
        $this->assertSame('batal', model(RegistrationModel::class, false)->find($other)['reregistration_status']);
    }
}
