<?php

declare(strict_types=1);

use App\Libraries\ModuleRegistry;
use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Pengumuman\Models\AdmissionResultModel;
use Modules\Pengumuman\Models\AnnouncementModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * The "Daftar ulang" card of the dashboard home (overhaul stage 15, D-160): only for users with daftar-ulang.view
 * or daftar-ulang.proses while the DaftarUlang module is on, with the current year's counts and links.
 *
 * @internal
 */
final class DashboardDaftarUlangTest extends CIUnitTestCase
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
        $this->fresh();
    }

    protected function tearDown(): void
    {
        $this->fresh();
        Services::resetSingle('modules');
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

    private function accepted(): int
    {
        $announcement = (int) model(AnnouncementModel::class, false)->insert([
            'academic_year_id' => $this->currentYearId(),
            'kind'             => 'result',
            'slug'             => 'hasil-' . bin2hex(random_bytes(3)),
            'title'            => 'Hasil Seleksi',
            'body'             => 'Isi.',
            'status'           => 'published',
            'publish_at'       => Time::now()->subHours(1)->toDateTimeString(),
        ]);
        $row = $this->makeRegistration();
        model(AdmissionResultModel::class, false)->insert([
            'registration_id' => $row['id'], 'outcome' => 'diterima', 'class_type_id' => $this->regularClassId(),
            'status'          => 'published', 'announcement_id' => $announcement,
        ]);

        return (int) $row['id'];
    }

    public function testCardForStaffWhoSeeOrProcessReregistration(): void
    {
        $done = $this->accepted();
        $this->accepted();
        $this->makeRegistration();
        db_connect()->table('registrations')->where('id', $done)->update(['reregistration_status' => 'sudah', 'interview_status' => 'selesai']);

        $this->assertInertia($this->actingAs($this->staff('panitia'))->get('admin'), 'App/Dashboard', function (array $props): void {
            $card = $props['reregistration'];
            $this->assertSame('2027/2028', $card['year']);
            $this->assertSame(2, $card['total']);
            $this->assertSame(1, $card['interviewDone']);
            $this->assertSame(['belum', 'dalam_proses', 'sudah', 'mengundurkan_diri', 'batal'], array_column($card['statuses'], 'value'));
            $this->assertSame([1, 0, 1, 0, 0], array_column($card['statuses'], 'count'));
            $this->assertSame('Sudah daftar ulang', $card['statuses'][2]['label']);
            $this->assertSame(site_url('admin/daftar-ulang/data') . '?filter%5Bstatus%5D=sudah', $card['statuses'][2]['url']);
            $this->assertSame(['list' => site_url('admin/daftar-ulang/data'), 'lookup' => site_url('admin/daftar-ulang')], $card['links']);
            $this->assertSame('Daftar ulang', $props['t']['Dasbor']['reregistration']['title']);
        });

        $this->fresh();
        $this->assertInertia($this->actingAs($this->staff('pimpinan'))->get('admin'), 'App/Dashboard', function (array $props): void {
            $this->assertSame(2, $props['reregistration']['total']);
            $this->assertNull($props['reregistration']['links']['lookup'], 'pimpinan only reads');
            $this->assertSame(site_url('admin/daftar-ulang/data'), $props['reregistration']['links']['list']);
        });
    }

    public function testNoCardWithoutPermissionOrModule(): void
    {
        $this->accepted();

        foreach (['petugas_tes', 'bendahara', 'petugas_perlengkapan'] as $group) {
            $this->fresh();
            $this->assertInertia($this->actingAs($this->staff($group))->get('admin'), 'App/Dashboard', function (array $props) use ($group): void {
                $this->assertNull($props['reregistration'], $group);
            });
        }

        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', config('Features')->core, ['DaftarUlang']));
        $this->fresh();
        $this->assertInertia($this->actingAs($this->staff('admin'))->get('admin'), 'App/Dashboard', function (array $props): void {
            $this->assertNull($props['reregistration'], 'module off');
            $this->assertNotNull($props['registrations'], 'other blocks stay');
        });
    }
}
