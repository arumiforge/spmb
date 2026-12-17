<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Drivers\FakeDriver;
use Modules\Pesan\Models\NotificationModel;
use Modules\Pesan\Models\NotificationTemplateModel;
use Modules\Pesan\Services\MessageQueue;
use Modules\Pesan\Services\PlaceholderValues;
use Modules\Pesan\Services\RecipientQuery;
use Tests\Support\Database\FastDatabase;
use Tests\Support\Pendaftaran\RegistrationFixtures;

/**
 * Queuing WhatsApp messages (D-125, D-126, D-158): one batch per send-out, one message per child with a valid
 * number, the dedupe key, INSERT IGNORE, the one-time key of the screen, the closed placeholder list and nothing
 * without a provider.
 *
 * @internal
 */
final class MessageQueueTest extends CIUnitTestCase
{
    use FastDatabase;
    use RegistrationFixtures;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        Drivers::use(new FakeDriver());
    }

    protected function tearDown(): void
    {
        Drivers::useDefault();
        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function template(string $body, ?string $event = null): array
    {
        $model = model(NotificationTemplateModel::class, false);
        $id    = $model->insert(['code' => 'uji_' . bin2hex(random_bytes(3)), 'name' => 'Templat uji', 'body' => $body, 'event' => $event, 'is_active' => 1]);

        return $model->find($id);
    }

    /**
     * @param array<string, mixed> ...$registrations
     *
     * @return list<array<string, mixed>>
     */
    private function rowsOf(array ...$registrations): array
    {
        return (new RecipientQuery())->rows(['filters' => [], 'ids' => array_map(static fn (array $r): int => (int) $r['id'], $registrations)]);
    }

    public function testManualSendOutQueuesOneMessagePerChildWithANumber(): void
    {
        $budi  = $this->makeRegistration(['full_name' => 'Budi Santoso', 'name_key' => 'budi santoso', 'contact_phone' => '0812-3456-7001']);
        $citra = $this->makeRegistration(['full_name' => 'Citra Lestari', 'name_key' => 'citra lestari', 'contact_phone' => '12345']);
        $tpl   = $this->template('Halo {nama} ({nomor}) di {sekolah}, kelas {kelas}, {gelombang} {tahun_ajaran}. {tautan_cek}');

        $result = (new MessageQueue())->queueManual($tpl, $this->rowsOf($budi, $citra), ['filters' => []], null, null);

        $this->assertNotNull($result);
        $this->assertSame(['queued' => 1, 'skipped' => 1, 'total' => 2, 'existing' => false], array_diff_key($result, ['batchId' => 0]));
        $this->seeInDatabase('notification_batches', ['id' => $result['batchId'], 'kind' => 'manual', 'total' => 2, 'skipped' => 1, 'title' => 'Templat uji']);
        $this->seeInDatabase('audit_logs', ['event' => 'notification_batch_created', 'subject_id' => (string) $result['batchId']]);

        $message = db_connect()->table('notifications')->where('batch_id', $result['batchId'])->get()->getRowArray();
        $this->assertSame('6281234567001', $message['recipient_phone']);
        $this->assertSame('queued', $message['status']);
        $this->assertSame(NotificationModel::dedupeKey($tpl['id'], $budi['id'], 'batch:' . $result['batchId']), $message['dedupe_key']);
        $this->assertStringStartsWith('Halo Budi Santoso (' . $budi['registration_number'] . ') di ' . setting('School.name') . ', kelas Kelas Reguler', $message['body']);
        $this->assertStringContainsString(site_url('cek-status'), $message['body']);
        $payload = json_decode((string) $message['payload'], true);
        $this->assertSame('Budi Santoso', $payload['nama']);
        $this->assertSame([], array_diff(array_keys($payload), ['nama', 'nomor', 'sekolah', 'kelas', 'gelombang', 'tahun_ajaran', 'tautan_cek']));
    }

    public function testTheSameTemplateCanBeSentAgainLaterButAOneTimeKeyOnlyOnce(): void
    {
        $budi  = $this->makeRegistration();
        $tpl   = $this->template('Halo {nama}');
        $queue = new MessageQueue();

        $first  = $queue->queueManual($tpl, $this->rowsOf($budi), [], null, null, 'kunci-satu-0123456789');
        $double = $queue->queueManual($tpl, $this->rowsOf($budi), [], null, null, 'kunci-satu-0123456789');
        $later  = $queue->queueManual($tpl, $this->rowsOf($budi), [], null, null, 'kunci-dua-0123456789');

        $this->assertTrue($double['existing']);
        $this->assertSame($first['batchId'], $double['batchId']);
        $this->assertSame(1, $later['queued'], 'a later send-out is a new message');
        $this->assertSame(2, db_connect()->table('notification_batches')->countAllResults());
        $this->assertSame(2, db_connect()->table('notifications')->countAllResults());
    }

    public function testEventMessagesAreQueuedOnceAndADuplicateNeverThrows(): void
    {
        $budi  = $this->makeRegistration();
        $tpl   = $this->template('Pendaftaran {nama} diterima', 'registration_received');
        $queue = new MessageQueue();

        $first = $queue->queueEvent($tpl, 'registration_received', [$budi]);
        $this->assertSame(1, $first['queued']);
        $this->seeInDatabase('notification_batches', ['id' => $first['batchId'], 'kind' => 'event', 'event' => 'registration_received', 'created_by' => null]);

        $this->assertNull($queue->queueEvent($tpl, 'registration_received', [$budi]), 'already queued: no second batch');

        // Inside a transaction, a race that slips past the check is ignored by INSERT IGNORE.
        $db = db_connect();
        $db->transStart();
        $db->table('notifications')->ignore(true)->insert([
            'recipient_phone' => '6281234567999', 'payload' => '{}', 'body' => 'x', 'status' => 'queued',
            'dedupe_key'      => NotificationModel::dedupeKey($tpl['id'], $budi['id'], 'registration_received'),
        ]);
        $db->transComplete();
        $this->assertTrue($db->transStatus());
        $this->assertSame(1, $db->table('notifications')->countAllResults());
        $this->assertSame(1, $db->table('notification_batches')->countAllResults());
    }

    public function testNothingIsQueuedWithoutAProvider(): void
    {
        Drivers::use(null);
        $budi = $this->makeRegistration();
        $tpl  = $this->template('Halo {nama}');

        $this->assertNull((new MessageQueue())->queueManual($tpl, $this->rowsOf($budi), [], null, null));
        $this->assertNull((new MessageQueue())->queueEvent($tpl, 'registration_received', [$budi]));
        $this->assertSame(0, db_connect()->table('notifications')->countAllResults());
        $this->assertSame(0, db_connect()->table('notification_batches')->countAllResults());
    }

    public function testIncomeOccupationAndNikNeverReachTheBodyOrPayload(): void
    {
        $budi = $this->makeRegistration(['nik' => '3319011705150001', 'kk_number' => '3319010101010001']);
        db_connect()->table('guardians')->insert([
            'student_id' => $budi['student_id'], 'relation' => 'father', 'name' => 'Pak Budi', 'nik' => '3319010101800002',
        ]);
        $row                = $this->rowsOf($budi)[0];
        $row['income']      = '7500000';
        $row['occupation']  = 'Pedagang';
        $row['penghasilan'] = '7500000';
        $row['pekerjaan']   = 'Pedagang';
        $tpl                = $this->template("{nama} {nomor} {sekolah} {kelas} {gelombang} {tahun_ajaran} {tautan_cek} {jadwal_tes} {hasil}\n{penghasilan} {pekerjaan} {nik} {nisn} {gaji} {income}");

        $message = (new MessageQueue(new PlaceholderValues()))->render($tpl, $row);
        $stored  = (new MessageQueue())->queueManual($tpl, [$row], [], null, null);
        $saved   = db_connect()->table('notifications')->where('batch_id', $stored['batchId'])->get()->getRowArray();

        foreach ([$message['body'], json_encode($message['payload']), $saved['body'], $saved['payload']] as $text) {
            foreach (['7500000', 'Pedagang', '3319011705150001', '3319010101010001', '3319010101800002', (string) $budi['nisn']] as $secret) {
                $this->assertStringNotContainsString($secret, (string) $text);
            }
        }

        $this->assertStringContainsString('{penghasilan} {pekerjaan} {nik} {nisn} {gaji} {income}', $message['body'], 'unknown placeholders stay as written');
        $this->assertSame([], array_diff(array_keys($message['payload']), ['nama', 'nomor', 'sekolah', 'kelas', 'gelombang', 'tahun_ajaran', 'tautan_cek', 'jadwal_tes', 'hasil']));
    }
}
