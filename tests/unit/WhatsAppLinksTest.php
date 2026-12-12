<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Pendaftaran\Services\WhatsAppLinks;

/**
 * WhatsApp buttons of the registration detail page (D-125 step 1): number format and prepared messages.
 *
 * @internal
 */
final class WhatsAppLinksTest extends CIUnitTestCase
{
    private const ROW = ['full_name' => 'Ahmad Fauzi', 'registration_number' => '2711001', 'contact_phone' => '0812-3456-7890'];

    public function testNormalisesIndonesianMobileNumbers(): void
    {
        $this->assertSame('6281234567890', WhatsAppLinks::normalise('0812-3456-7890'));
        $this->assertSame('6281234567890', WhatsAppLinks::normalise('+62 812 3456 7890'));
        $this->assertSame('6281234567890', WhatsAppLinks::normalise('6281234567890'));
        $this->assertSame('6281234567890', WhatsAppLinks::normalise('81234567890'));

        foreach ([null, '', '12345', '0291-123456', '08123', '0812345678901234'] as $bad) {
            $this->assertNull(WhatsAppLinks::normalise($bad), (string) $bad);
        }
    }

    public function testUrlEncodesTheMessage(): void
    {
        $this->assertSame('https://wa.me/628123?text=Halo%20%26%20baris%0Abaru', WhatsAppLinks::url('628123', "Halo & baris\nbaru"));
    }

    public function testMessagesUseTheSchoolFromTheCaller(): void
    {
        $links = new WhatsAppLinks("SMP Contoh Ma'arif", 'https://contoh.sch.id/cek-status');

        $number = $links->numberMessage(self::ROW);
        $this->assertStringContainsString("SMP Contoh Ma'arif", $number);
        $this->assertStringContainsString('Ahmad Fauzi', $number);
        $this->assertStringContainsString('2711001', $number);
        $this->assertStringContainsString('https://contoh.sch.id/cek-status', $number);

        $link = $links->linkMessage(self::ROW, 'https://contoh.sch.id/tautan/abc');
        $this->assertStringContainsString('https://contoh.sch.id/tautan/abc', $link);
    }

    public function testDocumentsMessageListsWhatToFix(): void
    {
        $links = new WhatsAppLinks('SMP Contoh', 'https://contoh.sch.id/cek-status');

        $this->assertNull($links->documentsMessage(self::ROW, []));

        $text = $links->documentsMessage(self::ROW, [
            ['name' => 'Surat keterangan SD/MI', 'note' => 'Foto kurang jelas.'],
            ['name' => 'Pas foto', 'note' => null],
        ]);
        $this->assertStringContainsString("- Surat keterangan SD/MI: Foto kurang jelas.\n- Pas foto\n", (string) $text);
    }

    public function testButtonsNeedAValidNumber(): void
    {
        $links = new WhatsAppLinks('SMP Contoh', 'https://contoh.sch.id/cek-status');

        $this->assertNull($links->forRegistration(['contact_phone' => '123'] + self::ROW, []));

        $buttons = $links->forRegistration(self::ROW, [['name' => 'Pas foto', 'note' => 'Buram']]);
        $this->assertSame('0812-3456-7890', $buttons['phone']);
        $this->assertSame(['number', 'documents'], array_column($buttons['links'], 'key'));
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $buttons['links'][1]['url']);
        $this->assertStringContainsString(rawurlencode('- Pas foto: Buram'), $buttons['links'][1]['url']);
    }
}
