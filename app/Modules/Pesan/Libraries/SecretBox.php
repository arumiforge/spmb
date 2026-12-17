<?php

declare(strict_types=1);

namespace Modules\Pesan\Libraries;

use RuntimeException;
use SensitiveParameter;
use Throwable;

/**
 * Encrypts and decrypts the WhatsApp provider token with CodeIgniter's Encryption service (the app's
 * encryption.key), like Modules\Asisten\Libraries\ProviderKeys. The settings table holds base64 of the
 * ciphertext (Pesan.fonnteToken); the screen only ever shows the last 4 characters (Pesan.fonnteTokenHint).
 */
final class SecretBox
{
    /**
     * True when the app can encrypt (encryption.key is set).
     */
    public static function available(): bool
    {
        return (string) config('Encryption')->key !== '';
    }

    /**
     * @throws RuntimeException when the app has no encryption key
     */
    public static function seal(#[SensitiveParameter] string $secret): string
    {
        if (! self::available()) {
            throw new RuntimeException('No encryption key configured.');
        }

        return base64_encode(service('encrypter', null, false)->encrypt($secret));
    }

    /**
     * The plain value, or null when it is missing or cannot be decrypted (e.g. the encryption key changed).
     */
    public static function open(?string $stored): ?string
    {
        if ($stored === null || $stored === '') {
            return null;
        }

        try {
            $raw = base64_decode($stored, true);

            return $raw === false ? null : (string) service('encrypter', null, false)->decrypt($raw);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Last 4 characters, for "••••abcd".
     */
    public static function hint(#[SensitiveParameter] string $secret): string
    {
        return mb_substr($secret, -4);
    }
}
