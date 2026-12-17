<?php

declare(strict_types=1);

use CodeIgniter\I18n\Time;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\StreamFilterTrait;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Drivers\FakeDriver;
use Tests\Support\Database\FastDatabase;

/**
 * `php spark pesan:kirim [--batas N]` (D-158): sends due messages through the connected driver, respects the limit,
 * and does nothing without a provider.
 *
 * @internal
 */
final class PesanKirimCommandTest extends CIUnitTestCase
{
    use FastDatabase;
    use StreamFilterTrait;

    protected $namespace;
    protected $refresh = true;

    protected function setUp(): void
    {
        parent::setUp();
        FakeDriver::reset();
        setting('Pesan.pauseSeconds', 0);
    }

    protected function tearDown(): void
    {
        Drivers::useDefault();
        FakeDriver::reset();
        setting()->forget('Pesan.pauseSeconds');
        parent::tearDown();
    }

    private function queue(int $count): void
    {
        $now = Time::now()->toDateTimeString();

        for ($i = 1; $i <= $count; $i++) {
            db_connect()->table('notifications')->insert([
                'recipient_phone' => '62812345670' . $i, 'payload' => '{}', 'body' => 'Halo', 'status' => 'queued',
                'dedupe_key'      => hash('sha256', 'cmd-' . $i), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function testSendsWithTheLimit(): void
    {
        Drivers::use(new FakeDriver());
        $this->queue(3);

        command('pesan:kirim --batas 2');
        $this->assertStringContainsString('Sent 2, retry later 0, failed 0', $this->getStreamFilterBuffer());
        $this->assertSame(1, db_connect()->table('notifications')->where('status', 'queued')->countAllResults());

        command('pesan:kirim');
        $this->assertSame(3, db_connect()->table('notifications')->where('status', 'sent')->countAllResults());
        $this->assertCount(3, FakeDriver::$sent);
    }

    public function testDoesNothingWithoutAProvider(): void
    {
        Drivers::use(null);
        $this->queue(1);

        command('pesan:kirim');

        $this->assertStringContainsString('Sent 0', $this->getStreamFilterBuffer());
        $this->assertSame(1, db_connect()->table('notifications')->where('status', 'queued')->countAllResults());
    }
}
