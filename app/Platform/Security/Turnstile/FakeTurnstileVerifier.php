<?php

declare(strict_types=1);

namespace App\Platform\Security\Turnstile;

use Override;

/**
 * Turnstile without Cloudflare for local work and tests (`TURNSTILE_FAKE=true`, D-240): every token passes except
 * the literal `fail` (and an empty one). Stateless.
 */
final class FakeTurnstileVerifier implements TurnstileVerifier
{
    public const string FAILING_TOKEN = 'fail';

    #[Override]
    public function verify(string $token, ?string $ip = null): bool
    {
        return $token !== '' && $token !== self::FAILING_TOKEN;
    }
}
