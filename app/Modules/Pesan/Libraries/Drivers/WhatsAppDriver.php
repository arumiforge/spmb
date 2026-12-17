<?php

declare(strict_types=1);

namespace Modules\Pesan\Libraries\Drivers;

/**
 * A WhatsApp provider (D-125, D-157). The queue worker hands one message at a time; a driver never throws for a
 * provider or network error, it returns a failed SendResult (retryable or not). Shared interface of overhaul
 * stage 14 (coordinator).
 */
interface WhatsAppDriver
{
    /**
     * Short code stored in notifications.driver and notification_events.provider ('fake', 'fonnte').
     */
    public function name(): string;

    /**
     * Sends one text message. $phone holds digits with the country code (628123456789).
     */
    public function send(string $phone, string $body): SendResult;
}
