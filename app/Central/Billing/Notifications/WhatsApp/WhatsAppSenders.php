<?php

declare(strict_types=1);

namespace App\Central\Billing\Notifications\WhatsApp;

use App\Platform\Settings\Contracts\PlatformSettings;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Log;

/**
 * Picks the WhatsApp driver from `platform.whatsapp.driver` on every call (D-234): `none` sends nothing, `fake` is
 * FakeWhatsApp, `fonnte` is not built yet (R9) and sends nothing either, with one warning in the log per call.
 * There is deliberately no code here that talks to Fonnte.
 */
final readonly class WhatsAppSenders
{
    public function __construct(private Container $container, private PlatformSettings $settings) {}

    public function driver(): WhatsAppSender
    {
        $driver = $this->settings->get('platform.whatsapp.driver', 'none');

        return match ($driver) {
            'fake' => $this->container->make(FakeWhatsApp::class),
            'fonnte' => $this->notReady(),
            default => new NullWhatsApp,
        };
    }

    private function notReady(): WhatsAppSender
    {
        Log::warning('WhatsApp driver "fonnte" is not available yet; no WhatsApp message was sent.');

        return new NullWhatsApp('skipped:driver_not_ready');
    }
}
