<?php

declare(strict_types=1);

namespace App\Central\Billing\Notifications\WhatsApp;

/**
 * Sends nothing: driver `none`, and `fonnte` until its real driver exists (D-234). The outcome names why.
 */
final readonly class NullWhatsApp implements WhatsAppSender
{
    public function __construct(private string $reason = 'skipped:driver_none') {}

    public function send(string $to, string $text): string
    {
        return $this->reason;
    }
}
