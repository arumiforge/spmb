<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pesan\Libraries\Drivers\Drivers;
use Modules\Pesan\Libraries\Drivers\FakeDriver;
use Modules\Pesan\Libraries\Placeholders;
use Modules\Pesan\Models\NotificationModel;

/**
 * Shared pieces of the Pesan module (overhaul stage 14, D-158): the closed placeholder list (no D-126 data),
 * rendering, the fake driver and the dedupe key.
 *
 * @internal
 */
final class PesanFoundationTest extends CIUnitTestCase
{
    protected function tearDown(): void
    {
        Drivers::useDefault();
        FakeDriver::reset();
        parent::tearDown();
    }

    public function testRenderFillsOnlyAllowedPlaceholders(): void
    {
        $body = 'Halo Bapak/Ibu, {nama} nomor {nomor}. {penghasilan} {jadwal_tes}';

        $out = Placeholders::render($body, ['nama' => 'Ahmad', 'nomor' => '2711001', 'penghasilan' => '5000000']);

        $this->assertSame('Halo Bapak/Ibu, Ahmad nomor 2711001. {penghasilan} -', $out);
        $this->assertStringNotContainsString('5000000', $out);
    }

    public function testIncomeAndOtherD126DataAreNeverPlaceholders(): void
    {
        foreach (['penghasilan', 'pekerjaan', 'gaji', 'nik', 'nisn', 'wawancara', 'tagihan'] as $key) {
            $this->assertArrayNotHasKey($key, Placeholders::KEYS);
        }

        $this->assertSame(['penghasilan', 'nik'], Placeholders::unknown('{nama} {penghasilan} {nik} {nomor}'));
        $this->assertSame(['nama', 'nomor'], Placeholders::used('{nama} {nomor} {nama}'));
        $this->assertSame(['nama' => 'A'], Placeholders::filter(['nama' => ' A ', 'penghasilan' => '1']));
    }

    public function testFakeDriverSendsAndFails(): void
    {
        $driver = new FakeDriver();

        $ok = $driver->send('628123456789', 'Halo');
        $this->assertTrue($ok->ok);
        $this->assertStringStartsWith('fake-', (string) $ok->messageId);
        $this->assertCount(1, FakeDriver::$sent);

        $final = $driver->send('628120000', 'Halo');
        $this->assertFalse($final->ok);
        $this->assertFalse($final->retryable);

        $busy = $driver->send('628129999', 'Halo');
        $this->assertFalse($busy->ok);
        $this->assertTrue($busy->retryable);
    }

    public function testDriverCanBeForced(): void
    {
        Drivers::use(new FakeDriver());
        $this->assertSame('fake', Drivers::current()?->name());

        Drivers::use(null);
        $this->assertNull(Drivers::current());
        $this->assertFalse(Drivers::connected());
    }

    public function testDedupeKeyIsStable(): void
    {
        $a = NotificationModel::dedupeKey(1, 5, 'registration_received');

        $this->assertSame($a, NotificationModel::dedupeKey('1', '5', 'registration_received'));
        $this->assertNotSame($a, NotificationModel::dedupeKey(1, 6, 'registration_received'));
        $this->assertSame(64, strlen($a));
    }
}
