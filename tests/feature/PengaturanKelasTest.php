<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Pendaftaran\Models\ClassStatementModel;
use Modules\Pendaftaran\Models\ClassTypeModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;
use Tests\Support\ViewerAccounts;

/**
 * Pengaturan → Kelas dan Pernyataan (React page Pendaftaran/Pengaturan/Kelas, overhaul stage 4): classes
 * (D-115) and final statements (D-116).
 *
 * @internal
 */
final class PengaturanKelasTest extends CIUnitTestCase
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
        $this->get('admin/pengaturan/kelas')->assertRedirectTo(site_url('masuk'));

        $panitia = $this->makeStaff('panitia');
        $this->actingAs($panitia)->get('admin/pengaturan/kelas')->assertRedirectTo(site_url('admin/akses-ditolak'));

        foreach (['kelas', 'kelas/1', 'kelas/1/hapus', 'kelas/1/urutan', 'kelas/pernyataan', 'kelas/pernyataan/1', 'kelas/pernyataan/1/hapus', 'kelas/pernyataan/1/urutan'] as $path) {
            $this->actingAs($panitia)->post('admin/pengaturan/' . $path, ['code' => '5', 'name' => 'X', 'text' => 'X'])
                ->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        $this->seeInDatabase('class_types', ['code' => 1, 'name' => 'Kelas Reguler']);
        $this->assertInertia($this->actingAs($this->viewer('atur2', ['pengaturan.pendaftaran']))->get('admin/pengaturan/kelas'), 'Pendaftaran/Pengaturan/Kelas');
    }

    public function testListsClassesAndStatements(): void
    {
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        model(ClassStatementModel::class, false)->insert(['class_type_id' => $tahfidz, 'code' => 'siap_mondok', 'text' => 'Saya siap mondok.', 'sort_order' => 1]);
        $this->makeRegistration();

        $this->assertInertia($this->actingAs($this->makeStaff('admin'))->get('admin/pengaturan/kelas'), 'Pendaftaran/Pengaturan/Kelas', function (array $props) use ($tahfidz): void {
            $this->assertSame('Kelas dan Pernyataan', $props['title']);
            $this->assertSame(['Kelas Reguler', 'Kelas Tahfidz'], array_column($props['classes'], 'name'));
            $this->assertSame(1, $props['classes'][0]['registrations']);
            $this->assertFalse($props['classes'][0]['deletable']);
            $this->assertTrue($props['classes'][1]['deletable']);
            $this->assertSame(['data_benar', 'siap_mondok'], array_column($props['statements'], 'code'), 'statements for every class first');
            $this->assertNull($props['statements'][0]['class_type_id']);
            $this->assertSame('Semua kelas', $props['statements'][0]['scope']);
            $this->assertSame($tahfidz, $props['statements'][1]['class_type_id']);
            $this->assertSame(1, $props['statements'][0]['version']);
            $this->assertSame(site_url('admin/pengaturan/kelas/pernyataan'), $props['create_statement_url']);
        });
    }

    public function testCreatesAndUpdatesClasses(): void
    {
        $admin = $this->makeStaff('admin');

        $result = $this->actingAs($admin)->post('admin/pengaturan/kelas', ['code' => '2', 'name' => 'Kelas Tahfidz', 'description' => 'Program hafalan.', 'is_active' => '1']);
        $result->assertRedirectTo(site_url('admin/pengaturan/kelas'));
        $result->assertSessionHas('message');
        $row = model(ClassTypeModel::class, false)->byCode(2);
        $this->assertSame('Kelas Tahfidz', $row['name']);
        $this->assertSame(2, (int) $row['sort_order']);
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'class_types']);

        $this->actingAs($admin)->post('admin/pengaturan/kelas/' . $row['id'], ['code' => '3', 'name' => 'Kelas Tahfidz Quran', 'is_active' => '0']);
        $this->seeInDatabase('class_types', ['id' => $row['id'], 'code' => 3, 'name' => 'Kelas Tahfidz Quran', 'is_active' => 0]);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'class_types', 'subject_id' => (string) $row['id']]);
    }

    public function testRefusesBadCodesAndKeepsOneActiveClass(): void
    {
        $admin = $this->makeStaff('admin');

        $this->actingAs($admin)->post('admin/pengaturan/kelas', ['code' => '12', 'name' => 'Kelas A']);
        $this->assertSame(lang('Pendaftaran.classes.codeInvalid'), session('errors')['code']);

        $this->actingAs($admin)->post('admin/pengaturan/kelas', ['code' => '1', 'name' => 'Kelas A']);
        $this->assertSame(lang('Pendaftaran.classes.codeTaken', [1]), session('errors')['code']);

        $this->actingAs($admin)->post('admin/pengaturan/kelas', ['code' => '4', 'name' => '']);
        $this->assertArrayHasKey('name', session('errors'));

        $this->actingAs($admin)->post('admin/pengaturan/kelas/' . $this->regularClassId(), ['code' => '1', 'name' => 'Kelas Reguler', 'is_active' => '0']);
        $this->assertSame(lang('Pendaftaran.classes.lastActive'), session('errors')['is_active']);
        $this->seeInDatabase('class_types', ['code' => 1, 'is_active' => 1]);
        $this->dontSeeInDatabase('class_types', ['code' => 4]);
    }

    public function testMovesClasses(): void
    {
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');

        $this->actingAs($this->makeStaff('admin'))->post('admin/pengaturan/kelas/' . $tahfidz . '/urutan', ['direction' => 'up'])->assertSessionHas('message');

        $this->seeInDatabase('class_types', ['id' => $tahfidz, 'sort_order' => 1]);
        $this->seeInDatabase('class_types', ['id' => $this->regularClassId(), 'sort_order' => 2]);
    }

    public function testDeletesOnlyUnusedClasses(): void
    {
        $admin   = $this->makeStaff('admin');
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');
        model(ClassStatementModel::class, false)->insert(['class_type_id' => $tahfidz, 'code' => 'siap_mondok', 'text' => 'Saya siap mondok.']);
        $this->makeRegistration();

        $this->actingAs($admin)->post('admin/pengaturan/kelas/' . $this->regularClassId() . '/hapus')
            ->assertSessionHas('error', lang('Pendaftaran.classes.inUse', ['Kelas Reguler']));

        $this->actingAs($admin)->post('admin/pengaturan/kelas/' . $tahfidz . '/hapus')->assertSessionHas('message');
        $this->dontSeeInDatabase('class_types', ['id' => $tahfidz]);
        $this->dontSeeInDatabase('class_statements', ['code' => 'siap_mondok']);
        $this->seeInDatabase('audit_logs', ['event' => 'purged', 'subject_type' => 'class_types', 'subject_id' => (string) $tahfidz]);

        // The code is free again.
        $this->actingAs($admin)->post('admin/pengaturan/kelas', ['code' => '2', 'name' => 'Kelas Baru', 'is_active' => '1'])->assertSessionHas('message');
    }

    public function testStatementTextChangeRaisesTheVersion(): void
    {
        $admin     = $this->makeStaff('admin');
        $statement = model(ClassStatementModel::class, false)->where('code', 'data_benar')->first();
        $url       = 'admin/pengaturan/kelas/pernyataan/' . $statement['id'];

        $this->actingAs($admin)->post($url, ['class_type_id' => 'all', 'code' => 'data_benar', 'text' => $statement['text'], 'is_required' => '1', 'is_active' => '1'])
            ->assertSessionHas('message', lang('Pendaftaran.statements.saved'));
        $this->seeInDatabase('class_statements', ['id' => $statement['id'], 'version' => 1]);

        $this->actingAs($admin)->post($url, ['class_type_id' => 'all', 'code' => 'data_benar', 'text' => 'Data yang saya isi benar dan lengkap.', 'is_required' => '1', 'is_active' => '1'])
            ->assertSessionHas('message', lang('Pendaftaran.statements.savedNewVersion', [2]));
        $this->seeInDatabase('class_statements', ['id' => $statement['id'], 'version' => 2, 'text' => 'Data yang saya isi benar dan lengkap.']);
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'class_statements', 'subject_id' => (string) $statement['id']]);
    }

    public function testCreatesStatementsForOneClass(): void
    {
        $admin   = $this->makeStaff('admin');
        $tahfidz = $this->makeClassType(2, 'Kelas Tahfidz');

        $this->actingAs($admin)->post('admin/pengaturan/kelas/pernyataan', ['class_type_id' => (string) $tahfidz, 'code' => 'siap_mondok', 'text' => 'Saya siap mondok.', 'is_required' => '1', 'is_active' => '1'])
            ->assertSessionHas('message');
        $this->seeInDatabase('class_statements', ['class_type_id' => $tahfidz, 'code' => 'siap_mondok', 'version' => 1, 'is_required' => 1]);
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'class_statements']);

        $this->actingAs($admin)->post('admin/pengaturan/kelas/pernyataan', ['class_type_id' => (string) $tahfidz, 'code' => 'siap_mondok', 'text' => 'Lagi.']);
        $this->assertSame(lang('Pendaftaran.statements.codeTaken', ['siap_mondok']), session('errors')['code']);

        $this->actingAs($admin)->post('admin/pengaturan/kelas/pernyataan', ['class_type_id' => 'all', 'code' => 'Data Benar', 'text' => 'X']);
        $this->assertSame(lang('Pendaftaran.statements.codeInvalid'), session('errors')['code']);

        $this->actingAs($admin)->post('admin/pengaturan/kelas/pernyataan', ['class_type_id' => '999', 'code' => 'lain', 'text' => 'X']);
        $this->assertSame(lang('Pendaftaran.statements.scopeInvalid'), session('errors')['class_type_id']);

        $this->actingAs($admin)->post('admin/pengaturan/kelas/pernyataan', ['class_type_id' => 'all', 'code' => 'kosong', 'text' => '']);
        $this->assertArrayHasKey('text', session('errors'));
    }

    public function testMovesAndDeletesStatements(): void
    {
        $admin  = $this->makeStaff('admin');
        $model  = model(ClassStatementModel::class, false);
        $second = (int) $model->insert(['class_type_id' => null, 'code' => 'tata_tertib', 'text' => 'Saya mematuhi tata tertib.', 'sort_order' => 2]);
        $first  = (int) $model->where('code', 'data_benar')->first()['id'];

        $this->actingAs($admin)->post('admin/pengaturan/kelas/pernyataan/' . $second . '/urutan', ['direction' => 'up'])->assertSessionHas('message');
        $this->seeInDatabase('class_statements', ['id' => $second, 'sort_order' => 1]);
        $this->seeInDatabase('class_statements', ['id' => $first, 'sort_order' => 2]);

        $registration = $this->makeRegistration();
        db_connect()->table('consent_records')->insert([
            'registration_id' => $registration['id'], 'statement_id' => $first, 'statement_code' => 'data_benar', 'text' => 'X', 'version' => 1, 'answer' => 1, 'answered_at' => date('Y-m-d H:i:s'),
        ]);

        $this->actingAs($admin)->post('admin/pengaturan/kelas/pernyataan/' . $first . '/hapus')
            ->assertSessionHas('error', lang('Pendaftaran.statements.inUse', ['data_benar']));
        $this->actingAs($admin)->post('admin/pengaturan/kelas/pernyataan/' . $second . '/hapus')->assertSessionHas('message');
        $this->dontSeeInDatabase('class_statements', ['id' => $second]);
        $this->seeInDatabase('class_statements', ['id' => $first]);
    }
}
