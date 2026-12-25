<?php

declare(strict_types=1);

namespace App\Modules\Situs\Support\Chrome;

use App\Http\Frontend\Locales;
use App\Platform\Settings\Contracts\SchoolSettings;
use App\Support\Casts\Translations;
use Carbon\CarbonImmutable;

/**
 * Typed, defensive reads of the school settings the site chrome uses: a stored value of the wrong shape counts as
 * empty instead of breaking a public page.
 */
final readonly class SettingReader
{
    public function __construct(private SchoolSettings $settings) {}

    /** A non-empty trimmed string, else ''. */
    public function text(string $key): string
    {
        $value = $this->settings->get($key);

        return is_string($value) ? trim($value) : '';
    }

    public function flag(string $key): bool
    {
        return $this->settings->get($key) === true;
    }

    /** A whole number of at least $min, else the fallback. */
    public function number(string $key, int $fallback, int $min = 1): int
    {
        $value = $this->settings->get($key);

        return is_int($value) && $value >= $min ? $value : $fallback;
    }

    /** A Date or DateTime setting, null when empty. */
    public function moment(string $key): ?CarbonImmutable
    {
        $value = $this->settings->get($key);

        return $value instanceof CarbonImmutable ? $value : null;
    }

    /** A Translated setting in the current language, falling back to Indonesian; '' when empty. */
    public function translated(string $key, ?string $locale = null): string
    {
        $value = $this->raw($key);

        if (! is_array($value) || ! is_string($value['id'] ?? null)) {
            return is_string($value) ? trim($value) : '';
        }

        if (trim($value['id']) === '') {
            return '';
        }

        return trim(Translations::in(Translations::normalise($value), $locale ?? Locales::current()) ?? '');
    }

    /**
     * The stored value as it is (arrays for Json and Translated settings).
     */
    public function raw(string $key): mixed
    {
        return $this->settings->get($key);
    }
}
