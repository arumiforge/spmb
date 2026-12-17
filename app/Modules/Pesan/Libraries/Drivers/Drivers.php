<?php

declare(strict_types=1);

namespace Modules\Pesan\Libraries\Drivers;

/**
 * The driver chosen in Pengaturan → Layanan WhatsApp (setting Pesan.driver), or null when none is set: then the
 * screens offer the ready-message buttons of D-125 step 1 / D-139 and nothing is queued for sending.
 * Shared interface of overhaul stage 14 (coordinator); FonnteDriver::fromSettings() returns null when the
 * token is missing or cannot be decrypted.
 */
final class Drivers
{
    public const NONE   = '';
    public const FAKE   = 'fake';
    public const FONNTE = 'fonnte';

    /**
     * @var list<string>
     */
    public const ALL = [self::NONE, self::FAKE, self::FONNTE];

    /**
     * Set in tests to force a driver (or null for "none"); reset with useDefault().
     */
    private static false|WhatsAppDriver|null $override = false;

    public static function current(): ?WhatsAppDriver
    {
        if (self::$override !== false) {
            return self::$override;
        }

        return match ((string) setting('Pesan.driver')) {
            self::FAKE   => new FakeDriver(),
            self::FONNTE => FonnteDriver::fromSettings(),
            default      => null,
        };
    }

    /**
     * True when messages can be sent by the server (a driver is set and usable).
     */
    public static function connected(): bool
    {
        return self::current() !== null;
    }

    public static function use(?WhatsAppDriver $driver): void
    {
        self::$override = $driver;
    }

    public static function useDefault(): void
    {
        self::$override = false;
    }
}
