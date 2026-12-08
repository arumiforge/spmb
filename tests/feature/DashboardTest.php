<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Services\RegistrationService;
use Modules\Pendaftaran\Services\RegistrationStats;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\PendaftaranFixtures;
use Tests\Support\ViewerAccounts;

/**
 * Dashboard registration counts (total, today, per wave, method, documents).
 *
 * @internal
 */
final class DashboardTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use PendaftaranFixtures;
    use ViewerAccounts;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resetVisitor();
    }

    protected function tearDown(): void
    {
        $this->forgetPendaftaranSettings();
        $this->resetVisitor();
        parent::tearDown();
    }

    public function testEmptyDashboard(): void
    {
        $result = $this->actingAs($this->makeUser('panitia'))->get('admin');

        $result->assertOK();
        $result->assertSee('Total Pendaftar');
        $result->assertSee('Belum ada pendaftar');
    }

    public function testCountsAndPermissions(): void
    {
        $wave = $this->makeWave(['name' => 'Gelombang Satu', 'quota' => 10]);
        $a    = $this->makeRegistration(['wave_id' => $wave, 'method' => 'mandiri']);
        $this->makeRegistration(['wave_id' => $wave, 'method' => 'dibantu', 'channel' => 'admin']);
        $c = $this->makeRegistration(['wave_id' => $wave, 'method' => 'dibantu', 'channel' => 'admin']);
        (new RegistrationService())->changeStatus((int) $c['id'], 'cancelled');
        db_connect()->table('registrations')->where('id', $a['id'])->update(['document_status' => 'complete']);

        $stats = (new RegistrationStats())->summary();
        $this->assertSame(2, $stats['total']);
        $this->assertSame(2, $stats['today']);
        $this->assertSame(1, $stats['online'], 'mandiri');
        $this->assertSame(1, $stats['offline'], 'dibantu');
        $this->assertSame(1, $stats['complete']);
        $this->assertSame([['name' => 'Gelombang Satu', 'starts_on' => date('Y-m-d', strtotime('-10 days')), 'ends_on' => date('Y-m-d', strtotime('+10 days')), 'quota' => 10, 'count' => 2]], $stats['waves']);
        $this->assertSame(0, $stats['noWave']);

        $page = $this->actingAs($this->viewer('lihat'))->get('admin');
        $page->assertSee('Pendaftar per gelombang');
        $page->assertSee('2 / 10 kuota');
        $page->assertSee('Daftar sendiri');
        $page->assertSee('Dibantu di sekolah');
    }
}
