<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Models\AcademicYearModel;
use Modules\Tes\Models\TestComponentModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Tes\TesFixtures;
use Tests\Support\Tes\TesJadwalHelpers;

/**
 * Pengaturan → Komponen Nilai (React page Tes/NilaiKomponen, overhaul stage 12, D-123): permission nilai.atur,
 * the list per academic year, add and edit with every rule, a used component keeps its kind and range, delete only
 * while unused, switching on and off, and the order saved at once with one audit entry (D-152).
 *
 * @internal
 */
final class TesNilaiKomponenTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use TesFixtures;
    use TesJadwalHelpers;

    protected $namespace;
    protected $refresh = true;

    /**
     * @param array<string, mixed> $overrides
     */
    private function component(array $overrides = []): int
    {
        return (int) model(TestComponentModel::class, false)->insert($overrides + [
            'academic_year_id' => $this->currentYearId(),
            'code'             => 'akademik',
            'name'             => 'Akademik',
            'kind'             => 'score',
            'min_score'        => 0,
            'max_score'        => 100,
            'sort_order'       => 10,
            'is_active'        => 1,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return $overrides + [
            'tahun'         => (string) $this->currentYearId(),
            'name'          => 'Numerasi',
            'code'          => 'numerasi',
            'kind'          => 'score',
            'min_score'     => '0',
            'max_score'     => '100',
            'weight'        => '',
            'grade_options' => '',
            'is_active'     => '1',
        ];
    }

    private function useComponent(int $componentId): void
    {
        $reg = (int) $this->makeApplicant()['id'];
        db_connect()->table('test_results')->insert(['registration_id' => $reg, 'component_id' => $componentId, 'score' => 80, 'status' => 'draft', 'version' => 1]);
    }

    public function testPermissions(): void
    {
        $id     = $this->component();
        $routes = [
            ['get', 'admin/pengaturan/nilai'],
            ['post', 'admin/pengaturan/nilai/tambah'],
            ['post', 'admin/pengaturan/nilai/urutkan'],
            ['post', 'admin/pengaturan/nilai/' . $id . '/ubah'],
            ['post', 'admin/pengaturan/nilai/' . $id . '/aktif'],
            ['post', 'admin/pengaturan/nilai/' . $id . '/hapus'],
        ];
        // nilai.atur is Admin Sekolah and Super Admin only; Panitia and Petugas Tes enter scores.
        $denied = [$this->makeStaff('panitia'), $this->makeStaff('petugas_tes'), $this->makeStaff('pimpinan'), $this->makeStaff('bendahara')];

        foreach ($routes as [$method, $url]) {
            $this->resetTesVisitor();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        $this->assertNotNull(model(TestComponentModel::class)->find($id), 'denied requests change nothing');

        foreach (['admin', 'superadmin'] as $group) {
            $this->resetTesVisitor();
            $this->assertInertia($this->actingAs($this->makeStaff($group))->get('admin/pengaturan/nilai'), 'Tes/NilaiKomponen');
        }
    }

    public function testListProps(): void
    {
        $used = $this->component(['weight' => 2, 'sort_order' => 20]);
        $this->component(['code' => 'baca-quran', 'name' => 'Baca Al-Qur\'an', 'kind' => 'grade', 'min_score' => null, 'max_score' => null, 'grade_options' => '["A","B","C"]', 'sort_order' => 10, 'is_active' => 0]);
        $this->component(['academic_year_id' => $this->makeAcademicYear('2026/2027', ['status' => 'archived']), 'code' => 'lama', 'name' => 'Tahun lalu']);
        $this->useComponent($used);

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/pengaturan/nilai'), 'Tes/NilaiKomponen', function (array $props) use ($used): void {
            $this->assertSame('Komponen Nilai', $props['title']);
            $this->assertSame(['Dasbor', 'Pengaturan', 'Komponen Nilai'], array_column($props['breadcrumbs'], 'label'));
            $this->assertTrue($props['year']['current']);
            $this->assertSame(["Baca Al-Qur'an", 'Akademik'], array_column($props['components'], 'name'), 'display order, this year only');

            $grade = $props['components'][0];
            $this->assertSame(['A', 'B', 'C'], $grade['options']);
            $this->assertFalse($grade['active']);
            $this->assertNotNull($grade['links']['delete']);

            $score = $props['components'][1];
            $this->assertSame(['id' => $used, 'min' => '0', 'max' => '100', 'weight' => '2', 'results' => 1], array_intersect_key($score, array_flip(['id', 'min', 'max', 'weight', 'results'])));
            $this->assertNull($score['links']['delete'], 'used components cannot be deleted');
            $this->assertCount(2, $props['years']);
        });

        $old = (int) model(AcademicYearModel::class, false)->byCode('2026/2027')['id'];
        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/pengaturan/nilai?tahun=' . $old), 'Tes/NilaiKomponen', function (array $props): void {
            $this->assertFalse($props['year']['current']);
            $this->assertSame(['Tahun lalu'], array_column($props['components'], 'name'));
        });

        $this->resetTesVisitor();
        $this->actingAs($this->makeStaff('admin'))->get('admin/pengaturan/nilai?tahun=999999')->assertRedirectTo(site_url('admin/pengaturan/nilai'));
    }

    public function testAddScoreAndGradeComponents(): void
    {
        $admin = $this->makeStaff('admin');
        $this->component(['sort_order' => 30]);

        $result = $this->actingAs($admin)->post('admin/pengaturan/nilai/tambah', $this->form(['weight' => '1,5']));
        $result->assertRedirectTo(site_url('admin/pengaturan/nilai'));
        $result->assertSessionHas('message', 'Komponen Numerasi tersimpan.');
        $score = model(TestComponentModel::class)->where('code', 'numerasi')->first();
        $this->assertSame('1.50', $score['weight']);
        $this->assertSame('40', (string) $score['sort_order'], 'added last');
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'test_components', 'subject_id' => (string) $score['id']]);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/pengaturan/nilai/tambah', $this->form(['name' => 'Wawancara', 'code' => 'wawancara', 'kind' => 'grade', 'min_score' => '5', 'max_score' => '1', 'weight' => '3', 'grade_options' => ' A, B ,C ']))
            ->assertSessionHas('message');
        $grade = TestComponentModel::decode(model(TestComponentModel::class)->where('code', 'wawancara')->first());
        $this->assertSame(['A', 'B', 'C'], $grade['grade_options']);
        $this->assertNull($grade['min_score'], 'range and weight are only for scores');
        $this->assertNull($grade['weight']);
    }

    public function testInvalidComponentsAreRefused(): void
    {
        $admin = $this->makeStaff('admin');
        $this->component();
        $cases = [
            'name'            => [['name' => ''], 'Isi nama'],
            'code'            => [['code' => 'Baca Quran'], 'huruf kecil'],
            'code '           => [['code' => 'akademik'], 'sudah dipakai'],
            'kind'            => [['kind' => 'other'], 'jenis nilai'],
            'min_score'       => [['min_score' => ''], 'Isi angka'],
            'max_score'       => [['max_score' => '0'], 'lebih besar'],
            'max_score '      => [['max_score' => '10.555'], 'Isi angka'],
            'weight'          => [['weight' => '0'], 'Bobot'],
            'grade_options'   => [['kind' => 'grade', 'grade_options' => 'A'], '2 sampai 10'],
            'grade_options '  => [['kind' => 'grade', 'grade_options' => 'A, a'], 'berbeda'],
            'grade_options  ' => [['kind' => 'grade', 'grade_options' => 'Sangat baik sekali, B'], 'paling banyak 10'],
        ];

        foreach ($cases as $field => [$override, $message]) {
            $this->resetTesVisitor();
            $this->actingAs($admin)->post('admin/pengaturan/nilai/tambah', $this->form($override))->assertSessionHas('errors');
            $this->assertStringContainsString($message, session('errors')[trim($field)] ?? '', $field);
        }

        $this->assertSame(1, model(TestComponentModel::class)->countAllResults());
    }

    public function testUsedComponentKeepsKindAndRangeButTakesOtherChanges(): void
    {
        $admin = $this->makeStaff('admin');
        $id    = $this->component(['weight' => 2]);
        $this->useComponent($id);
        $base = $this->form(['name' => 'Akademik', 'code' => 'akademik', 'weight' => '2']);

        foreach ([['kind' => 'grade', 'grade_options' => 'A, B'], ['max_score' => '90'], ['min_score' => '10']] as $change) {
            $this->resetTesVisitor();
            $this->actingAs($admin)->post('admin/pengaturan/nilai/' . $id . '/ubah', $change + $base)->assertSessionHas('errors');
            $this->assertStringContainsString('sudah punya nilai', session('errors')['kind']);
        }

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/pengaturan/nilai/' . $id . '/ubah', ['name' => 'Tes Akademik', 'weight' => '3', 'max_score' => '100.00'] + $base)->assertSessionHas('message');
        $row = model(TestComponentModel::class)->find($id);
        $this->assertSame('Tes Akademik', $row['name']);
        $this->assertSame('3.00', $row['weight']);
        $this->assertSame('80.00', db_connect()->table('test_summaries')->get()->getRowArray()['weighted_total'], 'summaries recomputed after a weight change');
    }

    public function testDeleteOnlyWhileUnusedAndSwitchOnOff(): void
    {
        $admin  = $this->makeStaff('admin');
        $unused = $this->component(['code' => 'literasi', 'name' => 'Literasi']);
        $used   = $this->component();
        $this->useComponent($used);

        $this->actingAs($admin)->post('admin/pengaturan/nilai/' . $used . '/hapus')->assertSessionHas('error');
        $this->assertStringContainsString('Matikan saja', session('error'));
        $this->assertNotNull(model(TestComponentModel::class)->find($used));

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/pengaturan/nilai/' . $used . '/aktif', ['aktif' => '0'])->assertSessionHas('message', 'Komponen Akademik tidak dipakai lagi di lembar nilai.');
        $this->assertSame('0', (string) model(TestComponentModel::class)->find($used)['is_active']);
        $this->assertNull(db_connect()->table('test_summaries')->get()->getRowArray()['total'], 'inactive components do not count');

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/pengaturan/nilai/' . $used . '/aktif', ['aktif' => '1']);
        $this->assertSame('1', (string) model(TestComponentModel::class)->find($used)['is_active']);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/pengaturan/nilai/' . $unused . '/hapus')->assertSessionHas('message', 'Komponen Literasi sudah dihapus.');
        $this->assertNull(model(TestComponentModel::class)->find($unused));
        $this->seeInDatabase('audit_logs', ['event' => 'purged', 'subject_type' => 'test_components', 'subject_id' => (string) $unused]);

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/pengaturan/nilai/999999/hapus')->assertSessionHas('error', 'Komponen nilai tidak ditemukan. Mungkin sudah dihapus.');
    }

    public function testReorderTakesTheExactSetInOneAuditEntry(): void
    {
        $admin  = $this->makeStaff('admin');
        $a      = $this->component(['code' => 'a', 'name' => 'Satu', 'sort_order' => 10]);
        $b      = $this->component(['code' => 'b', 'name' => 'Dua', 'sort_order' => 20]);
        $c      = $this->component(['code' => 'c', 'name' => 'Tiga', 'sort_order' => 30]);
        $year   = (string) $this->currentYearId();
        $before = db_connect()->table('audit_logs')->countAllResults();

        foreach ([[(string) $a, (string) $b], [(string) $a, (string) $b, (string) $b], [(string) $a, (string) $b, '999'], [(string) $a, (string) $b, 'x']] as $ids) {
            $this->resetTesVisitor();
            $this->actingAs($admin)->post('admin/pengaturan/nilai/urutkan', ['tahun' => $year, 'ids' => $ids])->assertSessionHas('error');
        }

        $this->resetTesVisitor();
        $this->actingAs($admin)->post('admin/pengaturan/nilai/urutkan', ['tahun' => $year, 'ids' => [(string) $c, (string) $a, (string) $b]])->assertSessionHas('message', 'Urutan komponen nilai tersimpan.');

        $this->assertSame(['Tiga', 'Satu', 'Dua'], array_column(model(TestComponentModel::class, false)->forYear($this->currentYearId()), 'name'));
        $this->assertSame($before + 1, db_connect()->table('audit_logs')->countAllResults(), 'one audit entry');
        $log = db_connect()->table('audit_logs')->orderBy('id', 'DESC')->get(1)->getRowArray();
        $this->assertSame('test_components', $log['subject_type']);
        $this->assertSame('Tiga, Satu, Dua', json_decode((string) $log['new_values'], true)['sort_order']);
    }
}
