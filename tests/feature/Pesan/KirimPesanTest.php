<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Drivers\FakeDriver;
use Modules\Pesan\Models\NotificationTemplateModel;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Kirim Pesan (D-125, D-158): roles, templates and filters on the screen, the preview with counts and one rendered
 * example, sending now or later, the one-time key against double submits, and the ready-message fallback without a
 * provider (wa.me links, nothing queued).
 *
 * @internal
 */
final class KirimPesanTest extends CIUnitTestCase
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
        Drivers::use(new FakeDriver());
        Time::setTestNow('2027-02-01 08:00:00');
    }

    protected function tearDown(): void
    {
        $this->fresh();
        Drivers::useDefault();
        Time::setTestNow();
        parent::tearDown();
    }

    private function fresh(): void
    {
        $_SESSION = [];
        Services::resetSingle('auth');
    }

    private function staff(string $group): User
    {
        $user = $this->makeStaff($group);
        $user->activate();

        return $user;
    }

    private function template(string $body = 'Halo Bapak/Ibu {nama}, nomor {nomor}.', ?string $event = null, int $active = 1): int
    {
        return (int) model(NotificationTemplateModel::class, false)->insert([
            'code' => 'uji_' . bin2hex(random_bytes(3)), 'name' => 'Pengingat berkas', 'body' => $body, 'event' => $event, 'is_active' => $active,
        ]);
    }

    public function testRolesAndGuests(): void
    {
        $routes = [['get', 'admin/pesan'], ['post', 'admin/pesan']];
        $denied = [$this->staff('pimpinan'), $this->staff('bendahara')];

        foreach ($routes as [$method, $url]) {
            $this->fresh();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->fresh();
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        foreach (['admin', 'panitia', 'superadmin'] as $group) {
            $this->fresh();
            $this->actingAs($this->staff($group))->get('admin/pesan')->assertOK();
        }
    }

    public function testScreenListsActiveTemplatesManualFirstAndTheFilters(): void
    {
        db_connect()->table('notification_templates')->where('code', 'hasil_terbit')->update(['is_active' => 1]);
        $manual = $this->template();
        $this->template('Mati', null, 0);
        $this->makeWave();

        $this->assertInertia($this->actingAs($this->staff('panitia'))->get('admin/pesan'), 'Pesan/KirimPesan', function (array $props) use ($manual): void {
            $this->assertSame([$manual], array_column(array_filter($props['templates'], static fn (array $t): bool => $t['manual']), 'id'));
            $this->assertSame([true, false], array_column($props['templates'], 'manual'), 'manual templates first, switched-off ones left out');
            $this->assertSame('Hasil seleksi terbit', $props['templates'][1]['event']);
            $this->assertSame(['gelombang', 'kelas', 'status', 'berkas', 'tes', 'hasil'], array_column($props['filters'], 'key'), 'no test sessions yet: no session filter');
            $this->assertTrue($props['provider']['connected']);
            $this->assertTrue($props['provider']['fake']);
            $this->assertNull($props['preview']);
            $this->assertNull($props['fallback']);
            $this->assertMatchesRegularExpression('/\A[0-9a-f]{32}\z/', $props['token']);
            $this->assertSame('Kirim Pesan', $props['breadcrumbs'][2]['label']);
        });
    }

    public function testPreviewCountsSkippedChildrenAndRendersOneExample(): void
    {
        $tpl  = $this->template();
        $budi = $this->makeRegistration(['full_name' => 'Budi Santoso', 'name_key' => 'budi santoso']);
        $agus = $this->makeRegistration(['full_name' => 'Agus Salim', 'name_key' => 'agus salim', 'contact_phone' => '0291']);
        $this->makeRegistration(['full_name' => 'Eko Batal', 'name_key' => 'eko batal', 'status' => 'cancelled']);

        $this->assertInertia($this->actingAs($this->staff('admin'))->get('admin/pesan?templat=' . $tpl), 'Pesan/KirimPesan', function (array $props) use ($tpl, $budi): void {
            $this->assertSame($tpl, $props['selection']['template']);
            $this->assertSame(2, $props['preview']['total']);
            $this->assertSame(1, $props['preview']['valid']);
            $this->assertSame(1, $props['preview']['skipped']);
            $this->assertSame('Budi Santoso', $props['preview']['example']['name'], 'the first child with a valid number');
            $this->assertSame('Halo Bapak/Ibu Budi Santoso, nomor ' . $budi['registration_number'] . '.', $props['preview']['example']['body']);
            $this->assertStringEndsWith('7001', (string) $props['preview']['example']['phone']);
            $this->assertStringNotContainsString('628123456', (string) $props['preview']['example']['phone'], 'only the last 4 digits');
        });

        $this->assertInertia($this->actingAs($this->staff('admin'))->get('admin/pesan?templat=' . $tpl . '&pilih=' . $agus['id']), 'Pesan/KirimPesan', function (array $props) use ($agus): void {
            $this->assertSame([(int) $agus['id']], $props['selection']['ids']);
            $this->assertSame('Agus Salim', $props['selection']['picked'][0]['name']);
            $this->assertFalse($props['selection']['picked'][0]['hasNumber']);
            $this->assertSame(['total' => 1, 'valid' => 0, 'skipped' => 1], array_intersect_key($props['preview'], ['total' => 0, 'valid' => 0, 'skipped' => 0]));
            $this->assertNull($props['preview']['example']['phone']);
        });

        $page = $this->actingAs($this->staff('admin'))
            ->withHeaders($this->inertiaHeaders(['X-Inertia-Partial-Component' => 'Pesan/KirimPesan', 'X-Inertia-Partial-Data' => 'found']))
            ->get('admin/pesan?cari=santoso');
        $this->assertSame([(int) $budi['id']], array_column($this->inertiaPage($page)['props']['found'], 'id'));
    }

    public function testSendNowQueuesTheBatchAndOpensItsLog(): void
    {
        $tpl  = $this->template();
        $budi = $this->makeRegistration();
        $this->makeRegistration(['contact_phone' => '']);
        $admin = $this->staff('admin');

        $result = $this->actingAs($admin)->post('admin/pesan', ['templat' => $tpl, 'waktu' => 'sekarang', 'kunci' => 'kunci-uji-0123456789abcdef']);

        $batch = db_connect()->table('notification_batches')->get()->getRowArray();
        $this->assertNotNull($batch);
        $result->assertRedirectTo(url_to('riwayat-pesan.detail', $batch['id']));
        $result->assertSessionHas('message', 'Pesan untuk 1 orang tua masuk antrean dan dikirim bertahap. 1 anak dilewati karena nomor WhatsApp-nya tidak ada atau salah.');
        $this->assertSame(['manual', '2', '1', (string) $admin->id], [$batch['kind'], (string) $batch['total'], (string) $batch['skipped'], (string) $batch['created_by']]);
        $this->seeInDatabase('notifications', ['batch_id' => $batch['id'], 'registration_id' => $budi['id'], 'status' => 'queued', 'scheduled_at' => null]);
        $this->seeInDatabase('audit_logs', ['event' => 'notification_batch_created', 'subject_id' => (string) $batch['id']]);

        // The same screen posted twice (double click, back button): no second batch.
        $again = $this->actingAs($admin)->post('admin/pesan', ['templat' => $tpl, 'waktu' => 'sekarang', 'kunci' => 'kunci-uji-0123456789abcdef']);
        $again->assertRedirectTo(url_to('riwayat-pesan.detail', $batch['id']));
        $this->assertSame(1, db_connect()->table('notification_batches')->countAllResults());
        $this->assertSame(1, db_connect()->table('notifications')->countAllResults());
    }

    public function testSendLaterNeedsAFutureTime(): void
    {
        $tpl   = $this->template();
        $budi  = $this->makeRegistration();
        $admin = $this->staff('panitia');

        $past = $this->actingAs($admin)->post('admin/pesan', ['templat' => $tpl, 'pilih' => (string) $budi['id'], 'waktu' => 'nanti', 'jadwal' => '2027-02-01T07:00']);
        $past->assertRedirectTo(url_to('kirim-pesan') . '?templat=' . $tpl . '&pilih=' . $budi['id']);
        $past->assertSessionHas('errors', ['jadwal' => 'Waktu kirim harus nanti, bukan sekarang atau yang sudah lewat.']);

        $this->actingAs($admin)->post('admin/pesan', ['templat' => $tpl, 'pilih' => (string) $budi['id'], 'waktu' => 'nanti', 'jadwal' => 'besok'])
            ->assertSessionHas('errors', ['jadwal' => 'Isi tanggal dan jam kirim dengan benar.']);
        $this->assertSame(0, db_connect()->table('notification_batches')->countAllResults());

        $this->actingAs($admin)->post('admin/pesan', ['templat' => $tpl, 'pilih' => (string) $budi['id'], 'waktu' => 'nanti', 'jadwal' => '2027-02-03T09:30'])
            ->assertSessionHas('message', 'Pesan untuk 1 orang tua dijadwalkan pada 3 Februari 2027, 09.30 ' . setting('School.timezoneLabel') . '.');
        $this->seeInDatabase('notification_batches', ['scheduled_at' => '2027-02-03 09:30:00']);
        $this->seeInDatabase('notifications', ['registration_id' => $budi['id'], 'scheduled_at' => '2027-02-03 09:30:00']);
    }

    public function testSendRefusesSwitchedOffTemplatesAndEmptyAudiences(): void
    {
        $off = $this->template('Mati', null, 0);
        $tpl = $this->template();
        $this->makeRegistration(['contact_phone' => '']);
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('admin/pesan', ['templat' => $off])->assertSessionHas('errors', ['templat' => 'Pilih templat pesan yang menyala.']);
        $this->actingAs($admin)->post('admin/pesan', ['templat' => $tpl])->assertSessionHas('errors', ['penerima' => 'Tidak ada penerima dengan nomor WhatsApp yang benar. Ubah pilihan penerima.']);
        $this->assertSame(0, db_connect()->table('notification_batches')->countAllResults());
    }

    public function testWithoutAProviderTheScreenOffersReadyMessagesAndQueuesNothing(): void
    {
        Drivers::use(null);
        $tpl  = $this->template();
        $budi = $this->makeRegistration(['full_name' => 'Budi Santoso', 'name_key' => 'budi santoso', 'contact_phone' => '081234567001']);
        $this->makeRegistration(['full_name' => 'Citra Lestari', 'name_key' => 'citra lestari', 'contact_phone' => '']);
        $admin = $this->staff('admin');

        $this->assertInertia($this->actingAs($admin)->get('admin/pesan?templat=' . $tpl), 'Pesan/KirimPesan', function (array $props) use ($budi): void {
            $this->assertFalse($props['provider']['connected']);
            $this->assertSame(2, $props['fallback']['total']);
            $rows = array_column($props['fallback']['data'], null, 'name');
            $this->assertSame('https://wa.me/6281234567001?text=' . rawurlencode('Halo Bapak/Ibu Budi Santoso, nomor ' . $budi['registration_number'] . '.'), $rows['Budi Santoso']['url']);
            $this->assertNull($rows['Citra Lestari']['url']);
        });

        $this->actingAs($admin)->post('admin/pesan', ['templat' => $tpl])->assertSessionHas('error', 'Pesan belum bisa dikirim karena layanan WhatsApp belum tersambung.');
        $this->assertSame(0, db_connect()->table('notifications')->countAllResults());
        $this->assertSame(0, db_connect()->table('notification_batches')->countAllResults());
    }
}
