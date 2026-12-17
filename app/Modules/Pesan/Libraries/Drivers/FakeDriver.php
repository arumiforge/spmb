<?php

declare(strict_types=1);

namespace Modules\Pesan\Libraries\Drivers;

/**
 * Sends nothing (tests, demo, e2e): every message "goes out" with a made-up id and is remembered in memory.
 * A number ending in 0000 fails for good and one ending in 9999 fails with a retryable error, so failure paths
 * can be tried in the demo and in tests without a provider.
 */
final class FakeDriver implements WhatsAppDriver
{
    /**
     * Messages sent in this PHP process (tests read it).
     *
     * @var list<array{phone: string, body: string, id: string}>
     */
    public static array $sent = [];

    public function name(): string
    {
        return 'fake';
    }

    public function send(string $phone, string $body): SendResult
    {
        if (str_ends_with($phone, '0000')) {
            return SendResult::failed('Nomor tidak terdaftar di WhatsApp (uji coba).', false);
        }

        if (str_ends_with($phone, '9999')) {
            return SendResult::failed('Layanan sedang sibuk (uji coba).', true);
        }

        $id           = 'fake-' . bin2hex(random_bytes(6));
        self::$sent[] = ['phone' => $phone, 'body' => $body, 'id' => $id];

        return SendResult::sent($id);
    }

    public static function reset(): void
    {
        self::$sent = [];
    }
}
