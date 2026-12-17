<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * WhatsApp sending (module Pesan, overhaul stage 14, D-125, D-157, D-158). Real values:
 * setting('Pesan.<property>'). The provider part (driver, token, device, webhook secret) is edited by Super
 * Admin in Pengaturan → Layanan WhatsApp; the token is stored encrypted and never sent to the browser.
 */
class Pesan extends BaseConfig
{
    /**
     * '' (none: ready-message buttons only), 'fake' (demo/tests) or 'fonnte'.
     */
    public string $driver = '';

    /**
     * Fonnte device token, encrypted (base64 of the Encryption service output). Empty when not set.
     */
    public string $fonnteToken = '';

    /**
     * Last 4 characters of the token, for "••••abcd" on the settings screen.
     */
    public string $fonnteTokenHint = '';

    /**
     * The WhatsApp number of the Fonnte device (digits with country code), shown to staff and checked against
     * the webhook's "device" field.
     */
    public string $fonnteDevice = '';

    /**
     * Random secret in the webhook address (/pesan/webhook/fonnte/<secret>); a call without it is refused.
     */
    public string $webhookSecret = '';

    /**
     * Messages sent per worker run (pesan:kirim), to stay under the provider's rate limits.
     */
    public int $batchSize = 30;

    /**
     * Seconds between two messages in one worker run (local gateways ban numbers that send too fast).
     */
    public int $pauseSeconds = 2;

    /**
     * Attempts before a message is marked failed. Backoff between attempts: 1, 5, 15, 60 minutes.
     */
    public int $maxAttempts = 4;
}
