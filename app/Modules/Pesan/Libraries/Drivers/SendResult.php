<?php

declare(strict_types=1);

namespace Modules\Pesan\Libraries\Drivers;

/**
 * Outcome of one send attempt. A retryable failure (network, timeout, provider busy) is tried again with
 * backoff; a final one (invalid number, no token, refused by the provider) is marked failed at once.
 */
final class SendResult
{
    private function __construct(
        public readonly bool $ok,
        public readonly ?string $messageId,
        public readonly ?string $error,
        public readonly bool $retryable,
    ) {
    }

    public static function sent(?string $messageId): self
    {
        return new self(true, $messageId, null, false);
    }

    /**
     * $error is stored for staff (notifications.error, max 255 characters) and must not hold a token.
     */
    public static function failed(string $error, bool $retryable): self
    {
        return new self(false, null, mb_substr($error, 0, 255), $retryable);
    }
}
