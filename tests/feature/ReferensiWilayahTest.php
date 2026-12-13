<?php

declare(strict_types=1);

use CodeIgniter\Config\Factories;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Referensi;
use Modules\Pendaftaran\Models\StudentModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Referensi\ReferensiFixtures;
use Tests\Support\Referensi\RegionFixtures;

/**
 * Public region lookups (/wilayah/daftar, /wilayah/cari), Sekolah Asal →
 * Alamat pendaftar and the school's own region in Identitas Sekolah (D-111).
 *
 * @internal
 */
final class ReferensiWilayahTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use ReferensiFixtures;
    use RegionFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->forgetSignedInUser();
        $this->forgetRegionSettings();
        cache()->clean();
        $this->loadRegions();
    }

    protected function tearDown(): void
    {
        Factories::reset('config');
        $this->forgetRegionSettings();
        cache()->clean();
        parent::tearDown();
    }

    public function testChildrenAreJsonAndCachedByTheBrowser(): void
    {
        $provinces = $this->get('wilayah/daftar');
        $provinces->assertOK();
        $this->assertStringContainsString('application/json', $provinces->response()->getHeaderLine('Content-Type'));
        $this->assertStringContainsString('max-age=86400', $provinces->response()->getHeaderLine('Cache-Control'));
        $this->assertCount(38, json_decode($provinces->getJSON(), true));

        $kudus = json_decode($this->get('wilayah/daftar?induk=33.19')->getJSON(), true);
        $this->assertContains(['code' => '33.19.03', 'name' => 'Jati', 'label' => 'Jati'], $kudus);

        $regencies = json_decode($this->get('wilayah/daftar?induk=33')->getJSON(), true);
        $this->assertContains(['code' => '33.19', 'name' => 'Kabupaten Kudus', 'label' => 'Kab. Kudus'], $regencies);

        $this->assertSame([], json_decode($this->get('wilayah/daftar?induk=99.99')->getJSON(), true));
        $this->get('wilayah/daftar?induk=33.19.03.2006')->assertStatus(400);
        $this->get('wilayah/daftar?induk=' . urlencode("33' OR 1=1"))->assertStatus(400);

        // The same list again: the browser's copy is still good.
        $etag = $this->get('wilayah/daftar?induk=33.19')->response()->getHeaderLine('ETag');
        $this->assertNotSame('', $etag);
        $again = $this->withHeaders(['If-None-Match' => $etag])->get('wilayah/daftar?induk=33.19');
        $again->assertStatus(304);
    }

    public function testSearchGivesTheFullPath(): void
    {
        setting('School.regionCode', '33.19');

        $rows = json_decode($this->get('wilayah/cari?q=ploso')->getJSON(), true);
        $this->assertSame('Ploso, Jati, Kab. Kudus, Jawa Tengah', $rows[0]['path']);
        $this->assertSame('33.19.03.2006', $rows[0]['codes']['village']);

        $this->assertSame([], json_decode($this->get('wilayah/cari?q=pl')->getJSON(), true));
        $this->assertSame([], json_decode($this->get('wilayah/cari?q=' . urlencode('%_!'))->getJSON(), true));
    }

    public function testLookupsAreThrottledPerVisitor(): void
    {
        $config                        = config(Referensi::class);
        $config->regionSearchPerMinute = 1;
        $config->regionListPerMinute   = 1;
        Factories::injectMock('config', Referensi::class, $config);

        $this->get('wilayah/cari?q=ploso')->assertOK();
        $blocked = $this->get('wilayah/cari?q=ploso');
        $blocked->assertStatus(429);
        $this->assertSame(lang('Referensi.tooMany'), json_decode($blocked->getJSON(), true)['message']);

        $this->get('wilayah/daftar')->assertOK();
        $this->get('wilayah/daftar')->assertStatus(429);
    }

    public function testAddressPageNeedsThePermission(): void
    {
        $this->get('admin/referensi/alamat')->assertRedirectTo(site_url('masuk'));

        foreach (['panitia', 'petugas_tes', 'pimpinan'] as $group) {
            $staff = $this->makeStaff('u-' . $group, $group);
            $this->actingAs($staff)->get('admin/referensi/alamat')->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($staff)->post('admin/referensi/alamat')->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        $this->assertInertia($this->actingAs($this->makeStaff('super1', 'superadmin'))->get('admin/referensi/alamat'), 'Referensi/Alamat');
    }

    public function testAdminPreviewsAndSavesTheMatching(): void
    {
        $id    = $this->makeStudentAt(['village' => 'Ds. Getas Pejaten', 'district' => 'Kec. Jati', 'regency' => 'Kudus', 'province' => 'Jawa Tengah']);
        $admin = $this->makeStaff('admin1', 'admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/referensi/alamat'), 'Referensi/Alamat', function (array $props): void {
            $this->assertSame(lang('Referensi.addressTitle'), $props['title']);
            $this->assertTrue($props['available']);
            $this->assertNull($props['preview']);
            $this->assertFalse($props['regionSet']);
            $this->assertSame(1, $props['pending']);
            $this->assertSame(['total' => 1, 'coded' => 0], $props['counts']);
            $this->assertSame(url_to('referensi.alamat') . '?pratinjau=1', $props['links']['preview']);
            $this->assertSame(lang('Referensi.addressRegionHint'), $props['t']['Referensi']['addressRegionHint']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/referensi/alamat?pratinjau=1'), 'Referensi/Alamat', function (array $props): void {
            $this->assertSame('Getaspejaten, Jati, Kab. Kudus, Jawa Tengah', $props['preview']['rows'][0]['result']);
            $this->assertSame([], $props['preview']['rows'][0]['unmatched']);
            $this->assertFalse($props['preview']['limited']);
        });
        $this->assertNull(model(StudentModel::class, false)->find($id)['village_code']);

        $this->actingAs($admin)->post('admin/referensi/alamat')->assertRedirectTo(site_url('admin/referensi/alamat'));
        $this->assertSame('33.19.03.2008', model(StudentModel::class, false)->find($id)['village_code']);

        $this->assertInertia($this->actingAs($admin)->get('admin/referensi/sekolah'), 'Referensi/Sekolah', function (array $props): void {
            $this->assertSame(url_to('referensi.alamat'), $props['links']['address']);
            $this->assertSame(url_to('referensi.wilayah.cari'), $props['links']['regionSearch']);
        });
    }

    public function testSchoolRegionIsChosenInIdentitasSekolah(): void
    {
        $admin = $this->makeStaff('admin1', 'admin');
        $post  = ['name' => 'SMP Contoh', 'shortName' => 'SMP Contoh', 'primaryColor' => '#0E7490', 'timezoneLabel' => 'WIB'];

        $this->assertInertia($this->actingAs($admin)->get('admin/pengaturan/sekolah'), 'Pengaturan/Sekolah', function (array $props): void {
            $this->assertSame(lang('Pengaturan.regionCode'), $props['t']['Pengaturan']['regionCode']);
            $options = array_merge(...array_column($props['regions'], 'options'));
            $this->assertContains(['value' => '33.19', 'label' => 'Kab. Kudus'], $options);
        });

        $this->actingAs($admin)->post('admin/pengaturan/sekolah', $post + ['regionCode' => '33.19.03'])->assertSessionHas('errors');
        $this->assertSame('', (string) setting('School.regionCode'));

        $this->actingAs($admin)->post('admin/pengaturan/sekolah', $post + ['regionCode' => '33.19'])->assertRedirect();
        $this->assertSame('33.19', setting('School.regionCode'));
        $this->seeInDatabase('audit_logs', ['event' => 'settings_updated', 'subject_id' => 'School']);

        $this->actingAs($admin)->post('admin/pengaturan/sekolah', $post + ['regionCode' => ''])->assertRedirect();
        $this->assertSame('', (string) setting('School.regionCode'));

        foreach (['name', 'shortName', 'primaryColor', 'timezoneLabel'] as $key) {
            setting()->forget('School.' . $key);
        }
    }
}
