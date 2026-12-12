<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Services\AdminDocuments;
use Modules\Berkas\Services\DocumentService;
use Modules\Pendaftaran\Models\RegistrationModel;
use Tests\Support\Berkas\BerkasTestHelpers;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Staff document work (overhaul stage 8, D-118): the queue of uploads, the file viewer, the committee's check,
 * paper receipt (never asked again), staff uploads, the links of the registration page and the roles (D-130).
 *
 * @internal
 */
final class BerkasPeriksaTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use BerkasTestHelpers;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
        $this->seedTypes();
        service('routes')->loadRoutes();
    }

    protected function tearDown(): void
    {
        $this->removeStoredFiles();
        parent::tearDown();
    }

    /**
     * A registration with an uploaded file for a type (status diunggah).
     *
     * @param array<string, mixed> $overrides
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>} registration and document
     */
    private function withUpload(string $code = 'foto', array $overrides = [], string $fixture = 'camera-rotated.jpg'): array
    {
        $registration = $this->makeRegistration($overrides);
        $document     = (new DocumentService())->upload($registration, $this->type($code), $this->tmpCopy($fixture), $code === 'foto' ? 'foto-saya.jpg' : 'surat.pdf', null);

        return [$registration, $document];
    }

    private function staff(string $group): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        return $user;
    }

    public function testQueueShowsWaitingUploadsOldestFirstWithFilters(): void
    {
        [$first, $firstDoc]   = $this->withUpload('foto', ['full_name' => 'Budi Santoso']);
        [$second, $secondDoc] = $this->withUpload('sk-aktif', ['full_name' => 'Citra Lestari'], 'sample.pdf');
        [, $checkedDoc]       = $this->withUpload('foto', ['full_name'     => 'Dewi Anggraini']);
        $staffId              = (int) $this->staff('panitia')->id;
        (new DocumentService())->verify($checkedDoc, 'diterima', '', $staffId);
        db_connect()->table('student_document_versions')->where('student_document_id', $secondDoc['id'])->update(['created_at' => '2020-01-01 08:00:00']);

        // A registration of another academic year never shows.
        $oldYear = $this->makeAcademicYear('2025/2026');
        $this->withUpload('foto', ['full_name' => 'Eko Lama', 'wave_id' => $this->makeWave(['academic_year_id' => $oldYear])]);

        $admin = $this->staff('admin');
        $names = static fn (array $props): array => array_column(array_column($props['documents']['data'], 'registration'), 'name');

        $this->assertInertia($this->actingAs($admin)->get('admin/berkas'), 'Berkas/Periksa', function (array $props) use ($names, $first, $firstDoc): void {
            $this->assertSame(['Citra Lestari', 'Budi Santoso'], $names($props));
            $row = $props['documents']['data'][1];
            $this->assertSame((int) $firstDoc['id'], $row['id']);
            $this->assertSame('diunggah', $row['status']);
            $this->assertSame('Menunggu diperiksa', $row['statusLabel']);
            $this->assertSame(site_url('admin/pendaftar/' . $first['id']), $row['registration']['url']);
            $this->assertSame(site_url('admin/berkas/' . $firstDoc['id'] . '/periksa'), $row['review']);
            $this->assertSame('foto-saya.jpg', $row['file']['name']);
            $this->assertSame(site_url('admin/berkas/' . $firstDoc['id'] . '/lihat'), $row['file']['url']);
            $this->assertTrue($row['file']['isImage']);
            $this->assertSame('Pas Foto', $row['type']['name']);
            $this->assertSame([], (array) $props['documents']['meta']['filters']);
            $this->assertNotContains('kk', array_column($props['filters']['types'], 'label'));
            $this->assertSame('Periksa Berkas', $props['title']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/berkas?filter[status]=semua'), 'Berkas/Periksa', function (array $props) use ($names): void {
            $this->assertSame(['Citra Lestari', 'Budi Santoso', 'Dewi Anggraini'], $names($props));
        });
        $this->assertInertia($this->actingAs($admin)->get('admin/berkas?filter[status]=diterima'), 'Berkas/Periksa', function (array $props) use ($names): void {
            $this->assertSame(['Dewi Anggraini'], $names($props));
        });
        $this->assertInertia($this->actingAs($admin)->get('admin/berkas?filter[jenis]=' . $this->type('foto')['id']), 'Berkas/Periksa', function (array $props) use ($names): void {
            $this->assertSame(['Budi Santoso'], $names($props));
        });
        $this->assertInertia($this->actingAs($admin)->get('admin/berkas?filter[gelombang]=' . $second['wave_id']), 'Berkas/Periksa', function (array $props) use ($names): void {
            $this->assertSame(['Citra Lestari'], $names($props));
        });
        $this->assertInertia($this->actingAs($admin)->get('admin/berkas?q=' . $first['registration_number']), 'Berkas/Periksa', function (array $props) use ($names): void {
            $this->assertSame(['Budi Santoso'], $names($props));
        });
        $this->assertInertia($this->actingAs($admin)->get('admin/berkas?q=citra&sort=-nama'), 'Berkas/Periksa', function (array $props) use ($names): void {
            $this->assertSame(['Citra Lestari'], $names($props));
        });
    }

    public function testViewerSendsTheFileInlineAndPrivately(): void
    {
        [$registration, $document] = $this->withUpload('sk-aktif', [], 'sample.pdf');

        $result = $this->actingAs($this->staff('pimpinan'))->get('admin/berkas/' . $document['id'] . '/lihat');
        $result->assertOK();
        $result->assertHeader('Content-Type', 'application/pdf');
        $result->assertHeader('Content-Disposition', 'inline; filename="sk-aktif-' . $registration['registration_number'] . '.pdf"');
        $result->assertHeader('X-Content-Type-Options', 'nosniff');
        $result->assertHeader('Cache-Control', 'private, no-store');
        $this->assertStringStartsWith('%PDF', (string) $result->response()->getBody());

        // An earlier version by its id; a version of another document is not found.
        $versionId = (int) $document['current_version_id'];
        (new DocumentService())->upload($registration, $this->type('sk-aktif'), $this->tmpCopy('sample.pdf'), 'baru.pdf', null);
        $this->actingAs($this->staff('panitia'))->get('admin/berkas/' . $document['id'] . '/lihat?versi=' . $versionId)->assertOK();
        [, $other] = $this->withUpload('foto');
        $this->actingAs($this->staff('panitia'))->get('admin/berkas/' . $other['id'] . '/lihat?versi=' . $versionId)->assertStatus(404);
    }

    public function testViewerIsNotFoundForUnknownDeletedOrMissingFiles(): void
    {
        $panitia = $this->staff('panitia');
        $this->actingAs($panitia)->get('admin/berkas/999999/lihat')->assertStatus(404);

        [$registration, $document] = $this->withUpload();
        @unlink(WRITEPATH . 'uploads/berkas/' . $document['file_path']);
        $this->actingAs($panitia)->get('admin/berkas/' . $document['id'] . '/lihat')->assertStatus(404);

        [$deleted, $deletedDoc] = $this->withUpload();
        model(RegistrationModel::class, false)->delete((int) $deleted['id']);
        $this->actingAs($panitia)->get('admin/berkas/' . $deletedDoc['id'] . '/lihat')->assertStatus(404);
        $this->assertSame((int) $registration['id'], (int) $document['registration_id']);
    }

    public function testVerifyNeedsANoteToRejectOrAskForAFix(): void
    {
        [$registration, $document] = $this->withUpload();
        $panitia                   = $this->staff('panitia');
        $url                       = 'admin/berkas/' . $document['id'] . '/periksa';

        $result = $this->actingAs($panitia)->post($url, ['status' => 'perlu_diperbaiki', 'note' => ' ']);
        $result->assertRedirect();
        $result->assertSessionHas('errors', ['note' => lang('Berkas.errNoteRequired')]);
        $this->seeInDatabase('student_documents', ['id' => $document['id'], 'status' => 'diunggah']);

        $this->actingAs($panitia)->post($url, ['status' => 'hilang'])->assertSessionHas('errors', ['status' => lang('Berkas.errVerdict')]);

        $result = $this->actingAs($panitia)->post($url, ['status' => 'perlu_diperbaiki', 'note' => 'Foto buram, mohon foto ulang.']);
        $result->assertSessionHas('message');
        $this->seeInDatabase('student_documents', ['id' => $document['id'], 'status' => 'perlu_diperbaiki', 'note' => 'Foto buram, mohon foto ulang.', 'verified_by' => $panitia->id]);
        $this->seeInDatabase('audit_logs', ['event' => 'document_verified', 'subject_type' => 'student_documents', 'subject_id' => $document['id'], 'user_id' => $panitia->id]);

        // A verdict may change; accepting needs no note and clears it.
        $this->actingAs($panitia)->post($url, ['status' => 'diterima'])->assertSessionHas('message', lang('Berkas.verified.diterima', ['Pas Foto', $registration['full_name']]));
        $this->seeInDatabase('student_documents', ['id' => $document['id'], 'status' => 'diterima', 'note' => null]);

        $this->actingAs($panitia)->post('admin/berkas/999999/periksa', ['status' => 'diterima'])->assertStatus(404);
    }

    public function testCancelledRegistrationCannotBeChanged(): void
    {
        [$registration, $document] = $this->withUpload();
        db_connect()->table('registrations')->where('id', $registration['id'])->update(['status' => 'cancelled']);
        $registration['status'] = 'cancelled';
        $panitia                = $this->staff('panitia');

        $this->actingAs($panitia)->post('admin/berkas/' . $document['id'] . '/periksa', ['status' => 'diterima'])->assertSessionHas('error', lang('Berkas.errCancelledStaff'));
        $this->actingAs($panitia)->post('admin/pendaftar/' . $registration['id'] . '/berkas/' . $this->type('kk')['id'] . '/terima')->assertSessionHas('error');
        $this->fakeUpload('camera-rotated.jpg', 'foto.jpg');
        $this->actingAs($panitia)->post('admin/pendaftar/' . $registration['id'] . '/berkas/' . $this->type('foto')['id'] . '/unggah')->assertSessionHas('error');
        $this->seeInDatabase('student_documents', ['id' => $document['id'], 'status' => 'diunggah']);

        $links = array_column(AdminDocuments::forRegistration($registration, $panitia), 'links');
        $this->assertSame([], array_filter(array_merge(...array_map('array_values', $links))));
    }

    public function testPaperIsReceivedOnceAndNeverAskedAgain(): void
    {
        $registration = $this->makeRegistration(['method' => 'dibantu']);
        $kk           = $this->type('kk');
        $panitia      = $this->staff('panitia');
        $url          = 'admin/pendaftar/' . $registration['id'] . '/berkas/' . $kk['id'] . '/terima';

        $this->actingAs($panitia)->post($url, ['received_at' => '2999-01-01'])->assertSessionHas('errors', ['received_at' => lang('Berkas.errReceivedDate')]);
        $this->actingAs($panitia)->post($url, ['received_at' => '2027-02-30'])->assertSessionHas('errors', ['received_at' => lang('Berkas.errReceivedDate')]);

        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $result    = $this->actingAs($panitia)->post($url, ['received_at' => $yesterday, 'note' => 'Fotokopi, asli sudah dilihat']);
        $result->assertSessionHas('message', lang('Berkas.received', ['Kartu Keluarga', $registration['full_name']]));
        $this->seeInDatabase('student_documents', ['registration_id' => $registration['id'], 'document_type_id' => $kk['id'], 'status' => 'diterima', 'received_by' => $panitia->id, 'received_at' => $yesterday . ' 00:00:00', 'receipt_note' => 'Fotokopi, asli sudah dilihat']);
        $this->assertSame(1, db_connect()->table('audit_logs')->where('event', 'document_received')->countAllResults());

        // A second receipt changes nothing.
        $this->actingAs($panitia)->post($url, ['note' => 'lagi'])->assertSessionHas('message', lang('Berkas.receivedAlready', ['Kartu Keluarga']));
        $this->assertSame(1, db_connect()->table('audit_logs')->where('event', 'document_received')->countAllResults());

        $row = $this->document(AdminDocuments::forRegistration($registration, $panitia), 'kk');
        $this->assertSame('diterima', $row['status']);
        $this->assertNull($row['links']['receive']);
        $this->assertSame('Fotokopi, asli sudah dilihat', $row['receiptNote']);
        $this->assertSame('Petugas panitia', $row['receivedBy']);
        $this->assertNotNull($row['receivedAt']);

        // Next year the same student registers again: the KK is never asked again.
        $nextYear = $this->makeAcademicYear('2028/2029');
        $again    = $this->makeRegistration(['student_id' => $registration['student_id'], 'wave_id' => $this->makeWave(['academic_year_id' => $nextYear])]);
        $row      = $this->document(AdminDocuments::forRegistration($again, $panitia), 'kk');
        $this->assertTrue($row['acceptedBefore']);
        $this->assertSame('diterima', $row['status']);
        $this->assertNull($row['links']['receive']);
        $this->actingAs($panitia)->post('admin/pendaftar/' . $again['id'] . '/berkas/' . $kk['id'] . '/terima')->assertSessionHas('message', lang('Berkas.receivedBefore', ['Kartu Keluarga']));
        $this->dontSeeInDatabase('student_documents', ['registration_id' => $again['id'], 'document_type_id' => $kk['id']]);

        // Uploads are not received on paper.
        $this->actingAs($panitia)->post('admin/pendaftar/' . $registration['id'] . '/berkas/' . $this->type('foto')['id'] . '/terima')->assertSessionHas('error', lang('Berkas.errNotPaper'));
    }

    public function testStaffUploadsOnTheApplicantsBehalf(): void
    {
        $registration = $this->makeRegistration();
        $panitia      = $this->staff('panitia');
        $foto         = $this->type('foto');
        $url          = 'admin/pendaftar/' . $registration['id'] . '/berkas/' . $foto['id'] . '/unggah';

        $this->actingAs($panitia)->post($url)->assertSessionHas('errors', ['berkas' => lang('Berkas.errNoFile')]);

        $this->fakeUpload('sample.pdf', 'foto.pdf');
        $this->actingAs($panitia)->post($url)->assertSessionHas('errors');
        $this->clearUpload();

        $this->fakeUpload('camera-rotated.jpg', 'foto-dari-wa.jpg');
        $this->actingAs($panitia)->post($url)->assertSessionHas('message', lang('Berkas.uploadedStaff', ['Pas Foto']));
        $document = model(StudentDocumentModel::class, false)->of((int) $registration['id'], (int) $foto['id']);
        $this->assertSame('diunggah', $document['status']);
        $this->assertSame((int) $panitia->id, (int) $document['uploaded_by']);
        $this->seeInDatabase('audit_logs', ['event' => 'document_uploaded', 'subject_id' => $document['id'], 'user_id' => $panitia->id]);

        $row = $this->document(AdminDocuments::forRegistration($registration, $panitia), 'foto');
        $this->assertSame('Petugas panitia', $row['file']['uploadedBy']);
        $this->assertSame(1, $row['versions']);

        $this->clearUpload();
        $this->fakeUpload('camera-rotated.jpg', 'kk.jpg');
        $this->actingAs($panitia)->post('admin/pendaftar/' . $registration['id'] . '/berkas/' . $this->type('kk')['id'] . '/unggah')->assertSessionHas('error', lang('Berkas.errPaperNoUpload'));
        $this->actingAs($panitia)->post('admin/pendaftar/999999/berkas/' . $foto['id'] . '/unggah')->assertStatus(404);
    }

    public function testDocumentsOfARegistrationCarryLinksPerPermission(): void
    {
        [$registration, $document] = $this->withUpload();
        $documents                 = AdminDocuments::forRegistration($registration, $this->staff('panitia'));

        $this->assertSame(array_map('strval', array_column(model(DocumentTypeModel::class, false)->active(), 'id')), array_column($documents, 'key'));
        $foto = $this->document($documents, 'foto');
        $this->assertSame((int) $document['id'], $foto['id']);
        $this->assertSame('upload', $foto['type']['kind']);
        $this->assertSame('image/*,.jpg,.jpeg,.png', $foto['type']['accept']);
        $this->assertSame(2048 * 1024, $foto['type']['maxBytes']);
        $this->assertSame('registration', $foto['due']);
        $this->assertSame(site_url('admin/berkas/' . $document['id'] . '/periksa'), $foto['links']['review']);
        $this->assertSame(site_url('admin/pendaftar/' . $registration['id'] . '/berkas/' . $foto['type']['id'] . '/unggah'), $foto['links']['upload']);
        $this->assertNull($foto['links']['receive']);
        $this->assertNull($foto['file']['uploadedBy']);

        $kk = $this->document($documents, 'kk');
        $this->assertNull($kk['id']);
        $this->assertSame('paper', $kk['type']['kind']);
        $this->assertSame('reregistration', $kk['due']);
        $this->assertSame('belum', $kk['status']);
        $this->assertNull($kk['file']);
        $this->assertSame(site_url('admin/pendaftar/' . $registration['id'] . '/berkas/' . $kk['type']['id'] . '/terima'), $kk['links']['receive']);
        $this->assertNull($kk['links']['upload']);

        $skAktif = $this->document($documents, 'sk-aktif');
        $this->assertNull($skAktif['links']['review']);

        // Read-only roles see the file but get no action.
        foreach (['pimpinan', 'bendahara'] as $group) {
            $read = AdminDocuments::forRegistration($registration, $this->staff($group));
            $this->assertNotNull($this->document($read, 'foto')['file']['url']);
            $this->assertSame([], array_filter(array_merge(...array_map(static fn (array $d): array => array_values($d['links']), $read))), $group);
        }
    }

    public function testRolesFollowD130(): void
    {
        [$registration, $document] = $this->withUpload();
        $kk                        = $this->type('kk');
        $actions                   = [
            ['post', 'admin/berkas/' . $document['id'] . '/periksa', ['status' => 'diterima']],
            ['post', 'admin/pendaftar/' . $registration['id'] . '/berkas/' . $kk['id'] . '/terima', []],
            ['post', 'admin/pendaftar/' . $registration['id'] . '/berkas/' . $this->type('foto')['id'] . '/unggah', []],
        ];

        foreach (['pimpinan', 'bendahara'] as $group) {
            $user = $this->staff($group);
            $this->actingAs($user)->get('admin/berkas/' . $document['id'] . '/lihat')->assertOK();
            $this->actingAs($user)->get('admin/berkas')->assertRedirectTo(site_url('admin/akses-ditolak'));

            foreach ($actions as [$method, $url, $data]) {
                $this->actingAs($user)->{$method}($url, $data)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        $tester = $this->staff('petugas_tes');
        $this->actingAs($tester)->get('admin/berkas/' . $document['id'] . '/lihat')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($tester)->get('admin/berkas')->assertRedirectTo(site_url('admin/akses-ditolak'));

        $_SESSION = [];
        $this->resetServices();
        service('routes')->loadRoutes();
        $this->get('admin/berkas')->assertRedirectTo(site_url('masuk'));
        $this->get('admin/berkas/' . $document['id'] . '/lihat')->assertRedirectTo(site_url('masuk'));
        $this->post('admin/berkas/' . $document['id'] . '/periksa', ['status' => 'diterima'])->assertRedirectTo(site_url('masuk'));

        $this->seeInDatabase('student_documents', ['id' => $document['id'], 'status' => 'diunggah']);
        $this->dontSeeInDatabase('student_documents', ['registration_id' => $registration['id'], 'document_type_id' => $kk['id']]);

        foreach (['admin', 'panitia'] as $group) {
            $this->assertInertia($this->actingAs($this->staff($group))->get('admin/berkas'), 'Berkas/Periksa');
        }
    }

    /**
     * @param list<array<string, mixed>> $documents
     *
     * @return array<string, mixed>
     */
    private function document(array $documents, string $code): array
    {
        foreach ($documents as $document) {
            if ($document['type']['code'] === $code) {
                return $document;
            }
        }

        $this->fail('No document ' . $code);
    }
}
