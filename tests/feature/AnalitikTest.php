<?php

declare(strict_types=1);

use App\Models\UserModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Analitik\Libraries\VisitStats;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Analitik: counting through the global filter, the Pengunjung page and its
 * settings, the dashboard card and the public footer line.
 *
 * @internal
 */
final class AnalitikTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36';

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
        cache()->delete(VisitStats::FOOTER_CACHE_KEY);
    }

    private function makeUser(string $group): User
    {
        $users = model(UserModel::class, false);
        $users->save(new User(['username' => 'u' . $group, 'email' => $group . '@example.test', 'password' => 'Rahasia-Kuat-2027', 'full_name' => 'Petugas ' . $group]));
        $user = $users->findById($users->getInsertID());
        $user->addGroup($group);

        return $user;
    }

    private function visit(string $path, string $agent = self::BROWSER): void
    {
        $this->withHeaders(['User-Agent' => $agent])->get($path)->assertOK();
    }

    /**
     * @return array{page_views: int, visitors: int}
     */
    private function today(): array
    {
        $row = db_connect()->table('analytics_daily')->where('date', date('Y-m-d'))->get()->getRowArray();

        return ['page_views' => (int) ($row['page_views'] ?? 0), 'visitors' => (int) ($row['visitors'] ?? 0)];
    }

    public function testPublicPagesAreCounted(): void
    {
        $this->visit('/');
        $this->visit('panduan/calon-murid');
        $this->visit('/', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1');

        $this->assertSame(['page_views' => 3, 'visitors' => 2], $this->today(), 'the same browser counts once per day');
        $this->seeInDatabase('analytics_daily_pages', ['date' => date('Y-m-d'), 'path' => '', 'views' => 2]);
        $this->seeInDatabase('analytics_daily_pages', ['date' => date('Y-m-d'), 'path' => 'panduan/calon-murid', 'views' => 1]);
    }

    public function testBotsSignInAndStaffAreNotCounted(): void
    {
        $this->visit('/', 'Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)');
        $this->visit('/', '');
        $this->visit('masuk');
        $this->assertSame(['page_views' => 0, 'visitors' => 0], $this->today(), 'bots and sign-in');

        $admin = $this->makeUser('admin');
        // A signed-in browser always carries its session; withSession() stands in for the cookie.
        $this->actingAs($admin)->withSession()->withHeaders(['User-Agent' => self::BROWSER])->get('/')->assertOK();
        $this->withHeaders(['User-Agent' => self::BROWSER])->get('admin/pengunjung')->assertOK();

        $this->assertSame(['page_views' => 0, 'visitors' => 0], $this->today());
        $this->seeNumRecords(0, 'analytics_visitors', []);
    }

    public function testNothingIsCountedWhileTheModuleIsOff(): void
    {
        setting('Features.disabled', ['Analitik']);
        $this->resetServices();

        $this->visit('/');

        $this->assertSame(['page_views' => 0, 'visitors' => 0], $this->today());
    }

    public function testPageAccessByPermission(): void
    {
        $this->get('admin/pengunjung')->assertRedirectTo(site_url('masuk'));

        $panitia = $this->makeUser('panitia');
        $this->actingAs($panitia)->get('admin/pengunjung')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post('admin/pengunjung/pengaturan', ['showInFooter' => '0', 'retentionDays' => '90'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->assertTrue(setting('Analitik.showInFooter'));

        db_connect()->table('analytics_daily')->insert(['date' => date('Y-m-d'), 'page_views' => 7, 'visitors' => 3]);
        db_connect()->table('analytics_daily_pages')->insert(['date' => date('Y-m-d'), 'path' => 'tanya-jawab', 'views' => 7]);

        $this->assertInertia($this->actingAs($this->makeUser('admin'))->get('admin/pengunjung?rentang=7'), 'Analitik/Index', function (array $props): void {
            $this->assertSame('Pengunjung website', $props['title']);
            $this->assertSame(['visitors' => 3, 'views' => 7], $props['totals']['today']);
            $this->assertCount(7, $props['daily']);
            $this->assertSame(7, $props['range']);
            $this->assertSame([7], array_column(array_filter($props['ranges'], static fn (array $r): bool => $r['active']), 'days'));
            $this->assertSame([['path' => '/tanya-jawab', 'name' => 'Tanya jawab', 'views' => 7]], $props['pages']);
            $this->assertStringContainsString('3 pengunjung dan 7 halaman dibuka', $props['chartSummary']);
            $this->assertStringContainsString('tanpa menyimpan data pribadi', implode(' ', $props['t']['Analitik']['howItems']));
            $this->assertTrue($props['canSettings']);
            $this->assertSame(['showInFooter' => true, 'retentionDays' => 400], $props['settings']);
            $this->assertSame(site_url('admin/pengunjung/pengaturan'), $props['links']['action']);
        });

        $this->assertInertia($this->actingAs($this->makeUser('superadmin'))->get('admin/pengunjung?rentang=5'), 'Analitik/Index', function (array $props): void {
            $this->assertSame(30, $props['range'], 'an unknown range falls back to 30 days');
        });
    }

    public function testPetugasTesIsDenied(): void
    {
        $this->actingAs($this->makeUser('petugas_tes'))->get('admin/pengunjung')->assertRedirectTo(site_url('admin/akses-ditolak'));
    }

    public function testPimpinanReadsWithoutTheSettings(): void
    {
        db_connect()->table('analytics_daily')->insert(['date' => date('Y-m-d'), 'page_views' => 7, 'visitors' => 3]);
        $pimpinan = $this->makeUser('pimpinan');

        $this->assertInertia($this->actingAs($pimpinan)->get('admin/pengunjung'), 'Analitik/Index', function (array $props): void {
            $this->assertSame(3, $props['totals']['today']['visitors']);
            $this->assertCount(30, $props['daily']);
            $this->assertFalse($props['canSettings']);
            $this->assertNull($props['settings']);
            $this->assertNull($props['links']['action']);
        });

        $this->actingAs($pimpinan)->post('admin/pengunjung/pengaturan', ['showInFooter' => '0', 'retentionDays' => '90'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->assertTrue(setting('Analitik.showInFooter'));
    }

    public function testEmptyPage(): void
    {
        $this->assertInertia($this->actingAs($this->makeUser('admin'))->get('admin/pengunjung'), 'Analitik/Index', function (array $props): void {
            $this->assertSame(0, $props['totals']['total']['views']);
            $this->assertSame([], $props['pages']);
            $this->assertSame('Belum ada pengunjung', $props['t']['Analitik']['emptyTitle']);
            $this->assertStringContainsString('belum ada pengunjung', $props['chartSummary']);
        });
    }

    public function testInvalidSettingsComeBackAsFieldErrors(): void
    {
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->withHeaders($this->inertiaHeaders())
            ->post('admin/pengunjung/pengaturan', ['showInFooter' => '1', 'retentionDays' => '5'])
            ->assertRedirect();
        $this->assertArrayHasKey('retentionDays', session('errors') ?? []);
    }

    public function testSettingsAreSavedAndAudited(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->post('admin/pengunjung/pengaturan', ['showInFooter' => '1', 'retentionDays' => '5'])
            ->assertRedirect();
        $this->assertSame(400, (int) setting('Analitik.retentionDays'), 'below the minimum');

        $this->actingAs($admin)->post('admin/pengunjung/pengaturan', ['showInFooter' => '0', 'retentionDays' => '120'])
            ->assertRedirectTo(site_url('admin/pengunjung'));

        $this->assertFalse(setting('Analitik.showInFooter'));
        $this->assertSame(120, setting('Analitik.retentionDays'));
        $this->seeInDatabase('audit_logs', ['event' => 'settings_updated', 'subject_type' => 'settings', 'subject_id' => 'Analitik']);
    }

    public function testDashboardCardFollowsPermission(): void
    {
        // The dashboard home is a React page (overhaul stage 8): visitors come as the `visitors` prop.
        $page = $this->actingAs($this->makeUser('admin'))->get('admin');
        $this->assertSame(site_url('admin/pengunjung'), $this->inertiaPage($page)['props']['visitors']['url']);
        $this->assertCount(14, $this->inertiaPage($page)['props']['visitors']['days']);

        $_SESSION = [];
        $this->resetServices();
        $this->assertNull($this->inertiaPage($this->actingAs($this->makeUser('panitia'))->get('admin'))['props']['visitors']);
    }

    public function testFooterLineFollowsTheSetting(): void
    {
        db_connect()->table('analytics_daily')->insert(['date' => date('Y-m-d'), 'page_views' => 2500, 'visitors' => 1234]);

        $html = view('Modules\Analitik\Views\panels\public_footer', [], ['saveData' => false]);
        $this->assertStringContainsString('Pengunjung hari ini', $html);
        $this->assertStringContainsString('1.234', $html);

        setting('Analitik.showInFooter', false);
        $this->assertStringNotContainsString('Pengunjung hari ini', view('Modules\Analitik\Views\panels\public_footer', [], ['saveData' => false]));
        $this->assertStringNotContainsString('Pengunjung hari ini', module_panels('public_footer'));
    }
}
