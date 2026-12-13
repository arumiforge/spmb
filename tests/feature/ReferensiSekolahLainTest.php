<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Models\RegistrationModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Referensi\ReferensiFixtures;

/**
 * Mapping school names typed during registration (/admin/referensi/sekolah-lain).
 *
 * @internal
 */
final class ReferensiSekolahLainTest extends CIUnitTestCase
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

    public function testListGroupsTypedNames(): void
    {
        $admin = $this->makeStaff('admin1', 'admin');
        $id    = $this->makeSchool(['name' => 'SD NEGERI 1 JATI KULON']);
        $this->makeApplicant(['previous_school_name' => 'SD 1 Jati Kulon']);
        $this->makeApplicant(['previous_school_name' => 'SD 1 Jati Kulon ']);
        $this->makeApplicant(['previous_school_name' => 'SD Swasta Pati']);
        $this->makeApplicant(['origin_school_id' => $id]);
        $deleted = $this->makeApplicant(['previous_school_name' => 'SD Terhapus']);
        model(RegistrationModel::class, false)->delete($deleted);

        $this->assertInertia($this->actingAs($admin)->get('admin/referensi/sekolah-lain'), 'Referensi/SekolahLain', function (array $props): void {
            $this->assertSame(lang('Referensi.othersTitle'), $props['title']);
            $this->assertSame([
                ['name' => 'SD 1 Jati Kulon', 'total' => 2, 'url' => url_to('referensi.lain.petakan') . '?nama=SD+1+Jati+Kulon'],
                ['name' => 'SD Swasta Pati', 'total' => 1, 'url' => url_to('referensi.lain.petakan') . '?nama=SD+Swasta+Pati'],
            ], $props['groups']['data']);
            $this->assertSame(2, $props['groups']['meta']['total']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/referensi/sekolah-lain?q=pati&sort=nama'), 'Referensi/SekolahLain', function (array $props): void {
            $this->assertSame(['SD Swasta Pati'], array_column($props['groups']['data'], 'name'));
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/referensi/sekolah'), 'Referensi/Sekolah', function (array $props): void {
            $this->assertSame(3, $props['unmapped']);
        });
    }

    public function testEmptyState(): void
    {
        $this->assertInertia($this->actingAs($this->makeStaff('admin1', 'admin'))->get('admin/referensi/sekolah-lain'), 'Referensi/SekolahLain', function (array $props): void {
            $this->assertSame([], $props['groups']['data']);
            $this->assertSame(lang('Referensi.othersEmptyTitle'), $props['t']['Referensi']['othersEmptyTitle']);
        });
    }

    public function testMapPageSuggestsSchools(): void
    {
        $admin = $this->makeStaff('admin1', 'admin');
        $this->makeSchool(['name' => 'SD NEGERI 1 JATI KULON', 'district' => 'Jati']);
        $this->makeApplicant(['previous_school_name' => 'SDN 1 Jati Kulon']);

        $result = $this->actingAs($admin)->get('admin/referensi/sekolah-lain/petakan?nama=' . rawurlencode('SDN 1 Jati Kulon'));
        $this->assertInertia($result, 'Referensi/Petakan', function (array $props): void {
            $this->assertSame(['name' => 'SDN 1 Jati Kulon', 'count' => 1], $props['typed']);
            $this->assertSame('SD NEGERI 1 JATI KULON — Kec. Jati, Kab. Kudus', $props['candidates'][0]['label']);
            $this->assertSame('SD Negeri 1 Jati Kulon', $props['newSchool']['name']);
            $this->assertSame('SD', $props['newSchool']['level']);
            $this->assertSame(url_to('referensi.cari'), $props['links']['search']);
            $this->assertSame(url_to('referensi.lain.petakan'), $props['links']['assign']);
            $this->assertSame(lang('Referensi.othersMap'), $props['breadcrumbs'][3]['label']);
        });

        // Another search term picks other suggestions.
        $this->assertInertia($this->actingAs($admin)->get('admin/referensi/sekolah-lain/petakan?nama=' . rawurlencode('SDN 1 Jati Kulon') . '&q=tidak+ada'), 'Referensi/Petakan', function (array $props): void {
            $this->assertSame([], $props['candidates']);
            $this->assertSame('tidak ada', $props['q']);
        });

        $none = $this->actingAs($admin)->get('admin/referensi/sekolah-lain/petakan?nama=Tidak+Ada');
        $none->assertRedirectTo(site_url('admin/referensi/sekolah-lain'));
    }

    public function testAssignMapsEveryApplicantWithThatName(): void
    {
        $admin  = $this->makeStaff('admin1', 'admin');
        $school = $this->makeSchool(['name' => 'SD NEGERI 1 JATI KULON']);
        $a      = $this->makeApplicant(['previous_school_name' => 'SD 1 Jati Kulon']);
        $b      = $this->makeApplicant(['previous_school_name' => 'SD 1 Jati Kulon']);
        $other  = $this->makeApplicant(['previous_school_name' => 'SD Lain']);

        $result = $this->actingAs($admin)->post('admin/referensi/sekolah-lain/petakan', ['nama' => 'SD 1 Jati Kulon', 'school_id' => $school]);

        $result->assertRedirectTo(site_url('admin/referensi/sekolah-lain'));
        $result->assertSessionHas('message', lang('Referensi.mapped', [2, 'SD NEGERI 1 JATI KULON']));
        $this->seeInDatabase('registrations', ['id' => $a, 'origin_school_id' => $school]);
        $this->seeInDatabase('registrations', ['id' => $b, 'origin_school_id' => $school]);
        $this->seeInDatabase('registrations', ['id' => $other, 'origin_school_id' => null]);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'registrations', 'subject_id' => $a]);
        $this->seeInDatabase('audit_logs', ['event' => 'school_mapped', 'subject_type' => 'ref_sekolah', 'subject_id' => $school]);
    }

    public function testPagesNeedReferensiKelola(): void
    {
        $this->makeApplicant(['previous_school_name' => 'SD Lain']);

        foreach (['panitia', 'petugas_tes', 'pimpinan'] as $group) {
            $staff = $this->makeStaff('u-' . $group, $group);
            $this->actingAs($staff)->get('admin/referensi/sekolah-lain')->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($staff)->get('admin/referensi/sekolah-lain/petakan?nama=SD+Lain')->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        $this->assertInertia($this->actingAs($this->makeStaff('super1', 'superadmin'))->get('admin/referensi/sekolah-lain/petakan?nama=SD+Lain'), 'Referensi/Petakan');
    }

    public function testAssignNeedsAChoice(): void
    {
        $this->makeApplicant(['previous_school_name' => 'SD Lain']);

        $result = $this->actingAs($this->makeStaff('admin1', 'admin'))->post('admin/referensi/sekolah-lain/petakan', ['nama' => 'SD Lain']);

        $result->assertSessionHas('error', lang('Referensi.mapChooseFirst'));
        $this->dontSeeInDatabase('audit_logs', ['event' => 'school_mapped']);
    }

    public function testAddAndAssign(): void
    {
        $id = $this->makeApplicant(['previous_school_name' => 'MI Al Hikmah Pati']);

        $result = $this->actingAs($this->makeStaff('admin1', 'admin'))->post('admin/referensi/sekolah-lain/tambah', [
            'nama' => 'MI Al Hikmah Pati', 'name' => 'MI Al Hikmah', 'level' => 'MI', 'ownership' => 'swasta', 'district' => 'Juwana', 'regency' => 'Kab. Pati', 'province' => 'Jawa Tengah',
        ]);

        $result->assertRedirectTo(site_url('admin/referensi/sekolah-lain'));
        $school = db_connect()->table('ref_sekolah')->where('name', 'MI Al Hikmah')->get()->getRowArray();
        $this->assertSame('manual', $school['source']);
        $this->seeInDatabase('registrations', ['id' => $id, 'origin_school_id' => $school['id']]);
    }

    public function testAddAndAssignValidates(): void
    {
        $this->makeApplicant(['previous_school_name' => 'MI Al Hikmah Pati']);

        $this->actingAs($this->makeStaff('admin1', 'admin'))->post('admin/referensi/sekolah-lain/tambah', ['nama' => 'MI Al Hikmah Pati', 'name' => '', 'level' => 'MI']);

        $this->assertArrayHasKey('name', session('errors'));
        $this->seeInDatabase('registrations', ['origin_school_id' => null]);
    }
}
