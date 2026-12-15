<?php

declare(strict_types=1);

use App\Libraries\ApplicantAccess;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Models\StudentDocumentModel;
use Modules\Berkas\Services\DocumentService;
use Modules\Pendaftaran\Controllers\CekStatus;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pendaftaran\Services\RegistrationService;
use Tests\Support\Berkas\BerkasTestHelpers;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Applicant access without an account (overhaul stage 6, D-008, D-034): /cek-status with number + date of
 * birth (one generic error, throttled), the private link, the status page, the audited correction form,
 * re-upload when the committee asks and signing out.
 *
 * @internal
 */
final class CekStatusTest extends CIUnitTestCase
{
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
        Services::resetSingle('applicantAccess');
        $this->resetThrottle();
        $this->seedTypes();
    }

    protected function tearDown(): void
    {
        $this->removeStoredFiles();
        $this->clearUpload();
        $this->resetThrottle();
        setting()->forget('Kartu.availableWhen');
        parent::tearDown();
    }

    private function resetThrottle(): void
    {
        $throttler = service('throttler');

        foreach (['0.0.0.0', '127.0.0.1'] as $ip) {
            $throttler->remove(CekStatus::throttleKey($ip));
            $throttler->remove('cek-status-berkas-' . md5($ip));
            $throttler->remove('cek-status-tautan-' . md5($ip));
        }
    }

    private function grant(int $id): static
    {
        return $this->withSession([ApplicantAccess::SESSION_KEY => ['id' => $id, 'expires' => time() + 600]]);
    }

    private function grantedId(): ?int
    {
        $grant = session()->get(ApplicantAccess::SESSION_KEY);

        return is_array($grant) ? (int) $grant['id'] : null;
    }

    public function testCheckPageProps(): void
    {
        setting('Pendaftaran.numberFormat', '{YY}{G}{K}{NNN}');

        $this->assertInertia($this->get('cek-status'), 'Pendaftaran/CekStatus', function (array $props): void {
            $this->assertMatchesRegularExpression('/\A\d{2}11012\z/', $props['example']);
            $this->assertSame(site_url('cek-status'), $props['links']['action']);
            $this->assertArrayHasKey('number', $props['t']['CekStatus']);
        });

        setting()->forget('Pendaftaran.numberFormat');
    }

    public function testWrongNumberOrDateGivesOneMessage(): void
    {
        $row = $this->makeRegistration(['birth_date' => '2015-05-17']);

        $tries = [
            ['number' => 'XX' . $row['registration_number'], 'birth_date' => '2015-05-17'],
            ['number' => $row['registration_number'], 'birth_date' => '2015-05-18'],
            ['number' => 'XX', 'birth_date' => '2014-01-01'],
        ];
        $messages = [];

        foreach ($tries as $post) {
            $result = $this->post('cek-status', $post);
            $result->assertRedirectTo(site_url('cek-status'));
            $messages[] = session()->getFlashdata('check_error');
            $this->assertNull($this->grantedId());
        }

        $this->assertSame([lang('CekStatus.failed')], array_values(array_unique($messages)));
    }

    public function testRightNumberAndDateOpenTheStatusPage(): void
    {
        $row = $this->makeRegistration(['birth_date' => '2015-05-17']);

        $result = $this->post('cek-status', ['number' => ' ' . strtolower((string) $row['registration_number']) . ' ', 'birth_date' => '2015-05-17']);

        $result->assertRedirectTo(site_url('cek-status/data'));
        $this->assertSame((int) $row['id'], $this->grantedId());
        $this->seeInDatabase('audit_logs', ['event' => 'status_checked', 'subject_type' => 'registrations', 'subject_id' => (string) $row['id']]);

        // With access, /cek-status goes straight to the data.
        $this->grant((int) $row['id'])->get('cek-status')->assertRedirectTo(site_url('cek-status/data'));
    }

    public function testCheckIsThrottledEvenWithTheRightData(): void
    {
        $row      = $this->makeRegistration(['birth_date' => '2015-05-17']);
        $attempts = (int) setting('Pendaftaran.statusCheckAttempts');

        for ($i = 0; $i < $attempts; $i++) {
            $this->post('cek-status', ['number' => 'SALAH', 'birth_date' => '2015-05-17']);
        }

        $this->post('cek-status', ['number' => $row['registration_number'], 'birth_date' => '2015-05-17'])->assertRedirectTo(site_url('cek-status'));
        $this->assertSame(lang('CekStatus.throttled'), session()->getFlashdata('check_error'));
        $this->assertNull($this->grantedId());
    }

    public function testPrivateLinkHasItsOwnLimit(): void
    {
        $row      = $this->makeRegistration(['birth_date' => '2015-05-17']);
        $token    = (new RegistrationService())->renewPrivateLink((int) $row['id']);
        $attempts = (int) setting('Pendaftaran.statusCheckAttempts');

        // Used-up lookups on the same network do not block the link.
        for ($i = 0; $i < $attempts; $i++) {
            $this->post('cek-status', ['number' => 'SALAH', 'birth_date' => '2015-05-17']);
        }

        $this->get('tautan/' . $token)->assertRedirectTo(site_url('cek-status/data'));

        // Guessing links is limited too, at twice the lookup count.
        for ($i = 1; $i < $attempts * 2; $i++) {
            $this->get('tautan/' . str_repeat('B', 43));
        }

        $this->get('tautan/' . $token)->assertRedirectTo(site_url('cek-status'));
        $this->assertSame(lang('CekStatus.throttled'), session()->getFlashdata('check_error'));
    }

    public function testPrivateLink(): void
    {
        $row   = $this->makeRegistration();
        $token = (new RegistrationService())->renewPrivateLink((int) $row['id']);

        $this->get('tautan/' . $token)->assertRedirectTo(site_url('cek-status/data'));
        $this->assertSame((int) $row['id'], $this->grantedId());
        $this->seeInDatabase('audit_logs', ['event' => 'status_checked', 'subject_id' => (string) $row['id'], 'description' => 'Dibuka lewat tautan pribadi']);

        $_SESSION = [];
        Services::resetSingle('applicantAccess');
        $this->get('tautan/' . str_repeat('A', 43))->assertRedirectTo(site_url('cek-status'));
        $this->assertSame(lang('CekStatus.linkInvalid'), session()->getFlashdata('check_error'));
        $this->assertNull($this->grantedId());

        // A renewed link replaces the old one.
        (new RegistrationService())->renewPrivateLink((int) $row['id']);
        $this->get('tautan/' . $token)->assertRedirectTo(site_url('cek-status'));
    }

    public function testPagesNeedAccess(): void
    {
        foreach (['cek-status/data', 'cek-status/ubah'] as $path) {
            $this->get($path)->assertRedirectTo(site_url('cek-status'));
        }

        $this->post('cek-status/ubah', ['address' => 'Jl. Baru'])->assertRedirectTo(site_url('cek-status'));
        $this->post('cek-status/berkas', ['document_type_id' => '1'])->assertStatus(401);

        // A grant for a registration that no longer exists ends the access.
        $this->grant(999)->get('cek-status/data')->assertRedirectTo(site_url('cek-status'));
    }

    public function testStatusPageProps(): void
    {
        $wave = $this->makeWave(['test_schedule_pending' => 1]);
        $row  = $this->makeRegistration(['wave_id' => $wave, 'address' => 'Jl. Melati 7']);

        $result = $this->grant((int) $row['id'])->get('cek-status/data');

        $this->assertStringContainsString('no-store', $result->response()->getHeaderLine('Cache-Control'));
        $this->assertInertia($result, 'Pendaftaran/CekStatusData', function (array $props) use ($row): void {
            $this->assertSame($row['registration_number'], $props['registration']['number']);
            $this->assertFalse($props['registration']['cancelled']);
            $this->assertSame(['registration', 'documents', 'test', 'result', 'payment', 'equipment'], array_column($props['areas'], 'key'));
            // The result area reports 'none' while Pengumuman is on and nothing is announced (stage 13).
            $this->assertSame(['none', null, null], array_slice(array_column($props['areas'], 'status'), 3));
            $this->assertSame('registered', $props['areas'][0]['status']);
            $this->assertTrue($props['test']['pending']);
            $this->assertNull($props['test']['schedule']);
            $this->assertSame('available', $props['card']['state']);
            $this->assertSame(site_url('cek-status/kartu'), $props['card']['url']);
            $this->assertSame(site_url('cek-status/ubah'), $props['links']['edit']);
            $this->assertContains('address', array_column($props['contact'], 'field'));
            $this->assertNotContains('nik', array_column($props['contact'], 'field'));

            $foto = $this->documentProp($props['documents'], 'foto');
            $this->assertSame('upload', $foto['kind']);
            $this->assertTrue($foto['canUpload']);
            $this->assertNotEmpty(array_filter($props['documents'], static fn (array $d): bool => $d['kind'] === 'paper'));
        });

        // No hidden identity data on the page.
        foreach (['0101001', 'nik'] as $private) {
            $this->assertStringNotContainsString('"' . $private . '"', (string) $result->response()->getBody());
        }
    }

    public function testCardWaitsOrIsGoneWhenCancelled(): void
    {
        setting('Kartu.availableWhen', 'verified');
        $row = $this->makeRegistration();

        $this->assertInertia($this->grant((int) $row['id'])->get('cek-status/data'), 'Pendaftaran/CekStatusData', function (array $props): void {
            $this->assertSame(['state' => 'waits', 'url' => null], $props['card']);
        });

        $cancelled = $this->makeRegistration(['status' => 'cancelled']);

        $this->assertInertia($this->grant((int) $cancelled['id'])->get('cek-status/data'), 'Pendaftaran/CekStatusData', function (array $props): void {
            $this->assertSame('cancelled', $props['card']['state']);
            $this->assertNull($props['links']['edit']);
            $this->assertTrue($props['registration']['cancelled']);
        });
    }

    public function testParentsCorrectAddressAndContactAudited(): void
    {
        $row = $this->makeRegistration(['address' => 'Jl. Melati 7', 'village' => 'Jati', 'village_code' => '3319011001']);

        $this->assertInertia($this->grant((int) $row['id'])->get('cek-status/ubah'), 'Pendaftaran/CekStatusUbah', function (array $props): void {
            $this->assertArrayHasKey('address', $props['fields']);
            $this->assertArrayHasKey('contact_phone', $props['fields']);
            $this->assertArrayNotHasKey('full_name', $props['fields']);
            $this->assertSame('Jl. Melati 7', $props['values']['address']);
        });

        $result = $this->grant((int) $row['id'])->post('cek-status/ubah', [
            'address'             => 'Jl. Mawar  12',
            'village'             => 'Jati Wetan',
            'contact_phone'       => '0812-9999-0000',
            'contact_phone_owner' => 'mother',
            'full_name'           => 'Nama Lain',
            'nik'                 => '1111222233334444',
        ]);

        $result->assertRedirectTo(site_url('cek-status/data'));
        $this->assertSame(lang('CekStatus.saved'), session()->getFlashdata('message'));

        $saved = model(RegistrationModel::class, false)->withStudent((int) $row['id']);
        $this->assertSame('Jl. Mawar 12', $saved['address']);
        $this->assertSame('Jati Wetan', $saved['village']);
        $this->assertNull($saved['village_code']);
        $this->assertSame('081299990000', $saved['contact_phone']);
        $this->assertSame($row['full_name'], $saved['full_name']);
        $this->assertSame($row['nik'], $saved['nik']);

        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'students', 'subject_id' => (string) $row['student_id']]);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'registrations', 'subject_id' => (string) $row['id']]);
    }

    public function testEditRefusesBadValuesAndCancelledRegistrations(): void
    {
        $row = $this->makeRegistration();

        $result = $this->grant((int) $row['id'])->post('cek-status/ubah', ['address' => 'Jl. Melati 7', 'contact_phone' => '12345', 'contact_phone_owner' => 'mother']);

        $result->assertRedirectTo(site_url('cek-status/ubah'));
        $this->assertArrayHasKey('contact_phone', session()->getFlashdata('errors'));
        $this->assertSame($row['contact_phone'], model(RegistrationModel::class, false)->find((int) $row['id'])['contact_phone']);

        $cancelled = $this->makeRegistration(['status' => 'cancelled']);
        $this->grant((int) $cancelled['id'])->get('cek-status/ubah')->assertRedirectTo(site_url('cek-status/data'));
        $this->grant((int) $cancelled['id'])->post('cek-status/ubah', ['address' => 'Jl. Lain'])->assertRedirectTo(site_url('cek-status/data'));
    }

    public function testReuploadWhenTheCommitteeAsks(): void
    {
        $row  = $this->makeRegistration();
        $foto = $this->type('foto');
        $doc  = (new DocumentService())->upload($row, $foto, $this->tmpCopy('camera-rotated.jpg'), 'foto.jpg', null);

        // Waiting for the check: no new file.
        $this->fakeUpload('camera-rotated.jpg', 'baru.jpg');
        $this->grant((int) $row['id'])->post('cek-status/berkas', ['document_type_id' => (string) $foto['id']])->assertStatus(422);

        model(StudentDocumentModel::class, false)->update((int) $doc['id'], ['status' => 'perlu_diperbaiki', 'note' => 'Foto buram']);

        $this->assertInertia($this->grant((int) $row['id'])->get('cek-status/data'), 'Pendaftaran/CekStatusData', function (array $props): void {
            $foto = $this->documentProp($props['documents'], 'foto');
            $this->assertSame('perlu_diperbaiki', $foto['status']);
            $this->assertSame('Foto buram', $foto['note']);
            $this->assertTrue($foto['canUpload']);
        });

        $this->fakeUpload('camera-rotated.jpg', 'baru.jpg');
        $result = $this->grant((int) $row['id'])->post('cek-status/berkas', ['document_type_id' => (string) $foto['id']]);

        $result->assertStatus(200);
        $this->assertSame(lang('CekStatus.uploaded'), json_decode((string) $result->response()->getBody(), true)['message']);
        $this->assertNotSame('', $result->response()->getCookie('XSRF-TOKEN')?->getValue() ?? '');
        $this->assertSame('diunggah', model(StudentDocumentModel::class, false)->find((int) $doc['id'])['status']);
        $this->assertSame(2, db_connect()->table('student_document_versions')->where('student_document_id', $doc['id'])->countAllResults());

        // Paper documents are never uploaded here.
        $this->fakeUpload('sample.pdf', 'kk.pdf');
        $paper = model(DocumentTypeModel::class, false)->where('kind', 'paper')->first();
        $this->grant((int) $row['id'])->post('cek-status/berkas', ['document_type_id' => (string) $paper['id']])->assertStatus(422);
    }

    public function testSignOutEndsAccess(): void
    {
        $row = $this->makeRegistration();

        $this->grant((int) $row['id'])->post('cek-status/keluar')->assertRedirectTo(site_url('cek-status'));
        $this->assertNull($this->grantedId());
        $this->assertSame(lang('CekStatus.signedOut'), session()->getFlashdata('message'));
    }

    /**
     * @param list<array<string, mixed>> $documents
     *
     * @return array<string, mixed>
     */
    private function documentProp(array $documents, string $code): array
    {
        $type = $this->type($code);

        foreach ($documents as $document) {
            if ($document['id'] === (int) $type['id']) {
                return $document;
            }
        }

        $this->fail('Document ' . $code . ' is not on the page.');
    }
}
