<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Referensi\Models\SchoolModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Referensi\ReferensiFixtures;

/**
 * Previous-school list (/admin/referensi/sekolah): permissions, search, add, edit, deactivate.
 *
 * @internal
 */
final class ReferensiSekolahTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use ReferensiFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->forgetSignedInUser();
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    public static function adminRoutes(): array
    {
        return [
            ['get', 'admin/referensi/sekolah'],
            ['get', 'admin/referensi/sekolah/tambah'],
            ['post', 'admin/referensi/sekolah/tambah'],
            ['get', 'admin/referensi/sekolah/1/ubah'],
            ['post', 'admin/referensi/sekolah/1/ubah'],
            ['post', 'admin/referensi/sekolah/1/nonaktifkan'],
            ['post', 'admin/referensi/sekolah/1/aktifkan'],
            ['get', 'admin/referensi/sekolah/impor'],
            ['post', 'admin/referensi/sekolah/impor'],
            ['get', 'admin/referensi/sekolah/impor/contoh'],
            ['get', 'admin/referensi/sekolah-lain'],
            ['get', 'admin/referensi/sekolah-lain/petakan?nama=SD+Lain'],
            ['post', 'admin/referensi/sekolah-lain/petakan'],
            ['post', 'admin/referensi/sekolah-lain/tambah'],
        ];
    }

    public function testEveryAdminRouteNeedsReferensiKelola(): void
    {
        $this->makeSchool(['name' => 'SD Contoh']);

        foreach (['panitia', 'petugas_tes', 'pimpinan'] as $group) {
            $staff = $this->makeStaff('u-' . $group, $group);

            foreach (self::adminRoutes() as [$method, $uri]) {
                $this->actingAs($staff)->{$method}($uri)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        $this->assertSame(1, model(SchoolModel::class, false)->where('is_active', 1)->countAllResults());
    }

    public function testGuestIsSentToSignIn(): void
    {
        foreach (self::adminRoutes() as [$method, $uri]) {
            $this->{$method}($uri)->assertRedirectTo(site_url('masuk'));
        }
    }

    public function testAdminAndSuperAdminSeeTheList(): void
    {
        $id = $this->makeSchool(['npsn' => '20319001', 'name' => 'SD NEGERI 1 JATI KULON', 'district' => 'Jati', 'ownership' => 'negeri']);
        $this->makeApplicant(['previous_school_id' => $id, 'previous_school_name' => 'SD NEGERI 1 JATI KULON']);

        foreach (['admin', 'superadmin'] as $group) {
            $result = $this->actingAs($this->makeStaff('u-' . $group, $group))->get('admin/referensi/sekolah');

            $this->assertInertia($result, 'Referensi/Sekolah', function (array $props) use ($id): void {
                $this->assertSame(lang('Referensi.listTitle'), $props['title']);
                $this->assertSame(lang('Referensi.title'), $props['breadcrumbs'][2]['label']);
                $this->assertNull($props['editing']);
                $this->assertSame(['Jawa Tengah'], $props['options']['provinces']);
                $this->assertSame([], $props['options']['regencies']);

                $row = $props['schools']['data'][0];
                $this->assertSame($id, $row['id']);
                $this->assertSame('SD NEGERI 1 JATI KULON', $row['name']);
                $this->assertSame('Kec. Jati, Kab. Kudus', $row['place']);
                $this->assertSame('20319001', $row['npsn']);
                $this->assertTrue($row['active']);
                $this->assertSame(1, $row['usedBy']);
                $this->assertSame(url_to('referensi.sekolah.ubah', $id), $row['links']['edit']);
                $this->assertSame(url_to('referensi.sekolah.nonaktifkan', $id), $row['links']['toggle']);
                $this->assertSame(url_to('referensi.impor'), $props['links']['import']);
                $this->assertSame(1, $props['schools']['meta']['total']);
            });
        }
    }

    public function testSearchAndFilters(): void
    {
        $admin = $this->makeStaff('admin1', 'admin');
        $this->makeSchool(['npsn' => '20319001', 'name' => 'SD NEGERI 1 JATI KULON', 'district' => 'Jati']);
        $this->makeSchool(['name' => 'MI NU BANAT', 'level' => 'MI', 'district' => 'Kota Kudus']);
        $this->makeSchool(['name' => 'SD NEGERI 1 TAHUNAN', 'regency' => 'Kab. Jepara', 'is_active' => 0]);
        $this->makeSchool(['name' => 'SD NEGERI 2 SEMARANG', 'province' => 'Jawa Timur', 'regency' => 'Kota Surabaya']);

        $this->actingAs($admin);
        $see = function (string $query, array $names): array {
            $props = [];
            $this->assertInertia($this->get('admin/referensi/sekolah?' . $query), 'Referensi/Sekolah', function (array $p) use ($query, $names, &$props): void {
                $found = array_column($p['schools']['data'], 'name');
                sort($found);
                $this->assertSame($names, $found, $query);
                $props = $p;
            });

            return $props;
        };

        $see('q=sdn+jati', ['SD NEGERI 1 JATI KULON']);
        $see('q=2031900', ['SD NEGERI 1 JATI KULON']);
        $see('filter[jenjang]=MI', ['MI NU BANAT']);
        $see('filter[status]=nonaktif', ['SD NEGERI 1 TAHUNAN']);
        $see('filter[provinsi]=Jawa+Timur', ['SD NEGERI 2 SEMARANG']);

        $inProvince = $see('filter[provinsi]=Jawa+Tengah&filter[kabupaten]=Kab.+Jepara', ['SD NEGERI 1 TAHUNAN']);
        $this->assertSame(['Kab. Jepara', 'Kab. Kudus'], $inProvince['options']['regencies']);

        // A regency without its province is not a valid filter value (the list stays small and indexed).
        $see('filter[kabupaten]=Kab.+Jepara', ['MI NU BANAT', 'SD NEGERI 1 JATI KULON', 'SD NEGERI 1 TAHUNAN', 'SD NEGERI 2 SEMARANG']);

        $sorted = $see('sort=-nama', ['MI NU BANAT', 'SD NEGERI 1 JATI KULON', 'SD NEGERI 1 TAHUNAN', 'SD NEGERI 2 SEMARANG']);
        $this->assertSame('SD NEGERI 2 SEMARANG', $sorted['schools']['data'][0]['name']);

        $none = $see('q=tidakadasamasekali', []);
        $this->assertSame(0, $none['schools']['meta']['total']);
    }

    public function testOldFilterAddressesAreSentOn(): void
    {
        $this->makeSchool(['name' => 'SD NEGERI 1 TAHUNAN', 'regency' => 'Kab. Jepara']);
        $this->actingAs($this->makeStaff('admin1', 'admin'));

        $this->get('admin/referensi/sekolah?jenjang=MI&status=aktif&q=nu')
            ->assertRedirectTo(url_to('referensi.sekolah') . '?' . http_build_query(['q' => 'nu', 'filter' => ['jenjang' => 'MI', 'status' => 'aktif']]));

        $this->get('admin/referensi/sekolah?kabupaten=Kab.+Jepara')
            ->assertRedirectTo(url_to('referensi.sekolah') . '?' . http_build_query(['filter' => ['kabupaten' => 'Kab. Jepara', 'provinsi' => 'Jawa Tengah']]));
    }

    public function testAddFormOpensTheDialog(): void
    {
        $this->assertInertia($this->actingAs($this->makeStaff('admin1', 'admin'))->get('admin/referensi/sekolah/tambah'), 'Referensi/Sekolah', function (array $props): void {
            $this->assertSame('new', $props['editing']);
            $this->assertSame(SchoolModel::LEVELS, $props['options']['levels']);
        });
    }

    public function testAdminAddsSchool(): void
    {
        $result = $this->actingAs($this->makeStaff('admin1', 'admin'))->post('admin/referensi/sekolah/tambah', [
            'npsn'      => '20319009',
            'name'      => 'SDN 4 Jati',
            'level'     => 'SD',
            'ownership' => 'negeri',
            'province'  => 'Jawa Tengah',
            'regency'   => 'Kabupaten Kudus',
            'district'  => 'Kec. Jati',
        ]);

        $result->assertRedirectTo(site_url('admin/referensi/sekolah'));
        $result->assertSessionHas('message');
        $this->seeInDatabase('ref_sekolah', ['npsn' => '20319009', 'name' => 'SD Negeri 4 Jati', 'regency' => 'Kab. Kudus', 'district' => 'Jati', 'source' => 'manual', 'is_active' => 1]);
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'ref_sekolah']);
    }

    public function testInvalidSchoolIsNotSaved(): void
    {
        $admin = $this->makeStaff('admin1', 'admin');
        $this->makeSchool(['npsn' => '20319001', 'name' => 'SD A']);

        $empty = $this->actingAs($admin)->post('admin/referensi/sekolah/tambah', ['name' => '', 'level' => 'SD']);
        $empty->assertRedirect();
        $this->assertArrayHasKey('name', session('errors'));

        $this->actingAs($admin)->post('admin/referensi/sekolah/tambah', ['name' => 'SD B', 'level' => 'SD', 'npsn' => '20319001']);
        $this->assertSame(lang('Referensi.npsnTaken'), session('errors')['npsn']);

        $this->assertSame(1, model(SchoolModel::class, false)->countAllResults());
    }

    public function testAdminEditsSchool(): void
    {
        $admin = $this->makeStaff('admin1', 'admin');
        $id    = $this->makeSchool(['npsn' => '20319001', 'name' => 'SD A', 'district' => 'Jati']);

        $this->assertInertia($this->actingAs($admin)->get('admin/referensi/sekolah/' . $id . '/ubah'), 'Referensi/Sekolah', function (array $props) use ($id): void {
            $this->assertSame($id, $props['editing']['id']);
            $this->assertSame('SD A', $props['editing']['name']);
            $this->assertSame('Jati', $props['editing']['district']);
        });

        // Saved from the list (with its search): back to that same list.
        $list   = site_url('admin/referensi/sekolah') . '?q=sd&page=2';
        $result = $this->withHeaders(['Referer' => $list])->actingAs($admin)->post('admin/referensi/sekolah/' . $id . '/ubah', [
            'npsn' => '20319001', 'name' => 'SD Negeri 1 Jati', 'level' => 'SD', 'district' => 'Jati', 'regency' => 'Kab. Kudus', 'province' => 'Jawa Tengah',
        ]);

        $result->assertRedirectTo($list);
        $result->assertSessionHas('message', lang('Referensi.updated', ['SD Negeri 1 Jati']));
        $this->seeInDatabase('ref_sekolah', ['id' => $id, 'name' => 'SD Negeri 1 Jati', 'npsn' => '20319001']);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'ref_sekolah', 'subject_id' => $id]);

        // Without a list address (the edit address, another site): the plain list.
        $this->withHeaders(['Referer' => 'https://contoh.test/admin/referensi/sekolah'])->actingAs($admin)->post('admin/referensi/sekolah/' . $id . '/ubah', [
            'name' => 'SD Negeri 1 Jati', 'level' => 'SD',
        ])->assertRedirectTo(site_url('admin/referensi/sekolah'));
    }

    public function testDeactivateAndActivate(): void
    {
        $admin = $this->makeStaff('admin1', 'admin');
        $id    = $this->makeSchool(['name' => 'SD A']);

        $this->actingAs($admin)->post('admin/referensi/sekolah/' . $id . '/nonaktifkan')->assertRedirectTo(site_url('admin/referensi/sekolah'));
        $this->seeInDatabase('ref_sekolah', ['id' => $id, 'is_active' => 0]);
        $this->assertSame([], model(SchoolModel::class, false)->search('SD A'));

        $this->assertInertia($this->actingAs($admin)->get('admin/referensi/sekolah/' . $id . '/ubah'), 'Referensi/Sekolah', function (array $props) use ($id): void {
            $this->assertFalse($props['editing']['active']);
            $this->assertSame(url_to('referensi.sekolah.aktifkan', $id), $props['editing']['links']['toggle']);
        });

        $this->actingAs($admin)->post('admin/referensi/sekolah/' . $id . '/aktifkan')->assertSessionHas('message');
        $this->seeInDatabase('ref_sekolah', ['id' => $id, 'is_active' => 1]);
    }

    public function testUnknownSchoolIsNotFound(): void
    {
        $this->actingAs($this->makeStaff('admin1', 'admin'))->get('admin/referensi/sekolah/999/ubah')->assertStatus(404);
    }
}
