<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Tes\TesFixtures;

/**
 * Attendance sheet PDF of a session (tes.daftarHadir, FR-TEST-03): sent inline and privately to the roles with
 * tes.kehadiran, built from registrations, students, class and wave, with the school's name from settings
 * (white label) and a note per recorded status, "Selesai" included (D-123).
 *
 * @internal
 */
final class TesDaftarHadirTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use TesFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        Services::resetSingle('auth');
    }

    protected function tearDown(): void
    {
        setting()->forget('School.name');
        $_SESSION = [];
        parent::tearDown();
    }

    /**
     * The text drawn in a PDF (FPDF compresses page streams).
     */
    private static function pdfText(string $pdf): string
    {
        preg_match_all('#stream\r?\n(.*?)\r?\nendstream#s', $pdf, $streams);
        $text = '';

        foreach ($streams[1] as $stream) {
            $plain = @gzuncompress($stream);
            $text .= $plain === false ? $stream : $plain;
        }

        return $text;
    }

    public function testSheetIsAPdfForEveryRoleWithAttendanceRights(): void
    {
        setting('School.name', 'SMP Contoh Mandiri');
        $wave    = $this->makeWave(['name' => 'Gelombang Dua']);
        $session = $this->makeSession(['label' => 'Sesi Pagi', 'wave_id' => $wave]);
        $rows    = ['present' => 'Ahmad Hadir', 'absent' => 'Bunga Absen', 'finished' => 'Cahya Selesai', 'pending' => 'Dimas Belum'];
        $seat    = 0;

        foreach ($rows as $status => $name) {
            $applicant = $this->makeApplicant(['full_name' => $name, 'wave_id' => $wave]);
            $this->makeAssignment((int) $applicant['id'], $session, ['status' => $status, 'seat_number' => ++$seat]);
        }

        $cancelled = $this->makeApplicant(['full_name' => 'Eko Dibatalkan', 'status' => 'cancelled']);
        $this->makeAssignment((int) $cancelled['id'], $session);

        foreach (['admin', 'panitia', 'petugas_tes'] as $group) {
            $_SESSION = [];
            $user     = $this->makeStaff($group);
            $user->activate();

            $result = $this->actingAs($user)->get('admin/tes/sesi/' . $session . '/daftar-hadir');
            $result->assertOK();
            $result->assertHeader('Content-Type', 'application/pdf');
            $result->assertHeader('Content-Disposition', 'inline; filename="daftar-hadir-2027-06-12-ruang-1.pdf"');
            $result->assertHeader('Cache-Control', 'private, no-store');
            $result->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringStartsWith('%PDF', (string) $result->response()->getBody());
        }

        $text = self::pdfText((string) $result->response()->getBody());

        foreach (['SMP Contoh Mandiri', 'DAFTAR HADIR TES PENEMPATAN', 'Tahun Ajaran 2027/2028', 'Sesi Pagi', 'Gelombang Dua', 'Kelas Reguler', 'Ahmad Hadir', 'Cahya Selesai', 'Dimas Belum', 'Hadir', 'Tidak hadir', 'Selesai', 'Jumlah peserta: 4'] as $expected) {
            $this->assertStringContainsString($expected, $text, $expected);
        }

        $this->assertStringNotContainsString('Eko Dibatalkan', $text);
    }

    public function testOthersAreTurnedAway(): void
    {
        $session = $this->makeSession();

        $this->get('admin/tes/sesi/' . $session . '/daftar-hadir')->assertRedirectTo(site_url('masuk'));

        $pimpinan = $this->makeStaff('pimpinan');
        $pimpinan->activate();
        $this->actingAs($pimpinan)->get('admin/tes/sesi/' . $session . '/daftar-hadir')->assertRedirectTo(site_url('admin/akses-ditolak'));

        $_SESSION = [];
        $admin    = $this->makeStaff('admin');
        $admin->activate();
        $this->actingAs($admin)->get('admin/tes/sesi/999999/daftar-hadir')->assertStatus(404);
    }
}
