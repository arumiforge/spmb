<?php

declare(strict_types=1);

use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Modules\Berkas\Database\Seeds\InstallSeeder;
use Modules\Berkas\Models\DocumentTypeModel;
use Modules\Berkas\Services\DocumentService;
use Tests\Support\Berkas\BerkasTestHelpers;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;

/**
 * Document types and photo settings (/admin/pengaturan/berkas): React pages Berkas/Pengaturan and
 * Berkas/JenisBerkas (D-118 kinds and due moments). Example files: BerkasContohTest.
 *
 * @internal
 */
final class BerkasPengaturanTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use BerkasTestHelpers;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->resetServices();
        $this->seedTypes();
    }

    protected function tearDown(): void
    {
        $this->removeStoredFiles();

        foreach (['Berkas.imageMaxEdge', 'Berkas.imageQuality', 'Berkas.deadline', 'School.languageAr'] as $key) {
            setting()->forget($key);
        }

        parent::tearDown();
    }

    public function testInstallSeederIsIdempotentAndOrdered(): void
    {
        (new InstallSeeder(config('Database')))->run();

        $active = model(DocumentTypeModel::class)->active();
        $this->assertSame(['kk', 'akta', 'foto', 'sk-aktif', 'rapor-skl'], array_column($active, 'code'));
        $this->assertSame('1', (string) $active[4]['may_follow']);
    }

    public function testGuestIsSentToSignIn(): void
    {
        $kk = $this->type('kk');

        foreach (['admin/pengaturan/berkas', 'admin/pengaturan/berkas/tambah', "admin/pengaturan/berkas/{$kk['id']}/ubah"] as $url) {
            $this->get($url)->assertRedirectTo(site_url('masuk'));
        }

        $this->post('admin/pengaturan/berkas', ['imageMaxEdge' => '1200'])->assertRedirectTo(site_url('masuk'));
        $this->post("admin/pengaturan/berkas/{$kk['id']}/hapus")->assertRedirectTo(site_url('masuk'));
    }

    public function testStaffWithoutPermissionIsTurnedAway(): void
    {
        $panitia = $this->makeUser('panitia1', 'panitia');
        $kk      = $this->type('kk');
        $denied  = site_url('admin/akses-ditolak');

        foreach (['admin/pengaturan/berkas', 'admin/pengaturan/berkas/tambah', "admin/pengaturan/berkas/{$kk['id']}/ubah"] as $url) {
            $this->actingAs($panitia)->get($url)->assertRedirectTo($denied);
        }

        $this->actingAs($panitia)->post('admin/pengaturan/berkas', ['imageMaxEdge' => '1200'])->assertRedirectTo($denied);
        $this->actingAs($panitia)->post('admin/pengaturan/berkas/tambah', ['name' => 'X'])->assertRedirectTo($denied);
        $this->actingAs($panitia)->post("admin/pengaturan/berkas/{$kk['id']}/ubah", ['name' => 'X'])->assertRedirectTo($denied);
        $this->actingAs($panitia)->post("admin/pengaturan/berkas/{$kk['id']}/pindah", ['arah' => 'turun'])->assertRedirectTo($denied);
        $this->actingAs($panitia)->post("admin/pengaturan/berkas/{$kk['id']}/hapus")->assertRedirectTo($denied);
        $this->assertNotNull(model(DocumentTypeModel::class)->find($kk['id']));
    }

    public function testSettingsPageListsTypesAndSettings(): void
    {
        $admin = $this->makeUser('admin1', 'admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/pengaturan/berkas'), 'Berkas/Pengaturan', function (array $props): void {
            $this->assertSame('Berkas Wajib', $props['title']);
            $this->assertSame(['imageMaxEdge' => 1600, 'imageQuality' => 80, 'deadline' => ''], $props['settings']);
            $this->assertSame(site_url('admin/pengaturan/berkas/tambah'), $props['links']['add']);
            $this->assertSame(['kk', 'akta', 'foto', 'sk-aktif', 'rapor-skl'], array_column($props['types'], 'code'));

            [$kk, , $foto, $sk, $rapor] = $props['types'];
            $this->assertSame(['paper', false, 'reregistration', 'registration', null], [$kk['kind'], $kk['inForm'], $kk['dueSelf'], $kk['dueAssisted'], $kk['rules']]);
            $this->assertSame(['upload', true, true, 'JPG atau PNG, maksimal 2 MB'], [$foto['kind'], $foto['inForm'], $foto['showOnCard'], $foto['rules']]);
            $this->assertSame([true, false], [$sk['required'], $sk['mayFollow']]);
            $this->assertTrue($rapor['mayFollow']);
            $this->assertSame(site_url("admin/pengaturan/berkas/{$kk['id']}/ubah"), $kk['urls']['edit']);
            $this->assertSame('Diserahkan kertasnya', $props['t']['Berkas']['badgePaper']);
        });
    }

    public function testFormPages(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $foto  = $this->type('foto');

        $this->assertInertia($this->actingAs($admin)->get('admin/pengaturan/berkas/tambah'), 'Berkas/JenisBerkas', function (array $props): void {
            $this->assertTrue($props['isNew']);
            $this->assertSame(['upload', '2', 'MB', ['jpg', 'png', 'pdf']], [$props['values']['kind'], $props['values']['max_size'], $props['values']['size_unit'], $props['values']['formats']]);
            $this->assertSame(['en', 'ar'], $props['locales']);
            $this->assertArrayHasKey('name_en', $props['values']);
            $this->assertNull($props['template']);
            $this->assertNull($props['links']['delete']);
            $this->assertSame(site_url('admin/pengaturan/berkas/tambah'), $props['links']['action']);
        });

        $this->assertInertia($this->actingAs($admin)->get("admin/pengaturan/berkas/{$foto['id']}/ubah"), 'Berkas/JenisBerkas', function (array $props) use ($foto): void {
            $this->assertFalse($props['isNew']);
            $values = $props['values'];
            $this->assertSame(['foto', 'Pas Foto', true, true, ['jpg', 'png']], [$values['code'], $values['name'], $values['in_form'], $values['show_on_card'], $values['formats']]);
            $this->assertSame(site_url("admin/pengaturan/berkas/{$foto['id']}/hapus"), $props['links']['delete']);
            $this->assertSame('Pas Foto', $props['breadcrumbs'][3]['label']);
        });

        $result = $this->actingAs($admin)->get('admin/pengaturan/berkas/9999/ubah');
        $result->assertRedirectTo(site_url('admin/pengaturan/berkas'));
        $result->assertSessionHas('error', lang('Berkas.typeNotFound'));
    }

    public function testOnlySwitchedOnLanguagesGetTranslationFields(): void
    {
        setting('School.languageAr', false);

        $this->assertInertia($this->actingAs($this->makeUser('admin1', 'admin'))->get('admin/pengaturan/berkas/tambah'), 'Berkas/JenisBerkas', function (array $props): void {
            $this->assertSame(['en'], $props['locales']);
            $this->assertArrayNotHasKey('name_ar', $props['values']);
        });
    }

    public function testAdminAddsAndEditsAnUploadType(): void
    {
        $admin = $this->makeUser('admin1', 'admin');

        $result = $this->actingAs($admin)->post('admin/pengaturan/berkas/tambah', $this->typeForm([
            'name'     => 'Surat Keterangan Sehat', 'code' => 'Sehat', 'description' => 'Dari puskesmas', 'name_en' => 'Health certificate',
            'max_size' => '1', 'size_unit' => 'MB', 'formats' => ['jpg', 'pdf'], 'is_required' => '0', 'may_follow' => '1',
            'due_self' => 'reregistration', 'due_assisted' => 'none',
        ]));
        $result->assertRedirectTo(site_url('admin/pengaturan/berkas'));
        $result->assertSessionHas('message', lang('Berkas.typeSaved'));

        $type = $this->type('sehat');
        $this->assertSame(['upload', 'jpg,jpeg,pdf', '1024', '0', '1', 'reregistration', 'none', 'Health certificate'], [$type['kind'], $type['extensions'], (string) $type['max_size_kb'], (string) $type['is_required'], (string) $type['may_follow'], $type['due_self'], $type['due_assisted'], $type['name_en']]);
        $this->assertSame('sehat', array_column(model(DocumentTypeModel::class)->active(), 'code')[5]);
        $this->seeInDatabase('audit_logs', ['event' => 'created', 'subject_type' => 'document_types', 'subject_id' => $type['id']]);

        $this->actingAs($admin)->post("admin/pengaturan/berkas/{$type['id']}/ubah", $this->typeForm([
            'name' => 'Surat Sehat', 'code' => 'sehat', 'max_size' => '700', 'size_unit' => 'KB', 'formats' => ['pdf'], 'is_active' => '0',
        ]))->assertRedirectTo(site_url('admin/pengaturan/berkas'));

        $type = $this->type('sehat');
        $this->assertSame(['Surat Sehat', 'pdf', '700', '1', '0', '0'], [$type['name'], $type['extensions'], (string) $type['max_size_kb'], (string) $type['is_required'], (string) $type['is_active'], (string) $type['may_follow']]);
        $this->assertNotContains('sehat', array_column(model(DocumentTypeModel::class)->active(), 'code'));
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'document_types', 'subject_id' => $type['id']]);
    }

    public function testPaperTypeKeepsItsSizeAndIgnoresUploadOptions(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $kk    = $this->type('kk');

        $this->actingAs($admin)->post('admin/pengaturan/berkas/tambah', $this->typeForm([
            'name'     => 'Ijazah TK', 'code' => 'ijazah-tk', 'kind' => 'paper', 'in_form' => '1', 'show_on_card' => '1',
            'max_size' => '', 'formats' => [], 'due_self' => 'reregistration',
        ]))->assertRedirectTo(site_url('admin/pengaturan/berkas'));

        $type = $this->type('ijazah-tk');
        $this->assertSame(['paper', '0', '0', 'reregistration', '2048', 'jpg,jpeg,png,pdf'], [$type['kind'], (string) $type['in_form'], (string) $type['show_on_card'], $type['due_self'], (string) $type['max_size_kb'], $type['extensions']]);

        // Editing a paper type without a size keeps the stored one.
        $this->actingAs($admin)->post("admin/pengaturan/berkas/{$kk['id']}/ubah", $this->typeForm([
            'name' => 'Kartu Keluarga', 'code' => 'kk', 'kind' => 'paper', 'max_size' => 'x', 'formats' => [],
        ]))->assertRedirectTo(site_url('admin/pengaturan/berkas'));
        $this->assertSame([(string) $kk['max_size_kb'], $kk['extensions']], [(string) $this->type('kk')['max_size_kb'], $this->type('kk')['extensions']]);
    }

    public function testATypeInsideTheFormIsDueAtRegistrationForSelfRegistered(): void
    {
        $sk = $this->type('sk-aktif');

        $this->actingAs($this->makeUser('admin1', 'admin'))->post("admin/pengaturan/berkas/{$sk['id']}/ubah", $this->typeForm([
            'name' => $sk['name'], 'code' => 'sk-aktif', 'in_form' => '1', 'due_self' => 'none', 'due_assisted' => 'reregistration',
        ]))->assertRedirectTo(site_url('admin/pengaturan/berkas'));

        $sk = $this->type('sk-aktif');
        $this->assertSame(['1', 'registration', 'reregistration'], [(string) $sk['in_form'], $sk['due_self'], $sk['due_assisted']]);
    }

    public function testOnlyOneImageTypePrintsOnTheCard(): void
    {
        $admin = $this->makeUser('admin1', 'admin');

        // A type that accepts PDF cannot be the card photo.
        $this->actingAs($admin)->post('admin/pengaturan/berkas/tambah', $this->typeForm(['name' => 'Foto Lain', 'code' => 'foto-lain', 'show_on_card' => '1', 'formats' => ['jpg', 'pdf']]))
            ->assertSessionHas('errors', ['show_on_card' => lang('Berkas.fieldShowOnCardError')]);
        $this->assertNull(model(DocumentTypeModel::class)->where('code', 'foto-lain')->first());

        $this->actingAs($admin)->post('admin/pengaturan/berkas/tambah', $this->typeForm(['name' => 'Foto Lain', 'code' => 'foto-lain', 'show_on_card' => '1', 'formats' => ['jpg', 'png']]))
            ->assertRedirectTo(site_url('admin/pengaturan/berkas'));

        $this->assertSame('1', (string) $this->type('foto-lain')['show_on_card']);
        $this->assertSame('0', (string) $this->type('foto')['show_on_card']);
        $this->assertSame('foto-lain', model(DocumentTypeModel::class)->cardPhoto()['code']);
    }

    public function testValidationErrors(): void
    {
        $admin = $this->makeUser('admin1', 'admin');

        $this->actingAs($admin)->post('admin/pengaturan/berkas/tambah', $this->typeForm([
            'name' => '', 'code' => 'kk', 'max_size' => '50', 'size_unit' => 'KB', 'formats' => [], 'due_self' => 'kapan-saja',
        ]))->assertRedirect();

        $errors = $_SESSION['errors'] ?? [];
        $this->assertArrayHasKey('name', $errors);
        $this->assertSame(lang('Berkas.fieldCodeTaken'), $errors['code']);
        $this->assertSame(lang('Berkas.fieldFormatsError'), $errors['formats']);
        $this->assertSame(lang('Berkas.fieldDueError'), $errors['due_self']);

        $this->actingAs($admin)->post('admin/pengaturan/berkas/tambah', $this->typeForm(['name' => 'A', 'code' => 'a b', 'kind' => 'kertas', 'name_en' => str_repeat('x', 101)]))->assertRedirect();
        $errors = $_SESSION['errors'] ?? [];
        $this->assertSame(lang('Berkas.fieldCodeError'), $errors['code']);
        $this->assertSame(lang('Berkas.fieldKindError'), $errors['kind']);
        $this->assertSame(lang('App.translationTooLong', ['100']), $errors['name_en']);

        // Size is checked in KB after the unit: 11 MB is too large, 0.5 MB is fine.
        $this->actingAs($admin)->post('admin/pengaturan/berkas/tambah', $this->typeForm(['name' => 'B', 'code' => 'b', 'max_size' => '11', 'size_unit' => 'MB']))
            ->assertSessionHas('errors', ['max_size' => lang('Berkas.fieldMaxSizeError')]);
        $this->actingAs($admin)->post('admin/pengaturan/berkas/tambah', $this->typeForm(['name' => 'B', 'code' => 'b', 'max_size' => '0.5', 'size_unit' => 'MB']))
            ->assertRedirectTo(site_url('admin/pengaturan/berkas'));
        $this->assertSame('512', (string) $this->type('b')['max_size_kb']);
    }

    public function testMoveSwapsNeighbours(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $foto  = $this->type('foto');

        $this->actingAs($admin)->post("admin/pengaturan/berkas/{$foto['id']}/pindah", ['arah' => 'naik'])->assertRedirectTo(site_url('admin/pengaturan/berkas'));
        $this->assertSame(['kk', 'foto', 'akta', 'sk-aktif', 'rapor-skl'], array_column(model(DocumentTypeModel::class)->active(), 'code'));

        $this->actingAs($admin)->post("admin/pengaturan/berkas/{$foto['id']}/pindah", ['arah' => 'naik'])->assertRedirect();
        $this->actingAs($admin)->post("admin/pengaturan/berkas/{$foto['id']}/pindah", ['arah' => 'naik'])->assertRedirect();
        $this->assertSame(['foto', 'kk', 'akta', 'sk-aktif', 'rapor-skl'], array_column(model(DocumentTypeModel::class)->active(), 'code'));
        $this->seeInDatabase('audit_logs', ['event' => 'updated', 'subject_type' => 'document_types', 'subject_id' => $foto['id']]);

        $this->actingAs($admin)->post('admin/pengaturan/berkas/9999/pindah', ['arah' => 'naik'])->assertSessionHas('error', lang('Berkas.typeNotFound'));
    }

    public function testDeleteOnlyWhenUnused(): void
    {
        $admin = $this->makeUser('admin1', 'admin');
        $kk    = $this->type('kk');
        $akta  = $this->type('akta');
        (new DocumentService())->ensure($this->makeRegistration(), $kk);

        $this->actingAs($admin)->post("admin/pengaturan/berkas/{$kk['id']}/hapus")->assertSessionHas('error', lang('Berkas.deleteInUse'));
        $this->assertNotNull(model(DocumentTypeModel::class)->find($kk['id']));

        $this->actingAs($admin)->post("admin/pengaturan/berkas/{$akta['id']}/hapus")->assertSessionHas('message', lang('Berkas.deleted'));
        $this->assertNull(model(DocumentTypeModel::class)->find($akta['id']));
        $this->seeInDatabase('audit_logs', ['event' => 'deleted', 'subject_type' => 'document_types', 'subject_id' => $akta['id']]);

        $this->actingAs($admin)->post("admin/pengaturan/berkas/{$akta['id']}/hapus")->assertSessionHas('error', lang('Berkas.typeNotFound'));
    }

    public function testImageSettingsAreSavedAndAudited(): void
    {
        $admin = $this->makeUser('admin1', 'admin');

        $result = $this->actingAs($admin)->post('admin/pengaturan/berkas', ['imageMaxEdge' => '1200', 'imageQuality' => '75', 'deadline' => '2027-03-31']);
        $result->assertRedirectTo(site_url('admin/pengaturan/berkas'));
        $result->assertSessionHas('message', lang('Berkas.settingsSaved'));

        $this->assertSame(1200, (int) setting('Berkas.imageMaxEdge'));
        $this->assertSame(75, (int) setting('Berkas.imageQuality'));
        $this->assertSame('2027-03-31', setting('Berkas.deadline'));
        $this->seeInDatabase('audit_logs', ['event' => 'settings_updated', 'subject_id' => 'Berkas']);

        $this->actingAs($admin)->post('admin/pengaturan/berkas', ['imageMaxEdge' => '100', 'imageQuality' => '99', 'deadline' => 'besok'])
            ->assertSessionHas('errors', [
                'imageMaxEdge' => lang('Berkas.imageMaxEdgeError'),
                'imageQuality' => lang('Berkas.imageQualityError'),
                'deadline'     => lang('Berkas.deadlineError'),
            ]);
        $this->assertSame(1200, (int) setting('Berkas.imageMaxEdge'));
    }

    /**
     * Type form data as the React page sends it (multipart, booleans as 1/0).
     *
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    private function typeForm(array $values): array
    {
        return $values + [
            'name'             => 'Berkas Baru', 'code' => 'baru', 'description' => '', 'kind' => 'upload', 'in_form' => '0',
            'due_self'         => 'registration', 'due_assisted' => 'registration', 'show_on_card' => '0',
            'is_required'      => '1', 'may_follow' => '0', 'is_active' => '1', 'max_size' => '2', 'size_unit' => 'MB',
            'formats'          => ['jpg', 'png', 'pdf'], 'template_enabled' => '0', 'template_label' => '', 'remove_template' => '0',
        ];
    }
}
