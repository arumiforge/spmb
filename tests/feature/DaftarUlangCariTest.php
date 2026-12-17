<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\DaftarUlang\Services\ReregistrationService;
use Modules\Kartu\Services\CardTokenService;
use Modules\Pendaftaran\Models\RegistrationModel;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * The re-registration desk (overhaul stage 15, D-127, D-160): who may open it, the lookup by registration number
 * (any letter case, spaces trimmed), card code and card address, the friendly reasons for children who cannot
 * re-register (no or draft result, reserve list, announcement still scheduled, cancelled, revoked card), and the
 * list of re-registrations in progress.
 *
 * @internal
 */
final class DaftarUlangCariTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;
    private int $slug  = 0;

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
     * @param array<string, mixed> $announcement
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>
     */
    private function withResult(array $announcement = [], array $result = [], array $registration = []): array
    {
        $reg = $this->makeRegistration($registration);
        $this->slug++;
        $id = (int) model(AnnouncementModel::class, false)->insert($announcement + [
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-cari-' . $this->slug,
            'title'            => 'Hasil',
            'body'             => 'Isi.',
            'status'           => 'published',
            'publish_at'       => Time::now()->subHours(1)->toDateTimeString(),
        ]);
        model(AdmissionResultModel::class, false)->insert($result + [
            'registration_id' => $reg['id'],
            'announcement_id' => $id,
            'outcome'         => 'diterima',
            'class_type_id'   => $this->regularClassId(),
            'status'          => 'published',
        ]);

        return $reg;
    }

    public function testRolesAndGuests(): void
    {
        $routes = [['get', 'admin/daftar-ulang'], ['post', 'admin/daftar-ulang/cari']];
        $denied = [$this->staff('petugas_tes'), $this->staff('bendahara'), $this->staff('pimpinan')];

        foreach ($routes as [$method, $url]) {
            $this->fresh();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        foreach (['panitia', 'admin', 'superadmin'] as $group) {
            $this->fresh();
            $response = $this->actingAs($this->staff($group))->get('admin/daftar-ulang');
            $response->assertOK();
            $this->assertStringContainsString('no-store', $response->response()->getHeaderLine('Cache-Control'));
        }
    }

    public function testFindsByNumberCardCodeAndCardAddress(): void
    {
        $reg     = $this->withResult();
        $id      = (int) $reg['id'];
        $panitia = $this->staff('panitia');
        $token   = (new CardTokenService())->tokenFor($id);
        $target  = site_url('admin/daftar-ulang/' . $id);

        foreach ([
            '  ' . strtolower((string) $reg['registration_number']) . ' ',
            $token,
            site_url('kartu/' . $token),
            'https://sekolah.example/kartu/' . $token . '?utm=qr',
        ] as $input) {
            $this->actingAs($panitia)->post('admin/daftar-ulang/cari', ['kode' => $input])->assertRedirectTo($target);
        }
    }

    public function testExplainsWhyAChildCannotReRegister(): void
    {
        $panitia = $this->staff('panitia');
        $future  = Time::now()->addDays(2);
        $cases   = [
            'draft result'       => [$this->withResult([], ['status' => 'draft', 'announcement_id' => null]), 'Belum ada hasil seleksi yang diumumkan.'],
            'no result'          => [$this->makeRegistration(), 'Belum ada hasil seleksi yang diumumkan.'],
            'reserve list'       => [$this->withResult([], ['outcome' => 'cadangan', 'class_type_id' => null]), 'Hasil seleksi: Cadangan.'],
            'future publication' => [$this->withResult(['status' => 'approved', 'publish_at' => $future->toDateTimeString()], ['status' => 'approved']), 'Hasil seleksi baru diumumkan pada'],
            'cancelled'          => [$this->withResult([], [], ['status' => 'cancelled']), 'Pendaftaran dibatalkan.'],
        ];

        foreach ($cases as $case => [$reg, $reason]) {
            $result = $this->actingAs($panitia)->post('admin/daftar-ulang/cari', ['kode' => $reg['registration_number']]);
            $result->assertRedirectTo(site_url('admin/daftar-ulang'));
            $errors = session('errors');
            $this->assertStringContainsString((string) $reg['full_name'] . ' (' . $reg['registration_number'] . ') belum bisa daftar ulang.', $errors['kode'], $case);
            $this->assertStringContainsString($reason, $errors['kode'], $case);
        }
    }

    public function testUnknownEmptyDeletedAndRevokedCards(): void
    {
        $panitia = $this->staff('panitia');
        $deleted = $this->withResult();
        model(RegistrationModel::class, false)->delete($deleted['id']);
        $renewed = $this->withResult();
        $old     = (new CardTokenService())->tokenFor((int) $renewed['id']);
        (new CardTokenService())->renew((int) $renewed['id'], (int) $panitia->id);

        $cases = [
            ''                                       => 'Ketik nomor pendaftaran atau pindai kartu dulu.',
            'TIDAK-ADA'                              => 'Nomor pendaftaran atau kartu tidak ditemukan.',
            (string) $deleted['registration_number'] => 'Nomor pendaftaran atau kartu tidak ditemukan.',
            site_url('kartu/' . str_repeat('x', 43)) => 'Nomor pendaftaran atau kartu tidak ditemukan.',
            $old                                     => 'Kartu ini sudah tidak berlaku',
            str_repeat('a', 400)                     => 'tidak ditemukan',
        ];

        foreach ($cases as $input => $message) {
            $this->actingAs($panitia)->post('admin/daftar-ulang/cari', ['kode' => (string) $input])->assertRedirectTo(site_url('admin/daftar-ulang'));
            $this->assertStringContainsString($message, session('errors')['kode']);
        }
    }

    public function testListsReRegistrationsInProgressNewestFirst(): void
    {
        $service = new ReregistrationService();
        $staff   = $this->staff('panitia');
        $ids     = [];

        for ($n = 0; $n < 12; $n++) {
            $ids[$n] = (int) $this->withResult()['id'];
            $service->start($ids[$n], (int) $staff->id);
            db_connect()->table('reregistrations')->where('registration_id', $ids[$n])->update(['started_at' => sprintf('2027-03-01 08:%02d:00', $n)]);
        }

        // Not listed: not started, withdrawn, another year, no longer eligible.
        $this->withResult();
        $service->withdraw($ids[11], 'Pindah sekolah', (int) $staff->id);
        $older = $this->withResult([], [], ['wave_id' => $this->makeWave(['academic_year_id' => $this->makeAcademicYear('2026/2027')])]);
        $service->start((int) $older['id'], (int) $staff->id);
        db_connect()->table('admission_results')->where('registration_id', $ids[10])->update(['outcome' => 'cadangan']);

        $this->assertInertia($this->actingAs($staff)->get('admin/daftar-ulang'), 'DaftarUlang/Cari', function (array $props) use ($ids): void {
            $this->assertSame(array_reverse(array_slice($ids, 0, 10)), array_column($props['inProgress'], 'id'));
            $this->assertSame('Dimulai 1 Maret 2027, 08.09 WIB', 'Dimulai ' . $props['inProgress'][0]['startedAt']);
            $this->assertSame(site_url('admin/daftar-ulang/' . $ids[9]), $props['inProgress'][0]['url']);
            $this->assertSame(site_url('admin/daftar-ulang/cari'), $props['links']['find']);
            $this->assertSame('Daftar Ulang', $props['breadcrumbs'][1]['label']);
            $this->assertArrayHasKey('lookup', $props['t']['DaftarUlang']);
        });
    }
}
