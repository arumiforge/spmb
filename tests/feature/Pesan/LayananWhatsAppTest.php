<?php

declare(strict_types=1);

use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Services;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Drivers\FakeDriver;
use Modules\Pesan\Libraries\Drivers\FonnteDriver;
use Modules\Pesan\Libraries\SecretBox;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Pengaturan → Layanan WhatsApp (overhaul stage 14, D-157): Super Admin only; the Fonnte token is stored
 * encrypted and never reaches the browser, the session or the audit log (only its last 4 characters are shown);
 * the device number, send pace, webhook secret (made on first save, rotated on request) and the test message.
 *
 * @internal
 */
final class LayananWhatsAppTest extends CIUnitTestCase
{
    use AuthenticationTesting;
    use FastDatabase;
    use FeatureTestTrait;
    use InertiaAssertions;
    use RegistrationFixtures;

    private const TOKEN = 'FonnteTokenRahasia-7Hk2';
    private const URL   = 'admin/pengaturan/layanan-whatsapp';

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fresh();
    }

    protected function tearDown(): void
    {
        foreach (['driver', 'fonnteToken', 'fonnteTokenHint', 'fonnteDevice', 'webhookSecret', 'batchSize', 'pauseSeconds', 'maxAttempts'] as $key) {
            setting()->forget('Pesan.' . $key);
        }

        Drivers::useDefault();
        FakeDriver::reset();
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
     * @param array<string, string> $changes
     *
     * @return array<string, string>
     */
    private static function form(array $changes = []): array
    {
        return $changes + ['driver' => 'fonnte', 'token' => self::TOKEN, 'device' => '0812-3456-7890', 'batchSize' => '30', 'pauseSeconds' => '2', 'maxAttempts' => '4'];
    }

    private static function body(TestResponse $result): string
    {
        return (string) $result->response()->getBody();
    }

    public function testOnlySuperAdminMayOpenIt(): void
    {
        $this->get(self::URL)->assertRedirectTo(site_url('masuk'));

        foreach (['panitia', 'admin'] as $group) {
            $user = $this->user($group);
            $this->actingAs($user)->get(self::URL)->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->post(self::URL, self::form())->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->post(self::URL . '/hapus-token')->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->post(self::URL . '/alamat-baru')->assertRedirectTo(site_url('admin/akses-ditolak'));
            $this->actingAs($user)->post(self::URL . '/kirim-uji', ['phone' => '081234567890'])->assertRedirectTo(site_url('admin/akses-ditolak'));
        }

        $this->assertSame('', (string) setting('Pesan.driver'));

        $this->assertInertia($this->actingAs($this->user('superadmin'))->get(self::URL), 'Pesan/LayananWhatsApp', function (array $props): void {
            $this->assertSame('none', $props['status']);
            $this->assertFalse($props['connected']);
            $this->assertNull($props['webhookUrl']);
            $this->assertSame('Layanan WhatsApp', $props['breadcrumbs'][2]['label']);
            $this->assertSame(['min' => 1, 'max' => 200], $props['limits']['batchSize']);
        });
    }

    public function testSavingFonnteEncryptsTheTokenAndNeverShowsIt(): void
    {
        $super  = $this->user('superadmin');
        $result = $this->actingAs($super)->post(self::URL, self::form());
        $result->assertRedirectTo(site_url(self::URL));
        $result->assertSessionHas('message', 'Pengaturan layanan WhatsApp disimpan.');

        $stored = (string) setting('Pesan.fonnteToken');
        $this->assertNotSame('', $stored);
        $this->assertStringNotContainsString(self::TOKEN, $stored);
        $this->assertSame(self::TOKEN, SecretBox::open($stored));
        $this->assertSame('7Hk2', setting('Pesan.fonnteTokenHint'));
        $this->assertSame('fonnte', setting('Pesan.driver'));
        $this->assertSame('6281234567890', setting('Pesan.fonnteDevice'));
        $this->assertMatchesRegularExpression('/\A[0-9a-f]{32}\z/', (string) setting('Pesan.webhookSecret'));
        $this->assertInstanceOf(FonnteDriver::class, Drivers::current());
        $this->assertStringNotContainsString(self::TOKEN, serialize($_SESSION));

        $audit = db_connect()->table('audit_logs')->where('event', 'notification_provider_updated')->get()->getRowArray();
        $this->assertIsArray($audit);
        $this->assertStringNotContainsString(self::TOKEN, json_encode($audit, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($stored, json_encode($audit, JSON_THROW_ON_ERROR));
        // The audit says only that the token changed.
        $this->assertStringContainsString('"token": "[disembunyikan]"', (string) $audit['new_values']);

        $page = $this->actingAs($super)->get(self::URL);
        $this->assertStringNotContainsString(self::TOKEN, self::body($page));
        $this->assertStringNotContainsString($stored, self::body($page));
        $this->assertInertia($page, 'Pesan/LayananWhatsApp', function (array $props): void {
            $this->assertSame('fonnte', $props['status']);
            $this->assertTrue($props['connected']);
            $this->assertTrue($props['tokenSaved']);
            $this->assertSame('7Hk2', $props['tokenHint']);
            $this->assertSame('', $props['values']['token']);
            $this->assertSame('081234567890', $props['values']['device']);
            $this->assertSame(site_url('pesan/webhook/fonnte/' . setting('Pesan.webhookSecret')), $props['webhookUrl']);
        });

        // An empty token field keeps the saved token; an unchanged form changes nothing.
        $this->actingAs($super)->post(self::URL, self::form(['token' => '']))->assertSessionHas('message', 'Tidak ada yang berubah.');
        $this->assertSame($stored, setting('Pesan.fonnteToken'));
        $this->assertSame(1, db_connect()->table('audit_logs')->where('event', 'notification_provider_updated')->countAllResults());
    }

    public function testInvalidInputIsRefusedWithoutKeepingTheToken(): void
    {
        $super  = $this->user('superadmin');
        $result = $this->actingAs($super)->post(self::URL, self::form(['device' => '12345', 'batchSize' => '500', 'pauseSeconds' => '-1', 'maxAttempts' => 'x', 'driver' => 'lain']));

        $result->assertSessionHas('errors', [
            'driver'       => 'Pilih layanan pengirim.',
            'device'       => 'Isi nomor WhatsApp yang benar, misalnya 0812 3456 7890.',
            'batchSize'    => 'Isi angka 1 sampai 200.',
            'pauseSeconds' => 'Isi angka 0 sampai 60.',
            'maxAttempts'  => 'Isi angka 1 sampai 10.',
        ]);
        $this->assertStringNotContainsString(self::TOKEN, serialize($_SESSION));
        $this->assertSame('', (string) setting('Pesan.fonnteToken'));

        $this->actingAs($super)->post(self::URL, self::form(['token' => '']))->assertSessionHas('errors', ['token' => 'Isi token Fonnte.']);
        $this->actingAs($super)->post(self::URL, self::form(['token' => 'ada spasi']))->assertSessionHas('errors', ['token' => 'Token terlalu panjang. Salin ulang dari dashboard Fonnte.']);
        $this->dontSeeInDatabase('audit_logs', ['event' => 'notification_provider_updated']);

        // Fake and none need neither a token nor a device.
        $this->actingAs($super)->post(self::URL, self::form(['driver' => 'fake', 'token' => '', 'device' => '']))->assertSessionHas('message');
        $this->assertSame('fake', setting('Pesan.driver'));
        $this->assertSame('', (string) setting('Pesan.fonnteToken'));
    }

    public function testRemoveTokenAndRotateWebhook(): void
    {
        $super = $this->user('superadmin');
        $this->actingAs($super)->post(self::URL, self::form());
        $secret = (string) setting('Pesan.webhookSecret');

        $this->actingAs($super)->post(self::URL . '/alamat-baru')->assertSessionHas('message', 'Alamat laporan status yang baru sudah dibuat. Tempel alamat ini di Fonnte.');
        $rotated = (string) setting('Pesan.webhookSecret');
        $this->assertMatchesRegularExpression('/\A[0-9a-f]{32}\z/', $rotated);
        $this->assertNotSame($secret, $rotated);
        $this->assertSame(0, db_connect()->table('audit_logs')->like('new_values', $rotated)->countAllResults());

        $this->actingAs($super)->post(self::URL . '/hapus-token')->assertSessionHas('message', 'Token Fonnte dihapus.');
        $this->assertSame('', (string) setting('Pesan.fonnteToken'));
        $this->assertSame('', (string) setting('Pesan.fonnteTokenHint'));
        $this->assertNull(Drivers::current());

        $this->assertInertia($this->actingAs($super)->get(self::URL), 'Pesan/LayananWhatsApp', function (array $props): void {
            $this->assertSame('fonnte_no_token', $props['status']);
            $this->assertFalse($props['connected']);
            $this->assertFalse($props['tokenSaved']);
            $this->assertSame('', $props['tokenHint']);
        });
        $this->assertSame(3, db_connect()->table('audit_logs')->where('event', 'notification_provider_updated')->countAllResults());
    }

    public function testTestMessageGoesThroughTheCurrentDriver(): void
    {
        $super = $this->user('superadmin');

        Drivers::use(null);
        $this->actingAs($super)->post(self::URL . '/kirim-uji', ['phone' => '081234567890'])
            ->assertSessionHas('pesanUji', ['ok' => false, 'text' => 'Layanan WhatsApp belum tersambung, jadi pesan uji belum bisa dikirim.']);

        $this->actingAs($super)->post(self::URL . '/kirim-uji', ['phone' => '123'])->assertSessionHas('errors', ['phone' => 'Isi nomor WhatsApp yang benar, misalnya 0812 3456 7890.']);

        Drivers::use(new FakeDriver());
        $this->actingAs($super)->post(self::URL . '/kirim-uji', ['phone' => '0812 3456 7890']);
        $this->assertCount(1, FakeDriver::$sent);
        $this->assertSame('6281234567890', FakeDriver::$sent[0]['phone']);
        $this->assertSame(['ok' => true, 'text' => 'Pesan uji terkirim ke 6281234567890. Nomor pesan dari layanan: ' . FakeDriver::$sent[0]['id'] . '.'], $_SESSION['pesanUji']);

        $this->actingAs($super)->post(self::URL . '/kirim-uji', ['phone' => '081234560000'])
            ->assertSessionHas('pesanUji', ['ok' => false, 'text' => 'Pesan uji belum terkirim: Nomor tidak terdaftar di WhatsApp (uji coba).']);

        // The page after the redirect shows the result once.
        $this->assertInertia($this->withSession()->get(self::URL), 'Pesan/LayananWhatsApp', function (array $props): void {
            $this->assertSame(['ok' => false, 'text' => 'Pesan uji belum terkirim: Nomor tidak terdaftar di WhatsApp (uji coba).'], $props['testResult']);
        });
    }
}
