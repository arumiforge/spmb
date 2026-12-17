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
use Modules\Pesan\Services\MessageQueue;
use Modules\Pesan\Services\RecipientQuery;
use Tests\Support\Database\FastDatabase;
use Tests\Support\InertiaAssertions;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Riwayat Pesan (D-158): roles, send-outs with counts per state, one send-out with its messages (masked numbers,
 * status filter), "Kirim ulang" for one or every failed message, and "Batalkan" for a scheduled send-out.
 *
 * @internal
 */
final class RiwayatPesanTest extends CIUnitTestCase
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

    /**
     * A send-out to these children; returns the batch id.
     *
     * @param list<array<string, mixed>> $registrations
     */
    private function sendOut(array $registrations, ?string $scheduledAt = null, ?int $by = null): int
    {
        $model    = model(NotificationTemplateModel::class, false);
        $template = $model->find($model->insert(['code' => 'uji_' . bin2hex(random_bytes(3)), 'name' => 'Pengingat berkas', 'body' => 'Halo {nama}', 'is_active' => 1]));
        $rows     = (new RecipientQuery())->rows(['filters' => [], 'ids' => array_map(static fn (array $r): int => (int) $r['id'], $registrations)]);

        return (new MessageQueue())->queueManual($template, $rows, ['filters' => []], $scheduledAt, $by)['batchId'];
    }

    public function testRolesAndGuests(): void
    {
        $budi  = $this->makeRegistration();
        $batch = $this->sendOut([$budi]);
        $msg   = (int) db_connect()->table('notifications')->get()->getRow()->id;

        $routes = [
            ['get', 'admin/pesan/riwayat'],
            ['get', 'admin/pesan/riwayat/' . $batch],
            ['post', 'admin/pesan/riwayat/' . $batch . '/kirim-ulang'],
            ['post', 'admin/pesan/riwayat/' . $batch . '/batalkan'],
            ['post', 'admin/pesan/' . $msg . '/kirim-ulang'],
        ];
        $denied = [$this->staff('pimpinan'), $this->staff('bendahara')];

        foreach ($routes as [$method, $url]) {
            $this->fresh();
            $this->{$method}($url)->assertRedirectTo(site_url('masuk'));

            foreach ($denied as $user) {
                $this->fresh();
                $this->actingAs($user)->{$method}($url)->assertRedirectTo(site_url('admin/akses-ditolak'));
            }
        }

        foreach (['admin', 'panitia'] as $group) {
            $this->fresh();
            $this->actingAs($this->staff($group))->get('admin/pesan/riwayat')->assertOK();
            $this->fresh();
            $this->actingAs($this->staff($group))->get('admin/pesan/riwayat/' . $batch)->assertOK();
        }

        $this->fresh();
        $this->actingAs($this->staff('admin'))->get('admin/pesan/riwayat/999999')->assertStatus(404);
    }

    public function testListAndDetailWithCountsMaskedNumbersAndStatusFilter(): void
    {
        $admin = $this->staff('admin');
        $budi  = $this->makeRegistration(['full_name' => 'Budi Santoso', 'name_key' => 'budi santoso', 'contact_phone' => '081234567001']);
        $citra = $this->makeRegistration(['full_name' => 'Citra Lestari', 'name_key' => 'citra lestari', 'contact_phone' => '081234560000']);
        $older = $this->sendOut([$budi]);
        Time::setTestNow('2027-02-01 09:00:00');
        $batch = $this->sendOut([$budi, $citra], null, (int) $admin->id);
        db_connect()->table('notifications')->where('batch_id', $batch)->where('registration_id', $citra['id'])->update(['status' => 'failed', 'error' => 'Nomor tidak terdaftar di WhatsApp.']);

        $this->assertInertia($this->actingAs($admin)->get('admin/pesan/riwayat'), 'Pesan/RiwayatPesan', function (array $props) use ($batch, $older): void {
            $this->assertSame([$batch, $older], array_column($props['batches']['data'], 'id'), 'newest first');
            $row = $props['batches']['data'][0];
            $this->assertSame(['queued' => 1, 'sending' => 0, 'sent' => 0, 'delivered' => 0, 'read' => 0, 'failed' => 1], $row['counts']);
            $this->assertSame('Petugas admin', $row['by']);
            $this->assertSame('Otomatis oleh sistem', $props['batches']['data'][1]['by']);
            $this->assertSame('Pengingat berkas', $row['template']);
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/pesan/riwayat/' . $batch), 'Pesan/RiwayatPesanDetail', function (array $props) use ($batch): void {
            $rows = array_column($props['messages']['data'], null, 'name');
            $this->assertSame('•••••••••7001', $rows['Budi Santoso']['phone']);
            $this->assertSame('Menunggu dikirim', $rows['Budi Santoso']['statusLabel']);
            $this->assertNull($rows['Budi Santoso']['retryUrl']);
            $this->assertSame('Gagal', $rows['Citra Lestari']['statusLabel']);
            $this->assertSame('Nomor tidak terdaftar di WhatsApp.', $rows['Citra Lestari']['error']);
            $this->assertNotNull($rows['Citra Lestari']['retryUrl']);
            $this->assertSame(1, $props['batch']['failed']);
            $this->assertSame(url_to('riwayat-pesan.ulang-semua', $batch), $props['links']['retryAll']);
            $this->assertNull($props['links']['cancel'], 'not a scheduled send-out');
        });

        $this->assertInertia($this->actingAs($admin)->get('admin/pesan/riwayat/' . $batch . '?filter[status]=failed'), 'Pesan/RiwayatPesanDetail', function (array $props): void {
            $this->assertSame(['Citra Lestari'], array_column($props['messages']['data'], 'name'));
        });
    }

    public function testRetryOneAndAllFailedMessages(): void
    {
        $admin = $this->staff('panitia');
        $a     = $this->makeRegistration(['full_name' => 'Budi Santoso', 'name_key' => 'budi santoso']);
        $b     = $this->makeRegistration();
        $c     = $this->makeRegistration();
        $batch = $this->sendOut([$a, $b, $c]);
        $ids   = array_map(static fn (array $r): int => (int) db_connect()->table('notifications')->where('registration_id', $r['id'])->get()->getRow()->id, [$a, $b, $c]);
        db_connect()->table('notifications')->whereIn('id', $ids)->update(['status' => 'failed', 'attempts' => 4, 'error' => 'Layanan sibuk']);
        db_connect()->table('notifications')->where('id', $ids[2])->update(['error' => 'Dibatalkan']);

        $one = $this->actingAs($admin)->post('admin/pesan/' . $ids[0] . '/kirim-ulang');
        $one->assertRedirectTo(url_to('riwayat-pesan.detail', $batch));
        $one->assertSessionHas('message', 'Pesan untuk Budi Santoso masuk antrean lagi.');
        $this->seeInDatabase('notifications', ['id' => $ids[0], 'status' => 'queued', 'attempts' => 0, 'error' => null]);
        $this->seeInDatabase('audit_logs', ['event' => 'notification_retried', 'subject_type' => 'notifications', 'subject_id' => (string) $ids[0]]);

        $this->actingAs($admin)->post('admin/pesan/' . $ids[0] . '/kirim-ulang')->assertSessionHas('error', 'Pesan ini tidak gagal, jadi tidak perlu dikirim ulang.');

        $all = $this->actingAs($admin)->post('admin/pesan/riwayat/' . $batch . '/kirim-ulang');
        $all->assertSessionHas('message', '1 pesan masuk antrean lagi.');
        $this->seeInDatabase('notifications', ['id' => $ids[1], 'status' => 'queued']);
        $this->seeInDatabase('notifications', ['id' => $ids[2], 'status' => 'failed', 'error' => 'Dibatalkan'], 'cancelled messages stay cancelled');
        $this->seeInDatabase('audit_logs', ['event' => 'notification_retried', 'subject_type' => 'notification_batches', 'subject_id' => (string) $batch]);

        $back = $this->actingAs($admin)->post('admin/pesan/' . $ids[2] . '/kirim-ulang', ['dari' => 'pendaftar']);
        $back->assertRedirectTo(url_to('pendaftar.detail', $c['id']) . '#pesan');

        Drivers::use(null);
        db_connect()->table('notifications')->where('id', $ids[0])->update(['status' => 'failed']);
        $this->actingAs($admin)->post('admin/pesan/' . $ids[0] . '/kirim-ulang')->assertSessionHas('error', 'Pesan belum bisa dikirim karena layanan WhatsApp belum tersambung.');
        $this->seeInDatabase('notifications', ['id' => $ids[0], 'status' => 'failed']);
    }

    public function testCancelAScheduledSendOut(): void
    {
        $admin = $this->staff('admin');
        $a     = $this->makeRegistration();
        $b     = $this->makeRegistration();
        $now   = $this->sendOut([$a]);
        $later = $this->sendOut([$a, $b], '2027-02-02 08:00:00');
        db_connect()->table('notifications')->where('batch_id', $later)->where('registration_id', $b['id'])->update(['status' => 'sent']);

        $this->actingAs($admin)->post('admin/pesan/riwayat/' . $now . '/batalkan')->assertSessionHas('error', 'Tidak ada pesan terjadwal yang bisa dibatalkan.');
        $this->seeInDatabase('notifications', ['batch_id' => $now, 'status' => 'queued']);

        $this->assertInertia($this->actingAs($admin)->get('admin/pesan/riwayat/' . $later), 'Pesan/RiwayatPesanDetail', function (array $props) use ($later): void {
            $this->assertSame(1, $props['batch']['waiting']);
            $this->assertSame(url_to('riwayat-pesan.batalkan', $later), $props['links']['cancel']);
        });

        $this->actingAs($admin)->post('admin/pesan/riwayat/' . $later . '/batalkan')->assertSessionHas('message', '1 pesan dibatalkan.');
        $this->seeInDatabase('notifications', ['batch_id' => $later, 'registration_id' => $a['id'], 'status' => 'failed', 'error' => 'Dibatalkan']);
        $this->seeInDatabase('notifications', ['batch_id' => $later, 'registration_id' => $b['id'], 'status' => 'sent']);
        $this->seeInDatabase('audit_logs', ['event' => 'notification_cancelled', 'subject_id' => (string) $later]);
    }
}
