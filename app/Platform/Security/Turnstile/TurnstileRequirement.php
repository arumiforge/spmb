<?php

declare(strict_types=1);

namespace App\Platform\Security\Turnstile;

use App\Platform\Settings\Contracts\PlatformSettings;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * Whether the current school's public forms ask for a Turnstile token (D-240): the school setting
 * `registration.turnstile` is on and both platform keys (`platform.turnstile.site_key`, `.secret_key`) are set.
 * Stateless (Octane-safe).
 */
final readonly class TurnstileRequirement
{
    public function __construct(
        private SchoolSettings $school,
        private PlatformSettings $platform,
    ) {}

    public function required(): bool
    {
        return $this->school->get('registration.turnstile') === true
            && $this->key('platform.turnstile.site_key') !== null
            && $this->key('platform.turnstile.secret_key') !== null;
    }

    /** The public site key for the form's widget, or null when no token is asked for. */
    public function siteKey(): ?string
    {
        return $this->required() ? $this->key('platform.turnstile.site_key') : null;
    }

    private function key(string $setting): ?string
    {
        $value = $this->platform->get($setting);

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
