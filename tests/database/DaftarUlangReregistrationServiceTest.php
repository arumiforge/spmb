<?php

declare(strict_types=1);

use App\Models\UserModel;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\DaftarUlang\Database\Seeds\DemoSeeder;
use Modules\DaftarUlang\Models\ReregistrationModel;
use Modules\DaftarUlang\Services\PaperOriginals;
use Modules\DaftarUlang\Services\ReregistrationService;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Re-registration statuses and paper originals (overhaul stage 15, D-127, D-160): start, confirm with and without
 * blockers (exception only with a reason), withdraw, cancel, reopen, notes, the proof number counter (never
 * reused, kept on reopen), the administration status recompute, the mirror in registrations, the history and the
 * audit rows, and refusals for children who may not re-register.
 *
 * @internal
 */
final class DaftarUlangReregistrationServiceTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;
    private int $staffId;
    private int $slug = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetServices();
        $this->staffId = (int) $this->makeStaff('panitia')->id;
        // Only the types of each test count.
        db_connect()->table('document_types')->update(['is_active' => 0]);
    }

    /**
     * An accepted child whose result is attached to a visible result announcement.
     *
     * @param array<string, mixed> $overrides registration columns
     *
     * @return array<string, mixed>
     */
    private function eligible(array $overrides = [], string $outcome = 'diterima'): array
    {
        $reg = $this->makeRegistration($overrides);
        $this->slug++;
        $announcement = (int) model(AnnouncementModel::class, false)->insert([
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-du-' . $this->slug,
            'title'            => 'Hasil',
            'body'             => 'Isi.',
            'status'           => 'published',
            'publish_at'       => Time::now()->subHours(1)->toDateTimeString(),
        ]);
        model(AdmissionResultModel::class, false)->insert([
            'registration_id' => $reg['id'],
            'announcement_id' => $announcement,
            'outcome'         => $outcome,
            'class_type_id'   => $this->regularClassId(),
            'status'          => 'published',
        ]);

        return $reg;
    }

    private function type(string $name, bool $required = true): int
    {
        static $n = 0;
        $n++;

        return (int) model(DocumentTypeModel::class, false)->insert([
            'code'        => 'du_' . $n . bin2hex(random_bytes(2)), 'kind' => 'upload', 'name' => $name, 'is_required' => $required ? 1 : 0,
            'max_size_kb' => 1024, 'extensions' => 'pdf', 'sort_order' => $n, 'is_active' => 1,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rereg(int $registrationId): array
    {
        return (array) model(ReregistrationModel::class, false)->forRegistration($registrationId);
    }

    /**
     * @return array<string, mixed>
     */
    private function registration(int $id): array
    {
        return (array) model(RegistrationModel::class, false)->withDeleted()->find($id);
    }

    private function interviewDone(int $id): void
    {
        db_connect()->table('registrations')->where('id', $id)->update(['interview_status' => 'selesai']);
    }

    private function events(string $event): int
    {
        return db_connect()->table('audit_logs')->where('event', $event)->countAllResults();
    }

    public function testStartMirrorsTheStatusAndIsAuditedOnce(): void
    {
        $id      = (int) $this->eligible()['id'];
        $service = new ReregistrationService();

        $this->assertTrue($service->start($id, $this->staffId));
        $this->assertFalse($service->start($id, $this->staffId), 'starting twice changes nothing');

        $row = $this->rereg($id);
        $this->assertSame('dalam_proses', $row['status']);
        $this->assertSame($this->staffId, (int) $row['started_by']);
        $this->assertNotNull($row['started_at']);
        $this->assertSame('dalam_proses', $this->registration($id)['reregistration_status']);
        $this->assertSame(1, $this->events('reregistration_started'));
        $this->seeInDatabase('registration_history', ['registration_id' => $id, 'area' => 'reregistration_status', 'to_value' => 'dalam_proses']);
    }

    public function testConfirmWithoutBlockersGivesAProofNumber(): void
    {
        $id = (int) $this->eligible()['id'];
        $this->interviewDone($id);
        $service = new ReregistrationService();

        try {
            $service->confirm($id, $this->staffId, false);
            $this->fail('confirming before starting is refused');
        } catch (DomainException $e) {
            $this->assertSame('Mulai daftar ulang dulu.', $e->getMessage());
        }

        $service->start($id, $this->staffId);
        $result = $service->confirm($id, $this->staffId, false, 'alasan diabaikan');

        $this->assertSame(['proofNumber' => 'DU-2027-0001', 'exception' => false], $result);
        $row = $this->rereg($id);
        $this->assertSame(['sudah', null, 'DU-2027-0001', $this->staffId], [$row['status'], $row['exception_reason'], $row['proof_number'], (int) $row['confirmed_by']]);
        $this->assertNotNull($row['confirmed_at']);
        $this->assertSame('sudah', $this->registration($id)['reregistration_status']);
        $this->assertSame(1, $this->events('reregistration_confirmed'));
        $this->assertSame(0, $this->events('reregistration_exception'));
    }

    public function testBlockersNeedTheApproverAndAReason(): void
    {
        $id = (int) $this->eligible()['id'];
        $this->type('Akta Kelahiran');
        $service = new ReregistrationService();
        $service->start($id, $this->staffId);

        $blockers = ReregistrationService::blockers($this->registration($id));
        $this->assertSame(['Berkas asli wajib belum diterima: Akta Kelahiran.', 'Wawancara orang tua belum selesai.'], $blockers);

        try {
            $service->confirm($id, $this->staffId, false, 'Sudah disetujui kepala sekolah');
            $this->fail('a panitia cannot confirm with blockers');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Minta Admin Sekolah', $e->getMessage());
        }

        try {
            $service->confirm($id, $this->staffId, true, 'oke');
            $this->fail('an exception needs a reason of 5 characters');
        } catch (DomainException $e) {
            $this->assertSame('Tulis alasan, paling sedikit 5 huruf.', $e->getMessage());
        }

        $this->assertSame('dalam_proses', $this->rereg($id)['status']);

        $result = $service->confirm($id, $this->staffId, true, '  Akta menyusul minggu depan  ');
        $this->assertTrue($result['exception']);
        $row = $this->rereg($id);
        $this->assertSame(['sudah', 'Akta menyusul minggu depan'], [$row['status'], $row['exception_reason']]);
        $this->assertSame(1, $this->events('reregistration_exception'));
        $this->assertSame(1, $this->events('reregistration_confirmed'));
        $log = db_connect()->table('audit_logs')->where('event', 'reregistration_exception')->get()->getRowArray();
        $this->assertStringContainsString('Akta Kelahiran', (string) $log['description']);
    }

    public function testWithdrawCancelReopenAndTheProofNumberIsKept(): void
    {
        $id = (int) $this->eligible()['id'];
        $this->interviewDone($id);
        $service = new ReregistrationService();

        try {
            $service->withdraw($id, 'ok', $this->staffId);
            $this->fail('a reason of 5 characters is needed');
        } catch (DomainException) {
        }

        $service->withdraw($id, 'Pindah ke luar kota', $this->staffId);
        $this->assertSame(['mengundurkan_diri', 'Pindah ke luar kota'], [$this->rereg($id)['status'], $this->rereg($id)['exception_reason']]);
        $this->assertSame('mengundurkan_diri', $this->registration($id)['reregistration_status']);
        $this->seeInDatabase('registration_history', ['registration_id' => $id, 'to_value' => 'mengundurkan_diri', 'reason' => 'Pindah ke luar kota']);

        try {
            $service->cancel($id, 'Batal saja ya', $this->staffId);
            $this->fail('a closed re-registration cannot be cancelled');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Buka lagi dulu', $e->getMessage());
        }

        $service->reopen($id, 'Orang tua berubah pikiran', $this->staffId);
        $this->assertSame(['dalam_proses', null], [$this->rereg($id)['status'], $this->rereg($id)['exception_reason']]);

        $first = $service->confirm($id, $this->staffId, false)['proofNumber'];
        $service->reopen($id, 'Data kelas salah', $this->staffId);
        $this->assertSame($first, $this->rereg($id)['proof_number'], 'reopening keeps the proof number');
        $this->assertNull($this->rereg($id)['confirmed_at']);
        $this->assertSame($first, $service->confirm($id, $this->staffId, false)['proofNumber'], 'confirming again reuses it');

        try {
            $service->reopen($id, 'oke', $this->staffId);
            $this->fail('reopening needs a reason');
        } catch (DomainException) {
        }

        $other = (int) $this->eligible()['id'];
        $this->interviewDone($other);
        $service->cancel($other, 'Tidak datang daftar ulang', $this->staffId);
        $this->assertSame('batal', $this->rereg($other)['status']);
        $this->assertSame(1, $this->events('reregistration_cancelled'));
        $this->assertSame(1, $this->events('reregistration_withdrawn'));
        $this->assertSame(2, $this->events('reregistration_reopened'));

        try {
            $service->reopen((int) $this->eligible()['id'], 'Belum dimulai kok', $this->staffId);
            $this->fail('only closed re-registrations reopen');
        } catch (DomainException $e) {
            $this->assertStringContainsString('masih berjalan', $e->getMessage());
        }
    }

    public function testProofNumbersCountPerYearAndSkipUsedOnes(): void
    {
        $service = new ReregistrationService();
        $ids     = [];

        foreach ([1, 2] as $n) {
            $ids[$n] = (int) $this->eligible()['id'];
            $this->interviewDone($ids[$n]);
            $service->start($ids[$n], $this->staffId);
        }

        // A number already used (e.g. the counter was reset by hand) is skipped.
        db_connect()->table('reregistrations')->where('registration_id', $ids[2])->update(['proof_number' => 'DU-2027-0001']);
        $this->assertSame('DU-2027-0001', $service->confirm($ids[2], $this->staffId, false)['proofNumber'], 'an existing number is kept');
        $this->assertSame('DU-2027-0002', $service->confirm($ids[1], $this->staffId, false)['proofNumber']);
        $this->seeInDatabase('registration_counters', ['scope' => 'proof:' . $this->currentYearId(), 'last_number' => 2]);

        $this->assertSame('DU-2027-0042', ReregistrationService::proofNumber('2027/2028', 42));
        $this->assertSame('DU-2028-12345', ReregistrationService::proofNumber('2028/2029', 12345));
    }

    public function testNotesAreSavedAndAudited(): void
    {
        $id      = (int) $this->eligible()['id'];
        $service = new ReregistrationService();

        $this->assertTrue($service->saveNotes($id, "  Seragam ukuran L\r\n", $this->staffId));
        $this->assertFalse($service->saveNotes($id, 'Seragam ukuran L', $this->staffId));
        $this->assertSame('Seragam ukuran L', $this->rereg($id)['notes']);
        $this->assertSame('belum', $this->rereg($id)['status'], 'notes do not start the re-registration');
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'reregistrations']);

        $this->expectException(DomainException::class);
        $service->saveNotes($id, str_repeat('a', ReregistrationService::NOTES_MAX + 1), $this->staffId);
    }

    public function testChildrenWhoMayNotReRegisterAreRefused(): void
    {
        $service   = new ReregistrationService();
        $reserve   = (int) $this->eligible([], 'cadangan')['id'];
        $cancelled = (int) $this->eligible()['id'];
        model(RegistrationModel::class, false)->update($cancelled, ['status' => 'cancelled']);
        $noResult = (int) $this->makeRegistration()['id'];

        foreach ([$reserve => 'Hasil seleksi: Cadangan', $cancelled => 'Pendaftaran dibatalkan.', $noResult => 'Belum ada hasil seleksi'] as $id => $why) {
            foreach ([
                static fn () => $service->start($id, 1),
                static fn () => $service->withdraw($id, 'Pindah sekolah', 1),
                static fn () => $service->saveNotes($id, 'Catatan', 1),
                static fn () => (new PaperOriginals())->receive($id, 1, 1),
            ] as $action) {
                try {
                    $action();
                    $this->fail('refused: ' . $why);
                } catch (DomainException $e) {
                    $this->assertStringContainsString($why, $e->getMessage());
                }
            }
        }

        $this->assertSame(0, db_connect()->table('reregistrations')->countAllResults());
    }

    public function testPaperOriginalsSetTheAdministrationStatusAndStartTheReRegistration(): void
    {
        $id        = (int) $this->eligible()['id'];
        $akta      = $this->type('Akta Kelahiran');
        $kk        = $this->type('Kartu Keluarga');
        $optional  = $this->type('Piagam', false);
        $originals = new PaperOriginals();

        $originals->receive($id, $optional, $this->staffId);
        $this->assertSame('dalam_proses', $this->rereg($id)['status'], 'the first original starts the re-registration');
        $this->assertSame('belum_lengkap', $this->registration($id)['administration_status']);
        $this->assertSame(['Akta Kelahiran', 'Kartu Keluarga'], $originals->missingRequired($id));

        $originals->receive($id, $akta, $this->staffId);
        $originals->receive($id, $kk, $this->staffId);
        $this->assertSame('lengkap', $this->registration($id)['administration_status']);
        $this->seeInDatabase('registration_history', ['registration_id' => $id, 'area' => 'administration_status', 'to_value' => 'lengkap']);

        try {
            $originals->receive($id, $kk, $this->staffId);
            $this->fail('received twice');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sudah tercatat diterima', $e->getMessage());
        }

        $originals->giveBack($id, $kk, $this->staffId);
        $this->assertSame('lengkap', $this->registration($id)['administration_status'], 'a returned original still counts');

        try {
            $originals->giveBack($id, $kk, $this->staffId);
            $this->fail('returned twice');
        } catch (DomainException) {
        }

        $this->assertTrue($originals->saveNote($id, $akta, ' Hanya   fotokopi dilegalisir ', $this->staffId));
        $this->assertSame('Hanya fotokopi dilegalisir', db_connect()->table('reregistration_documents')->where('document_type_id', $akta)->get()->getRow()->note);

        $originals->clear($id, $kk, 'Salah pilih berkas', $this->staffId);
        $this->dontSeeInDatabase('reregistration_documents', ['registration_id' => $id, 'document_type_id' => $kk]);
        $this->assertSame('belum_lengkap', $this->registration($id)['administration_status']);

        try {
            $originals->clear($id, $kk, 'Salah pilih berkas', $this->staffId);
            $this->fail('nothing to clear');
        } catch (DomainException) {
        }

        try {
            $originals->clear($id, $akta, 'abc', $this->staffId);
            $this->fail('clearing needs a reason');
        } catch (DomainException) {
        }

        try {
            $originals->giveBack($id, $kk, $this->staffId);
            $this->fail('cannot return what was not received');
        } catch (DomainException $e) {
            $this->assertStringContainsString('belum diterima', $e->getMessage());
        }

        $this->assertSame(3, $this->events('reregistration_document_received'));
        $this->assertSame(1, $this->events('reregistration_document_returned'));
        $this->assertSame(1, $this->events('reregistration_document_cleared'));
        $cleared = db_connect()->table('audit_logs')->where('event', 'reregistration_document_cleared')->get()->getRowArray();
        $this->assertSame('Kartu Keluarga: Salah pilih berkas', $cleared['description']);
        $this->assertSame('reregistration_documents', $cleared['subject_type']);

        // Withdrawn: originals are read only; an inactive type is refused.
        (new ReregistrationService())->withdraw($id, 'Pindah ke pesantren', $this->staffId);

        try {
            $originals->receive($id, $kk, $this->staffId);
            $this->fail('withdrawn re-registrations are read only');
        } catch (DomainException $e) {
            $this->assertStringContainsString('dihentikan', $e->getMessage());
        }

        model(DocumentTypeModel::class, false)->update($optional, ['is_active' => 0]);
        $this->expectException(DomainException::class);
        $originals->saveNote($id, $optional, 'x', $this->staffId);
    }

    public function testRowsShowWhatBerkasKnowsAndWhoDidWhat(): void
    {
        $reg  = $this->eligible();
        $id   = (int) $reg['id'];
        $akta = $this->type('Akta Kelahiran');
        $foto = $this->type('Pas Foto', false);
        db_connect()->table('student_documents')->insert([
            'registration_id' => $id, 'student_id' => $reg['student_id'], 'document_type_id' => $akta, 'status' => 'diterima',
            'received_at'     => '2027-01-10 09:00:00', 'received_by' => $this->staffId, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        (new PaperOriginals())->receive($id, $akta, $this->staffId);

        $rows = array_column((new PaperOriginals())->rows($id), null, 'typeId');
        $this->assertSame(['status' => 'diterima', 'received' => ['at' => '10 Januari 2027, 09.00 WIB', 'by' => 'Petugas panitia']], $rows[$akta]['berkas']);
        $this->assertSame('Petugas panitia', $rows[$akta]['received']['by']);
        $this->assertTrue($rows[$akta]['required']);
        $this->assertTrue($rows[$akta]['recorded']);
        $this->assertNull($rows[$foto]['received']);
        $this->assertFalse($rows[$foto]['required']);
        $this->assertSame('belum', $rows[$foto]['berkas']['status']);
    }

    public function testDemoSeederStartsOneReRegistrationOnce(): void
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'admin', 'email' => 'admin-demo@example.test', 'password' => 'Rahasia-Kuat-2027']));
        $first  = (int) $this->eligible()['id'];
        $second = (int) $this->eligible()['id'];
        $type   = $this->type('Akta Kelahiran');

        (new DemoSeeder(config('Database')))->run();
        (new DemoSeeder(config('Database')))->run();

        $this->assertSame(1, db_connect()->table('reregistrations')->countAllResults());
        $this->assertSame('dalam_proses', $this->rereg($first)['status']);
        $this->assertSame([], $this->rereg($second), 'the other accepted children stay untouched');
        $this->seeInDatabase('reregistration_documents', ['registration_id' => $first, 'document_type_id' => $type]);
        $this->assertSame('lengkap', $this->registration($first)['administration_status']);
    }
}
