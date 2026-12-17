<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Drivers\FakeDriver;
use Modules\Pesan\Models\NotificationModel;
use Modules\Pesan\Services\QueueWorker;
use Tests\Support\Database\FastDatabase;

/**
 * The queue worker of `pesan:kirim` (D-158): due messages only, claims, the backoff schedule, final failures, stale
 * claims and nothing at all without a provider.
 *
 * @internal
 */
final class QueueWorkerTest extends CIUnitTestCase
{
    use FastDatabase;

    protected $namespace;
    protected $refresh    = true;
    private int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Time::setTestNow('2027-02-01 08:00:00');
        FakeDriver::reset();
    }

    protected function tearDown(): void
    {
        Time::setTestNow();
        Drivers::useDefault();
        FakeDriver::reset();
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function message(array $overrides = []): int
    {
        $this->sequence++;
        $now = Time::now()->toDateTimeString();

        db_connect()->table('notifications')->insert($overrides + [
            'recipient_phone' => '62812345670' . sprintf('%02d', $this->sequence),
            'payload'         => '{}',
            'body'            => 'Halo ' . $this->sequence,
            'status'          => NotificationModel::QUEUED,
            'attempts'        => 0,
            'dedupe_key'      => hash('sha256', 'test-' . $this->sequence),
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        return (int) db_connect()->insertID();
    }

    /**
     * @return array<string, mixed>
     */
    private function row(int $id): array
    {
        return (array) db_connect()->table('notifications')->where('id', $id)->get()->getRowArray();
    }

    private function worker(?FakeDriver $driver = null): QueueWorker
    {
        return new QueueWorker($driver ?? new FakeDriver(), static function (int $seconds): void {});
    }

    public function testSendsDueMessagesAndStoresTheOutcome(): void
    {
        $pauses = [];
        $a      = $this->message();
        $b      = $this->message();
        $worker = new QueueWorker(new FakeDriver(), static function (int $seconds) use (&$pauses): void {
            $pauses[] = $seconds;
        });

        $count = $worker->run();

        $this->assertSame(['freed' => 0, 'claimed' => 2, 'sent' => 2, 'retry' => 0, 'failed' => 0], $count);
        $this->assertSame([2], $pauses, 'one pause between two messages, none after the last');
        $this->assertCount(2, FakeDriver::$sent);

        foreach ([$a, $b] as $id) {
            $row = $this->row($id);
            $this->assertSame('sent', $row['status']);
            $this->assertSame('fake', $row['driver']);
            $this->assertStringStartsWith('fake-', (string) $row['provider_message_id']);
            $this->assertSame('2027-02-01 08:00:00', $row['sent_at']);
            $this->assertSame('1', (string) $row['attempts']);
            $this->assertNull($row['locked_at']);
        }

        $this->assertSame(0, $this->worker()->run()['claimed'], 'sent messages are not sent again');
    }

    public function testScheduledMessagesWaitForTheirTimeAndTheLimitHolds(): void
    {
        $later = $this->message(['scheduled_at' => '2027-02-01 09:00:00']);
        $this->message();
        $this->message();

        $this->assertSame(1, $this->worker()->run(1)['sent']);
        $this->assertSame(1, $this->worker()->run()['sent']);
        $this->assertSame('queued', $this->row($later)['status'], 'not sent before its time');

        Time::setTestNow('2027-02-01 09:00:00');
        $this->assertSame(1, $this->worker()->run()['sent']);
        $this->assertSame('sent', $this->row($later)['status']);
    }

    public function testRetryableFailuresBackOffThenFail(): void
    {
        $id = $this->message(['recipient_phone' => '6281234569999']);

        $this->assertSame(1, $this->worker()->run()['retry']);
        $row = $this->row($id);
        $this->assertSame('queued', $row['status']);
        $this->assertSame('1', (string) $row['attempts']);
        $this->assertSame('2027-02-01 08:01:00', $row['next_attempt_at']);
        $this->assertSame('Layanan sedang sibuk (uji coba).', $row['error']);

        $this->assertSame(0, $this->worker()->run()['claimed'], 'waits for the backoff');

        $expected = ['2027-02-01 08:01:00' => '2027-02-01 08:06:00', '2027-02-01 08:06:00' => '2027-02-01 08:21:00'];

        foreach ($expected as $now => $next) {
            Time::setTestNow($now);
            $this->assertSame(1, $this->worker()->run()['retry']);
            $this->assertSame($next, $this->row($id)['next_attempt_at']);
        }

        Time::setTestNow('2027-02-01 08:21:00');
        $this->assertSame(1, $this->worker()->run()['failed'], 'the 4th attempt (Pesan.maxAttempts) is the last');
        $row = $this->row($id);
        $this->assertSame('failed', $row['status']);
        $this->assertSame('4', (string) $row['attempts']);
        $this->assertNull($row['next_attempt_at']);

        $this->assertSame([1, 5, 15, 60, 60], array_map(QueueWorker::backoffMinutes(...), [1, 2, 3, 4, 9]));
    }

    public function testFinalFailureFailsAtOnce(): void
    {
        $id = $this->message(['recipient_phone' => '6281234560000']);

        $this->assertSame(1, $this->worker()->run()['failed']);
        $row = $this->row($id);
        $this->assertSame('failed', $row['status']);
        $this->assertSame('1', (string) $row['attempts']);
        $this->assertSame('Nomor tidak terdaftar di WhatsApp (uji coba).', $row['error']);
        $this->assertSame([], FakeDriver::$sent);
    }

    public function testStaleClaimsAreFreedAndFreshOnesKept(): void
    {
        $stale = $this->message(['status' => 'sending', 'locked_at' => '2027-02-01 07:45:00']);
        $fresh = $this->message(['status' => 'sending', 'locked_at' => '2027-02-01 07:55:00']);

        $count = $this->worker()->run();

        $this->assertSame(1, $count['freed']);
        $this->assertSame(1, $count['sent']);
        $this->assertSame('sent', $this->row($stale)['status']);
        $this->assertSame('sending', $this->row($fresh)['status'], 'another worker may still be sending it');
    }

    public function testNothingHappensWithoutAProvider(): void
    {
        Drivers::use(null);
        $id = $this->message();

        $this->assertSame(['freed' => 0, 'claimed' => 0, 'sent' => 0, 'retry' => 0, 'failed' => 0], (new QueueWorker(null, static function (int $s): void {}))->run());
        $this->assertSame('queued', $this->row($id)['status']);
    }
}
