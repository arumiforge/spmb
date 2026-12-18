<?php

declare(strict_types=1);

namespace App\Platform\Security\Turnstile;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\ServiceProvider;

/**
 * Binds TurnstileVerifier (D-240): FakeTurnstileVerifier when `services.turnstile.fake` (env `TURNSTILE_FAKE`) is on
 * in local or testing, else CloudflareTurnstileVerifier. Both are stateless, so plain bindings are Octane-safe.
 */
final class TurnstileServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(
            TurnstileVerifier::class,
            self::fakeEnabled($this->app->make(Config::class), (string) $this->app->environment())
                ? FakeTurnstileVerifier::class
                : CloudflareTurnstileVerifier::class,
        );
    }

    /** The fake is honoured only in local and testing, so a stray `TURNSTILE_FAKE` never opens production forms. */
    public static function fakeEnabled(Config $config, string $environment): bool
    {
        return $config->get('services.turnstile.fake') === true && in_array($environment, ['local', 'testing'], true);
    }
}
