<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;
use Config\Services;
use Modules\Pesan\Database\Seeds\DemoSeeder;
use Modules\Pesan\Models\NotificationTemplateModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Pengaturan → Templat Pesan (overhaul stage 14, D-158): who may open it, the list, adding and editing with
 * the closed placeholder list (D-126 data refused), one active template per automatic event, the fixed unique
 * code, soft delete and the audit rows.
 *
 * @internal
 */
final class TemplatPesanTest extends CIUnitTestCase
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
        parent::tearDown();
    }

    private function fresh(): void
    {
        $_SESSION = [];
        Services::resetSingle('auth');
    }

    private function user(string $group): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private static function template(string $code): array
    {
        $row = model(NotificationTemplateModel::class, false)->withDeleted()->where('code', $code)->first();
        self::assertIsArray($row);

        return $row;
    }

    public function testPagesByPermission(): void
    {
        $this->get('admin/pengaturan/templat-pesan')->assertRedirectTo(site_url('masuk'));

        $panitia = $this->user('panitia');
        $this->actingAs($panitia)->get('admin/pengaturan/templat-pesan')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->get('admin/pengaturan/templat-pesan/tambah')->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post('admin/pengaturan/templat-pesan/tambah', ['name' => 'X', 'body' => 'Halo'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        $id = (int) self::template('pesan_umum')['id'];
        $this->actingAs($panitia)->post("admin/pengaturan/templat-pesan/{$id}/aktifkan", ['aktif' => '1'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->actingAs($panitia)->post("admin/pengaturan/templat-pesan/{$id}/hapus")->assertRedirectTo(site_url('admin/akses-ditolak'));
        $this->assertSame(0, (int) self::template('pesan_umum')['is_active']);

        foreach (['admin', 'superadmin'] as $group) {
            $user = $this->user($group);
            $this->assertInertia($this->actingAs($user)->get('admin/pengaturan/templat-pesan'), 'Pesan/TemplatPesan');
            $this->assertInertia($this->actingAs($user)->get('admin/pengaturan/templat-pesan/tambah'), 'Pesan/TemplatPesanForm');
            $this->assertInertia($this->actingAs($user)->get("admin/pengaturan/templat-pesan/{$id}/ubah"), 'Pesan/TemplatPesanForm');
        }
    }

    public function testListShowsTheStartingTemplates(): void
    {
        $this->assertInertia($this->actingAs($this->user('admin'))->get('admin/pengaturan/templat-pesan'), 'Pesan/TemplatPesan', function (array $props): void {
            $this->assertSame(['Pendaftaran diterima', 'Hasil seleksi terbit', 'Pesan umum'], array_column($props['templates'], 'name'));
            $this->assertSame(['Pendaftaran diterima', 'Hasil seleksi terbit', null], array_column($props['templates'], 'eventLabel'));
            $this->assertSame([false, false, false], array_column($props['templates'], 'active'));
            $this->assertStringStartsWith('Halo Bapak/Ibu, Pendaftaran {nama}', $props['templates'][0]['preview']);
            $this->assertSame('Templat Pesan', $props['breadcrumbs'][2]['label']);
        });

        $this->assertInertia($this->actingAs($this->user('admin'))->get('admin/pengaturan/templat-pesan/tambah'), 'Pesan/TemplatPesanForm', function (array $props): void {
            $this->assertSame('nama', $props['placeholders'][0]['key']);
            $this->assertSame('Nama calon murid', $props['placeholders'][0]['label']);
            $this->assertNotContains('penghasilan', array_column($props['placeholders'], 'key'));
            $this->assertSame(1000, $props['limits']['body']);
            $this->assertSame('Templat Pesan', $props['breadcrumbs'][2]['label']);
        });
    }

    public function testCreateMakesAUniqueCodeAndAudits(): void
    {
        $admin  = $this->user('admin');
        $result = $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/tambah', ['name' => 'Pesan umum', 'body' => 'Halo {nama}, nomor {nomor}.', 'event' => '', 'is_active' => '1']);
        $result->assertRedirectTo(site_url('admin/pengaturan/templat-pesan'));
        $result->assertSessionHas('message', 'Templat "Pesan umum" disimpan.');

        $row = model(NotificationTemplateModel::class, false)->where('code', 'pesan_umum_2')->first();
        $this->assertNotNull($row);
        $this->assertSame(1, (int) $row['is_active']);
        $this->assertNull($row['event']);
        $this->seeInDatabase('audit_logs', ['event' => 'notification_template_created', 'subject_type' => 'notification_templates', 'subject_id' => $row['id']]);

        // A deleted template keeps its code: the next one gets a new number.
        model(NotificationTemplateModel::class, false)->delete((int) $row['id']);
        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/tambah', ['name' => 'Pesan  umum!', 'body' => 'Halo', 'event' => '', 'is_active' => '0']);
        $this->assertNotNull(model(NotificationTemplateModel::class, false)->where('code', 'pesan_umum_3')->first());

        // The code stays when the name changes.
        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/' . $row['id'] . '/ubah', ['name' => 'Lain', 'body' => 'Halo', 'event' => '', 'is_active' => '0'])
            ->assertSessionHas('error', 'Templat pesan tidak ditemukan.');
        $start = self::template('pesan_umum');
        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/' . $start['id'] . '/ubah', ['name' => 'Pengumuman umum', 'body' => $start['body'], 'event' => '', 'is_active' => '0'])
            ->assertSessionHas('message', 'Perubahan templat "Pengumuman umum" disimpan.');
        $this->assertSame('Pengumuman umum', self::template('pesan_umum')['name']);
        $this->seeInDatabase('audit_logs', ['event' => 'notification_template_updated', 'subject_id' => $start['id']]);
    }

    public function testUnknownAndPrivatePlaceholdersAreRefused(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/tambah', ['name' => 'Uji', 'body' => 'Halo {nama} {alamat_rumah}', 'event' => ''])
            ->assertSessionHas('errors', ['body' => 'Kode {alamat_rumah} tidak dikenal. Pakai hanya kode dari tombol "Sisipkan data".']);

        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/tambah', ['name' => 'Uji', 'body' => 'Penghasilan {penghasilan}, NIK {nik}', 'event' => ''])
            ->assertSessionHas('errors', ['body' => 'Kode {penghasilan}, {nik} tidak dikenal. Pakai hanya kode dari tombol "Sisipkan data". Data penghasilan, pekerjaan, NIK, dan NISN tidak boleh dikirim lewat WhatsApp.']);

        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/tambah', ['name' => '', 'body' => str_repeat('a', 1001), 'event' => 'lain'])
            ->assertSessionHas('errors', ['name' => 'Isi nama templat.', 'body' => 'Isi pesan paling banyak 1000 huruf.', 'event' => 'Pilih kapan templat ini dipakai.']);

        $this->assertSame(3, model(NotificationTemplateModel::class, false)->countAllResults());
        $this->dontSeeInDatabase('audit_logs', ['event' => 'notification_template_created']);
    }

    public function testOnlyOneActiveTemplatePerEvent(): void
    {
        $admin = $this->user('admin');
        $start = self::template('pendaftaran_diterima');

        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/' . $start['id'] . '/aktifkan', ['aktif' => '1'])
            ->assertSessionHas('message', 'Templat "Pendaftaran diterima" menyala.');
        $this->assertSame(1, (int) self::template('pendaftaran_diterima')['is_active']);

        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/tambah', ['name' => 'Pendaftaran masuk', 'body' => 'Halo, {nama} sudah terdaftar.', 'event' => 'registration_received', 'is_active' => '1'])
            ->assertSessionHas('message', 'Templat "Pendaftaran masuk" disimpan. Templat "Pendaftaran diterima" dimatikan karena hanya satu templat yang bisa menyala untuk pesan otomatis yang sama.');

        $this->assertSame(0, (int) self::template('pendaftaran_diterima')['is_active']);
        $this->assertSame('Pendaftaran masuk', model(NotificationTemplateModel::class, false)->activeFor('registration_received')['name'] ?? null);
        $this->assertSame(1, model(NotificationTemplateModel::class, false)->where('event', 'registration_received')->where('is_active', 1)->countAllResults());
        $this->seeInDatabase('audit_logs', ['event' => 'notification_template_updated', 'subject_id' => $start['id'], 'description' => 'Templat pesan dimatikan otomatis: Pendaftaran diterima']);

        // Switching the start template back on switches the new one off; another event is untouched.
        $result = self::template('hasil_terbit');
        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/' . $result['id'] . '/aktifkan', ['aktif' => '1']);
        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/' . $start['id'] . '/aktifkan', ['aktif' => '1']);
        $this->assertSame((int) $start['id'], (int) model(NotificationTemplateModel::class, false)->activeFor('registration_received')['id']);
        $this->assertSame((int) $result['id'], (int) model(NotificationTemplateModel::class, false)->activeFor('result_published')['id']);

        $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/' . $start['id'] . '/aktifkan', ['aktif' => '0'])
            ->assertSessionHas('message', 'Templat "Pendaftaran diterima" dimatikan.');
        $this->assertNull(model(NotificationTemplateModel::class, false)->activeFor('registration_received'));
    }

    public function testDeleteIsSoftAndAudited(): void
    {
        $admin = $this->user('superadmin');
        $start = self::template('hasil_terbit');
        model(NotificationTemplateModel::class, false)->update((int) $start['id'], ['is_active' => 1]);

        $response = $this->actingAs($admin)->post('admin/pengaturan/templat-pesan/' . $start['id'] . '/hapus');
        $response->assertRedirectTo(site_url('admin/pengaturan/templat-pesan'));
        $response->assertSessionHas('message', 'Templat "Hasil seleksi terbit" dihapus.');

        $this->assertNotNull(self::template('hasil_terbit')['deleted_at']);
        $this->assertNull(model(NotificationTemplateModel::class, false)->activeFor('result_published'));
        $this->seeInDatabase('audit_logs', ['event' => 'notification_template_deleted', 'subject_type' => 'notification_templates', 'subject_id' => $start['id']]);

        $this->actingAs($admin)->get('admin/pengaturan/templat-pesan/' . $start['id'] . '/ubah')->assertSessionHas('error', 'Templat pesan tidak ditemukan.');
    }

    public function testDemoSeederSwitchesTheStartingTemplatesOnOnce(): void
    {
        setting('Pesan.driver', '');
        $seeder = Database::seeder();
        $seeder->setSilent(true)->call(DemoSeeder::class);
        $seeder->call(DemoSeeder::class);

        $this->assertSame('fake', setting('Pesan.driver'));
        $this->assertSame(3, model(NotificationTemplateModel::class, false)->where('is_active', 1)->countAllResults());

        setting('Pesan.driver', 'fonnte');
        $seeder->call(DemoSeeder::class);
        $this->assertSame('fonnte', setting('Pesan.driver'));

        foreach (['driver', 'webhookSecret'] as $key) {
            setting()->forget('Pesan.' . $key);
        }
    }
}
