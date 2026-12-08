<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Models\StudentDocumentVersionModel;
use Modules\Berkas\Models\UploadDraftModel;
use Modules\Berkas\Services\DocumentService;
use Modules\Berkas\Services\UploadDrafts;
use Modules\Berkas\Services\UploadRejected;
use Modules\Pendaftaran\Models\RegistrationModel;
use Tests\Support\Berkas\BerkasTestHelpers;
use Tests\Support\Database\FastDatabase;

/**
 * Documents of a registration (D-118): uploads with versions, the committee's check, paper receipt
 * that is never asked again, upload drafts of the form and their clean-up.
 *
 * @internal
 */
final class BerkasDocumentServiceTest extends CIUnitTestCase
{
    use BerkasTestHelpers;
    use FastDatabase;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetServices();
        $this->seedTypes();
    }

    protected function tearDown(): void
    {
        $this->removeStoredFiles();
        parent::tearDown();
    }

    public function testUploadKeepsEveryVersionAndTheCheckSetsTheStatus(): void
    {
        $registration = $this->makeRegistration();
        $foto         = $this->type('foto');
        $service      = new DocumentService();
        $staff        = (int) $this->makeStaff('panitia')->id;

        $first  = $service->upload($registration, $foto, $this->tmpCopy('camera-rotated.jpg'), 'foto.jpg', null);
        $second = $service->upload($registration, $foto, $this->tmpCopy('camera-rotated.jpg'), 'foto-baru.jpg', null);

        $this->assertSame($first['id'], $second['id']);
        $this->assertSame('diunggah', $second['status']);
        $versions = model(StudentDocumentVersionModel::class)->forDocument((int) $second['id']);
        $this->assertCount(2, $versions);
        $this->assertSame((int) $versions[1]['id'], (int) $second['current_version_id']);
        $this->assertSame(64, strlen((string) $versions[1]['sha256']));
        $this->assertSame((int) $registration['student_id'], (int) $second['student_id']);
        $this->seeInDatabase('audit_logs', ['event' => 'document_replaced', 'subject_type' => 'student_documents', 'subject_id' => $second['id']]);
        // The letter from the SD/MI is still missing.
        $this->assertSame('incomplete', $this->documentStatus($registration));

        try {
            $service->verify($second, 'perlu_diperbaiki', ' ', $staff);
            $this->fail('A request to fix without a note was accepted.');
        } catch (UploadRejected $e) {
            $this->assertSame(lang('Berkas.errNoteRequired'), $e->getMessage());
        }

        $checked = $service->verify($second, 'diterima', '', $staff);
        $this->assertSame(['diterima', $staff], [$checked['status'], (int) $checked['verified_by']]);
        $service->upload($registration, $this->type('sk-aktif'), $this->tmpCopy('sample.pdf'), 'surat.pdf', null);
        $this->assertSame('pending', $this->documentStatus($registration));
        $this->seeInDatabase('registration_history', ['registration_id' => $registration['id'], 'area' => 'document_status', 'to_value' => 'pending']);

        // The applicant may not replace an accepted document.
        $this->expectException(UploadRejected::class);
        $service->upload($registration, $foto, $this->tmpCopy('camera-rotated.jpg'), 'lagi.jpg', null);
    }

    public function testPaperReceiptIsRecordedOnceAndNeverAskedAgainNextYear(): void
    {
        $registration = $this->makeRegistration(['method' => 'dibantu']);
        $kk           = $this->type('kk');
        $service      = new DocumentService();
        $staff        = (int) $this->makeStaff('panitia')->id;

        $received = $service->receivePaper($registration, $kk, $staff, 'Fotokopi dilegalisir', '2027-01-10 09:00:00');
        $this->assertSame(['diterima', '2027-01-10 09:00:00', $staff, 'Fotokopi dilegalisir'], [$received['status'], $received['received_at'], (int) $received['received_by'], $received['receipt_note']]);
        $this->assertNull($received['current_version_id']);
        $this->seeInDatabase('audit_logs', ['event' => 'document_received', 'subject_type' => 'student_documents', 'subject_id' => $received['id']]);

        $again = $service->receivePaper($registration, $kk, $staff, 'Kedua kali', '2027-02-01 09:00:00');
        $this->assertSame('2027-01-10 09:00:00', $again['received_at']);

        try {
            $service->receivePaper($registration, $this->type('foto'), $staff);
            $this->fail('An upload type was received as paper.');
        } catch (UploadRejected) {
            // expected
        }

        // The same student registers again in another year: the KK counts as accepted.
        $nextYear = $this->makeAcademicYear('2028/2029', ['status' => 'draft']);
        $wave     = $this->makeWave(['academic_year_id' => $nextYear, 'number' => 1]);
        $later    = $this->makeRegistration(['student_id' => $registration['student_id'], 'academic_year_id' => $nextYear, 'wave_id' => $wave]);
        $this->assertContains((int) $kk['id'], model(StudentDocumentModel::class)->acceptedTypesOfStudent((int) $later['student_id']));
    }

    public function testDraftsBecomeDocumentsAndExpiredOnesAreCleanedUp(): void
    {
        $drafts = new UploadDrafts();
        $token  = UploadDrafts::newToken();
        $foto   = $this->type('foto');
        $letter = $this->type('sk-aktif');

        $this->assertSame(['foto', 'sk-aktif'], array_column($drafts->missing($token), 'code'));

        $drafts->store($token, $foto, $this->tmpCopy('camera-rotated.jpg'), 'foto.jpg');
        $drafts->store($token, $foto, $this->tmpCopy('camera-rotated.jpg'), 'foto-lain.jpg');
        $drafts->store($token, $letter, $this->tmpCopy('sample.pdf'), 'surat.pdf');
        $this->assertSame([], $drafts->missing($token));
        $this->assertSame(2, model(UploadDraftModel::class)->countAllResults());
        $this->dontSeeInDatabase('upload_drafts', ['draft_token' => $token]);

        try {
            $drafts->store($token, $this->type('kk'), $this->tmpCopy('sample.pdf'), 'kk.pdf');
            $this->fail('A paper type was taken as a form upload.');
        } catch (UploadRejected) {
            // expected
        }

        $registration = $this->makeRegistration();
        $this->assertSame(2, $drafts->attach($token, $registration));
        $this->assertSame(0, model(UploadDraftModel::class)->countAllResults());
        $documents = model(StudentDocumentModel::class)->forRegistration((int) $registration['id']);
        $this->assertSame('foto-lain.jpg', $documents[(int) $foto['id']]['original_name']);
        $this->assertSame('diunggah', $documents[(int) $letter['id']]['status']);

        // An abandoned form: its draft expires and the command removes row and file.
        $old  = $drafts->store(UploadDrafts::newToken(), $foto, $this->tmpCopy('camera-rotated.jpg'), 'lama.jpg');
        $file = WRITEPATH . 'uploads/berkas/' . $old['file_path'];
        model(UploadDraftModel::class)->update($old['id'], ['expires_at' => date('Y-m-d H:i:s', time() - 60)]);
        $this->assertFileExists($file);

        command('spmb:bersihkan-draf');

        $this->assertFileDoesNotExist($file);
        $this->dontSeeInDatabase('upload_drafts', ['id' => $old['id']]);
        $this->assertFileExists(WRITEPATH . 'uploads/berkas/' . $documents[(int) $foto['id']]['file_path']);
    }

    /**
     * @param array<string, mixed> $registration
     */
    private function documentStatus(array $registration): string
    {
        return (string) model(RegistrationModel::class)->find($registration['id'])['document_status'];
    }
}
