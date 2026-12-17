<?php

declare(strict_types=1);

use App\Libraries\ModuleRegistry;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use CodeIgniter\Test\TestResponse;
use Config\Services;
use Modules\Pesan\Models\NotificationEventModel;
use Modules\Pesan\Models\NotificationModel;
use Modules\Pesan\Services\WebhookService;
use Tests\Support\Database\FastDatabase;

/**
 * Fonnte's status webhook (overhaul stage 14, D-157): refused calls (wrong or empty secret, other device, other
 * driver, module off) answer 403 and store nothing; accepted calls are logged raw and move a message forward
 * only (never from read back to sent); an unknown message id is still logged, with no message.
 *
 * @internal
 */
final class WebhookTest extends CIUnitTestCase
{
    use FastDatabase;
    use FeatureTestTrait;

    private const SECRET = '0123456789abcdef0123456789abcdef';
    private const DEVICE = '6281200001111';

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        setting('Pesan.driver', 'fonnte');
        setting('Pesan.webhookSecret', self::SECRET);
        setting('Pesan.fonnteDevice', self::DEVICE);
    }

    protected function tearDown(): void
    {
        foreach (['driver', 'webhookSecret', 'fonnteDevice'] as $key) {
            setting()->forget('Pesan.' . $key);
        }

        parent::tearDown();
    }

    private function message(string $providerId, string $status = NotificationModel::SENT): int
    {
        return (int) model(NotificationModel::class, false)->insert([
            'recipient_phone'     => '6281234567890',
            'payload'             => '{}',
            'body'                => 'Halo',
            'status'              => $status,
            'dedupe_key'          => hash('sha256', $providerId),
            'driver'              => 'fonnte',
            'provider_message_id' => $providerId,
            'sent_at'             => $status === NotificationModel::QUEUED ? null : '2027-01-10 08:00:00',
        ]);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function hook(array $payload, string $secret = self::SECRET): TestResponse
    {
        return $this->withBodyFormat('json')->post('pesan/webhook/fonnte/' . $secret, $payload);
    }

    private static function events(): int
    {
        return model(NotificationEventModel::class, false)->countAllResults();
    }

    public function testRefusedCallsStoreNothing(): void
    {
        $id = $this->message('900');

        $this->hook(['device' => self::DEVICE, 'id' => '900', 'status' => 'read'], 'f' . substr(self::SECRET, 1))->assertStatus(403);
        $this->hook(['device' => self::DEVICE, 'id' => '900', 'status' => 'read'], 'salah')->assertStatus(403);
        $this->hook(['device' => '6289999999999', 'id' => '900', 'status' => 'read'])->assertStatus(403);

        setting('Pesan.driver', 'fake');
        $this->hook(['device' => self::DEVICE, 'id' => '900', 'status' => 'read'])->assertStatus(403);

        setting('Pesan.driver', 'fonnte');
        setting('Pesan.webhookSecret', '');
        $this->hook(['device' => self::DEVICE, 'id' => '900', 'status' => 'read'], 'x')->assertStatus(403);

        $this->assertSame(0, self::events());
        $this->assertSame(NotificationModel::SENT, model(NotificationModel::class, false)->find($id)['status']);
    }

    public function testModuleOffRefusesTheCall(): void
    {
        // While the module is off its routes are not even loaded (404); the service refuses as well.
        $service = new WebhookService();
        Services::injectMock('modules', new ModuleRegistry(APPPATH . 'Modules', [], ['Pesan']));

        $this->assertFalse($service->accepts(self::SECRET, ['device' => self::DEVICE]));
        Services::resetSingle('modules');
        $this->assertTrue($service->accepts(self::SECRET, ['device' => self::DEVICE]));
    }

    public function testAcceptedCallsMoveTheStatusForwardOnly(): void
    {
        $id = $this->message('80367170');

        $result = $this->hook(['device' => self::DEVICE, 'id' => '80367170', 'stateid' => 'abc', 'status' => 'sent', 'state' => 'delivered']);
        $result->assertStatus(200);
        $result->assertJSONExact(['ok' => true]);

        $row = model(NotificationModel::class, false)->find($id);
        $this->assertSame(NotificationModel::DELIVERED, $row['status']);
        $this->assertNotNull($row['delivered_at']);
        $this->assertNull($row['read_at']);

        $event = model(NotificationEventModel::class, false)->orderBy('id', 'DESC')->first();
        $this->assertSame($id, (int) $event['notification_id']);
        $this->assertSame('fonnte', $event['provider']);
        $this->assertSame('delivered', $event['event']);
        $this->assertSame('abc', json_decode((string) $event['raw'], true)['stateid']);

        $this->hook(['device' => self::DEVICE, 'id' => '80367170', 'state' => 'read'])->assertStatus(200);
        $row = model(NotificationModel::class, false)->find($id);
        $this->assertSame(NotificationModel::READ, $row['status']);
        $this->assertNotNull($row['read_at']);

        // A late "sent" or "failed" never moves a read message back; both are still logged.
        $this->hook(['device' => self::DEVICE, 'id' => '80367170', 'status' => 'sent'])->assertStatus(200);
        $this->hook(['id' => '80367170', 'status' => 'expired'])->assertStatus(200);
        $this->assertSame(NotificationModel::READ, model(NotificationModel::class, false)->find($id)['status']);
        $this->assertSame(4, self::events());
    }

    public function testFormFieldsFailureAndUnknownIds(): void
    {
        $queued = $this->message('555', NotificationModel::SENDING);

        // Fonnte sometimes posts form fields.
        $this->post('pesan/webhook/fonnte/' . self::SECRET, ['device' => self::DEVICE, 'id' => '555', 'status' => 'invalid'])->assertStatus(200);
        $row = model(NotificationModel::class, false)->find($queued);
        $this->assertSame(NotificationModel::FAILED, $row['status']);
        $this->assertSame('Layanan WhatsApp melaporkan pesan gagal (invalid).', $row['error']);

        $this->hook(['device' => self::DEVICE, 'id' => 'tidak-ada', 'status' => 'read'])->assertJSONExact(['ok' => true]);
        $event = model(NotificationEventModel::class, false)->orderBy('id', 'DESC')->first();
        $this->assertNull($event['notification_id']);
        $this->assertSame('read', $event['event']);

        $this->hook(['device' => self::DEVICE, 'id' => '555', 'status' => 'pending'])->assertStatus(200);
        $this->assertSame('pending', model(NotificationEventModel::class, false)->orderBy('id', 'DESC')->first()['event']);
        $this->assertSame(NotificationModel::FAILED, model(NotificationModel::class, false)->find($queued)['status']);
        $this->assertSame(3, self::events());
    }

    public function testFailureAfterSentMarksFailedButNotAfterDelivered(): void
    {
        $sent = $this->message('777', NotificationModel::SENT);
        $this->hook(['device' => self::DEVICE, 'id' => '777', 'status' => 'failed'])->assertStatus(200);
        $this->assertSame(NotificationModel::FAILED, model(NotificationModel::class, false)->find($sent)['status']);

        $delivered = $this->message('778', NotificationModel::DELIVERED);
        $this->hook(['device' => self::DEVICE, 'id' => '778', 'status' => 'failed'])->assertStatus(200);
        $this->assertSame(NotificationModel::DELIVERED, model(NotificationModel::class, false)->find($delivered)['status']);
    }
}
