<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;
use Tests\Support\ViewerAccounts;

/**
 * Pengaturan → Tahun Ajaran (React page Pendaftaran/Pengaturan/TahunAjaran, overhaul stage 4).
 *
 * @internal
 */
final class PengaturanTahunAjaranTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;
    use ViewerAccounts;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
    }

    public function testPermissions(): void
    {
        $this->get('admin/pengaturan/tahun-ajaran')->assertRedirectTo(site_url('masuk'));
        $this->post('admin/pengaturan/tahun-ajaran', ['code' => '2030/2031'])->assertRedirectTo(site_url('masuk'));

        $panitia = $this->makeStaff('panitia');
        $this->actingAs($panitia)->get('admin/pengaturan/tahun-ajaran')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post('admin/pengaturan/tahun-ajaran', ['code' => '2030/2031', 'status' => 'draft'])
            ->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->dontSeeInDatabase('academic_years', ['code' => '2030/2031']);

        $this->assertInertia($this->actingAs($this->viewer('atur1', ['pengaturan.pendaftaran']))->get('admin/pengaturan/tahun-ajaran'), 'Pendaftaran/Pengaturan/TahunAjaran');
    }

    public function testListsYearsWithCounts(): void
    {
        $this->makeWave();
        $this->makeAcademicYear('2028/2029');

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/pengaturan/tahun-ajaran'), 'Pendaftaran/Pengaturan/TahunAjaran', function (array $props): void {
            $this->assertSame('Tahun Ajaran', $props['title']);
            $this->assertSame('Tahun Ajaran', $props['breadcrumbs'][2]['label']);
            $this->assertSame(['2028/2029', '2027/2028'], array_column($props['years'], 'code'));
            [$next, $current] = $props['years'];
            $this->assertTrue($current['is_current']);
            $this->assertSame(1, $current['waves']);
            $this->assertFalse($current['deletable']);
            $this->assertTrue($next['deletable']);
            $this->assertSame('draft', $next['status']);
            $this->assertSame('2029/2030', $props['suggested']);
            $this->assertSame(site_url('admin/pengaturan/tahun-ajaran'), $props['create_url']);
            $this->assertArrayHasKey('years', $props['t']['Pendaftaran']);
        });
    }

    public function testCreatesAYearWithTheDefaultName(): void
    {
        $result = $this->actingAs($this->makeStaff('admin'))->post('admin/pengaturan/tahun-ajaran', [
            'code' => '2028/2029', 'name' => '', 'starts_on' => '2028-07-13', 'ends_on' => '2029-06-30', 'status' => 'draft',
        ]);
        $result->assertRedirectTo(site_url('admin/pengaturan/tahun-ajaran'));
        $result->assertSessionHas('message');

        $this->seeInDatabase('academic_years', ['code' => '2028/2029', 'name' => 'Tahun Ajaran 2028/2029', 'starts_on' => '2028-07-13', 'is_current' => 0]);
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'academic_years']);
    }

    public function testRefusesWrongCodesDatesAndDuplicates(): void
    {
        $admin = $this->makeStaff('admin');

        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran', ['code' => '2028/2030', 'status' => 'draft'])->assertSessionHas('errors');
        $this->assertSame(lang('Pendaftaran.years.codeInvalid'), session('errors')['code']);

        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran', ['code' => '2027/2028', 'status' => 'draft']);
        $this->assertSame(lang('Pendaftaran.years.codeTaken', ['2027/2028']), session('errors')['code']);

        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran', ['code' => '2028/2029', 'starts_on' => '2029-01-01', 'ends_on' => '2028-12-31', 'status' => 'draft']);
        $this->assertSame(lang('Pendaftaran.years.endsBeforeStarts'), session('errors')['ends_on']);

        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran', ['code' => '2028/2029', 'status' => 'closed']);
        $this->assertArrayHasKey('status', session('errors'));

        $this->dontSeeInDatabase('academic_years', ['code' => '2028/2029']);
    }

    public function testUpdatesAYearButNeverArchivesTheCurrentOne(): void
    {
        $admin   = $this->makeStaff('admin');
        $current = $this->currentYearId();

        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran/' . $current, ['code' => '2027/2028', 'name' => 'TA 27/28', 'status' => 'archived']);
        $this->assertSame(lang('Pendaftaran.years.currentCannotArchive'), session('errors')['status']);

        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran/' . $current, ['code' => '2027/2028', 'name' => 'TA 27/28', 'status' => 'active'])
            ->assertRedirectTo(site_url('admin/pengaturan/tahun-ajaran'));
        $this->seeInDatabase('academic_years', ['id' => $current, 'name' => 'TA 27/28']);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'academic_years', 'subject_id' => (string) $current]);

        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran/99999', ['code' => '2040/2041', 'status' => 'draft'])->assertSessionHas('error');
    }

    public function testMakesExactlyOneYearCurrent(): void
    {
        $old  = $this->currentYearId();
        $next = $this->makeAcademicYear('2028/2029');

        $result = $this->actingAs($this->makeStaff('admin'))->post('admin/pengaturan/tahun-ajaran/' . $next . '/jadikan-aktif');
        $result->assertRedirectTo(site_url('admin/pengaturan/tahun-ajaran'));
        $result->assertSessionHas('message');

        $this->assertSame(1, model(AcademicYearModel::class, false)->where('is_current', 1)->countAllResults());
        $this->seeInDatabase('academic_years', ['id' => $next, 'is_current' => 1, 'status' => 'active']);
        $this->seeInDatabase('academic_years', ['id' => $old, 'is_current' => 0]);
        $this->assertSame('2028/2029', AcademicYearModel::currentCode());
        $this->seeInDatabase('audit_logs', ['event' => 'academic_year_current', 'subject_id' => (string) $next]);
    }

    public function testDeletesOnlyUnusedYears(): void
    {
        $admin  = $this->makeStaff('admin');
        $unused = $this->makeAcademicYear('2029/2030');
        $used   = $this->makeAcademicYear('2028/2029');
        $this->makeWave(['academic_year_id' => $used, 'opens_at' => '2028-01-01 08:00:00', 'closes_at' => '2028-02-01 23:59:59']);

        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran/' . $used . '/hapus')->assertSessionHas('error', lang('Pendaftaran.years.inUse', ['2028/2029']));
        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran/' . $this->currentYearId() . '/hapus')->assertSessionHas('error', lang('Pendaftaran.years.deleteCurrent'));
        $this->seeInDatabase('academic_years', ['id' => $used]);

        $this->actingAs($admin)->post('admin/pengaturan/tahun-ajaran/' . $unused . '/hapus')->assertSessionHas('message');
        $this->dontSeeInDatabase('academic_years', ['id' => $unused]);
        $this->seeInDatabase('audit_logs', ['event' => 'purged', 'subject_type' => 'academic_years', 'subject_id' => (string) $unused]);
    }
}
