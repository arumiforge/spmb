<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\DaftarUlang\Models\IncomeBandModel;
use Modules\DaftarUlang\Models\InterviewGuardianModel;
use Modules\DaftarUlang\Models\InterviewModel;
use Modules\DaftarUlang\Models\OccupationModel;
use Modules\DaftarUlang\Services\ProofPdf;
use Modules\Pendaftaran\Models\GuardianModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * PDF proof of re-registration (daftar-ulang.bukti, overhaul stage 15, D-126, D-127): only once re-registration is
 * "sudah", sent inline and privately to staff with daftar-ulang.proses, with the school from settings (white
 * label), the proof number, the child, paper originals, area statuses (interview as a status label only, payment and
 * equipment from the workspace tabs), the officer, notes and the exception reason; never an interview answer.
 *
 * @internal
 */
final class DaftarUlangBuktiTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use RegistrationFixtures;

    private const AMOUNT     = '8765432';
    private const OCCUPATION = 'Juragan Konveksi Rahasia';
    private const BAND       = 'Rentang Rahasia Sekali';
    private const EDUCATION  = 'Pendidikan Rahasia';
    private const PROOF      = 'BDU-2027-0007';

    protected $namespace;
    protected $refresh = true;

    /**
     * @var array<string, mixed>
     */
    private array $registration;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();
        $this->registration = $this->makeRegistration(['full_name' => 'Ahmad Fauzi Bukti', 'name_key' => 'ahmad fauzi bukti', 'nisn' => '0123456789']);
    }

    protected function tearDown(): void
    {
        setting()->forget('School.name');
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

    private function url(): string
    {
        return 'admin/daftar-ulang/' . $this->registration['id'] . '/bukti';
    }

    /**
     * Confirmed re-registration with a placed class, paper originals, an exception and a full interview.
     */
    private function confirm(): void
    {
        $db      = db_connect();
        $id      = (int) $this->registration['id'];
        $officer = $this->staff('panitia');
        $db->table('users')->where('id', $officer->id)->update(['full_name' => 'Bu Laila Petugas']);

        $announcement = (int) model(AnnouncementModel::class, false)->insert([
            'academic_year_id' => $this->currentYearId(), 'kind' => 'result', 'slug' => 'hasil-bukti', 'title' => 'Hasil',
            'body'             => 'Isi.', 'status' => 'published', 'publish_at' => Time::now()->subDays(1)->toDateTimeString(),
        ]);
        model(AdmissionResultModel::class, false)->insert([
            'registration_id' => $id, 'outcome' => 'diterima', 'class_type_id' => $this->makeClassType(5, 'Kelas Tahfidz Unggulan'),
            'status'          => 'published', 'announcement_id' => $announcement,
        ]);

        $db->table('registrations')->where('id', $id)->update(['reregistration_status' => 'sudah', 'administration_status' => 'lengkap', 'interview_status' => 'selesai']);
        $db->table('reregistrations')->insert([
            'registration_id'  => $id,
            'status'           => 'sudah',
            'exception_reason' => 'Seragam menyusul minggu depan.',
            'started_at'       => '2027-07-01 08:00:00',
            'confirmed_at'     => '2027-07-01 09:30:00',
            'confirmed_by'     => $officer->id,
            'proof_number'     => self::PROOF,
            'notes'            => 'Akta asli dibawa pulang lagi.',
        ]);

        foreach (['Akta Kelahiran Asli' => 'akta-asli', 'Kartu Keluarga Asli' => 'kk-asli'] as $name => $code) {
            $db->table('document_types')->insert(['code' => $code, 'name' => $name, 'sort_order' => 1]);
        }

        $types = $db->table('document_types')->whereIn('code', ['akta-asli', 'kk-asli'])->orderBy('id')->get()->getResultArray();
        $db->table('reregistration_documents')->insert(['registration_id' => $id, 'document_type_id' => $types[0]['id'], 'received_at' => '2027-07-01 08:10:00', 'returned_at' => '2027-07-01 09:00:00']);
        $db->table('reregistration_documents')->insert(['registration_id' => $id, 'document_type_id' => $types[1]['id'], 'received_at' => '2027-07-01 08:15:00']);

        $db->table('education_levels')->insert(['label' => self::EDUCATION, 'is_active' => 1]);
        $education = (int) $db->insertID();
        $guardian  = (int) model(GuardianModel::class, false)->insert(['student_id' => $this->registration['student_id'], 'relation' => 'father', 'name' => 'Pak Budi']);
        $interview = (int) model(InterviewModel::class, false)->insert(['registration_id' => $id, 'status' => 'selesai', 'notes' => 'Catatan wawancara rahasia']);
        model(InterviewGuardianModel::class, false)->insert([
            'interview_id'       => $interview,
            'guardian_id'        => $guardian,
            'occupation_id'      => model(OccupationModel::class, false)->insert(['label' => self::OCCUPATION, 'is_active' => 1]),
            'education_level_id' => $education,
            'income_status'      => 'known',
            'income_amount'      => self::AMOUNT . '.00',
            'dependants'         => 7,
        ]);
        $second = (int) model(GuardianModel::class, false)->insert(['student_id' => $this->registration['student_id'], 'relation' => 'mother', 'name' => 'Bu Siti']);
        model(InterviewGuardianModel::class, false)->insert([
            'interview_id'   => $interview,
            'guardian_id'    => $second,
            'income_status'  => 'known',
            'income_band_id' => model(IncomeBandModel::class, false)->insert(['label' => self::BAND, 'is_active' => 1]),
        ]);
    }

    public function testProofIsAPrivatePdfWithoutInterviewAnswers(): void
    {
        setting('School.name', 'SMP Contoh Bukti');
        $this->confirm();

        foreach (['admin', 'panitia', 'superadmin'] as $group) {
            $this->fresh();
            $result = $this->actingAs($this->staff($group))->get($this->url());
            $result->assertOK();
            $result->assertHeader('Content-Type', 'application/pdf');
            $result->assertHeader('Content-Disposition', 'inline; filename="bukti-daftar-ulang-bdu-2027-0007.pdf"');
            $result->assertHeader('Cache-Control', 'private, no-store');
            $result->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringStartsWith('%PDF', (string) $result->response()->getBody());
        }

        $bytes = (string) $result->response()->getBody();
        $text  = self::pdfText($bytes);

        foreach ([
            'SMP Contoh Bukti', 'BUKTI DAFTAR ULANG', self::PROOF, 'Ahmad Fauzi Bukti', $this->registration['registration_number'],
            '6789', 'Kelas Tahfidz Unggulan', 'Gelombang 1', 'Tahun Ajaran 2027/2028', '1 Juli 2027, 09.30',
            'Akta Kelahiran Asli', 'Kartu Keluarga Asli', 'Diterima', 'Dikembalikan', 'Belum', 'Sudah daftar ulang', 'Administrasi', 'Lengkap', 'Wawancara', 'Selesai',
            'Pembayaran', 'Belum bayar', 'Perlengkapan', 'Bu Laila Petugas', 'Akta asli dibawa pulang lagi.',
            'Seragam menyusul minggu depan.', 'Orang tua/wali', 'Petugas daftar ulang',
        ] as $expected) {
            $this->assertStringContainsString($expected, $text, $expected);
        }

        $this->assertStringNotContainsString('0123456789', $text, 'The NISN is masked.');

        foreach ([self::AMOUNT, '8.765.432', self::OCCUPATION, self::BAND, self::EDUCATION, 'Catatan wawancara rahasia', 'Tanggungan', 'Penghasilan', 'Pekerjaan'] as $secret) {
            $this->assertStringNotContainsString($secret, $text, $secret);
            $this->assertStringNotContainsString($secret, $bytes, $secret);
        }

        $data = (string) json_encode(ProofPdf::data((int) $this->registration['id']), JSON_UNESCAPED_UNICODE);

        foreach ([self::AMOUNT, self::OCCUPATION, self::BAND, self::EDUCATION, 'income', 'occupation', 'dependants'] as $secret) {
            $this->assertStringNotContainsString($secret, $data, $secret);
        }
    }

    public function testNoProofBeforeConfirmation(): void
    {
        foreach (['belum', 'dalam_proses'] as $status) {
            db_connect()->table('registrations')->where('id', $this->registration['id'])->update(['reregistration_status' => $status]);
            $this->fresh();
            $result = $this->actingAs($this->staff('panitia'))->get($this->url());
            $result->assertRedirectTo(site_url('admin/daftar-ulang/' . $this->registration['id']));
            $result->assertSessionHas('error', 'Bukti daftar ulang baru bisa dicetak setelah daftar ulang dikonfirmasi.');
        }

        $this->assertNull(ProofPdf::data((int) $this->registration['id']));
    }

    public function testOthersAreTurnedAway(): void
    {
        $this->confirm();

        $this->get($this->url())->assertRedirectTo(site_url('masuk'));

        $this->fresh();
        $this->actingAs($this->staff('pimpinan'))->get($this->url())->assertRedirectTo(site_url('admin/akses-ditolak'));

        $this->fresh();
        $this->actingAs($this->staff('admin'))->get('admin/daftar-ulang/999999/bukti')->assertStatus(404);
    }

    public function testFileNameKeepsOnlySafeCharacters(): void
    {
        $this->assertSame('bukti-daftar-ulang-du-27-001.pdf', ProofPdf::fileName('DU/27 001'));
        $this->assertSame('bukti-daftar-ulang.pdf', ProofPdf::fileName(''));
    }
}
