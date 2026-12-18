<?php

declare(strict_types=1);

namespace App\Platform\Security\Turnstile;

/**
 * Checks a Cloudflare Turnstile token of a public form (D-240, F-005). Bound by TurnstileServiceProvider:
 * CloudflareTurnstileVerifier, or FakeTurnstileVerifier with `services.turnstile.fake` in local and testing. Ask for
 * a token only when TurnstileRequirement::required() is true.
 */
interface TurnstileVerifier
{
    /** True when Cloudflare accepts the token; false for an empty, wrong or expired token or when the check fails. */
    public function verify(string $token, ?string $ip = null): bool;
}
