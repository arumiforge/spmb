<?php

declare(strict_types=1);

namespace App\Central\Billing\Notifications\WhatsApp;

/**
 * Sends a short WhatsApp text from the platform's number (D-234). The driver is chosen by `platform.whatsapp.driver`
 * through WhatsAppSenders; a driver never throws for a message it does not send, it says so in its outcome.
 */
interface WhatsAppSender
{
    /**
     * @return string the outcome stored on the reminder: `sent` or `skipped:<why>`
     */
    public function send(string $to, string $text): string;
}
