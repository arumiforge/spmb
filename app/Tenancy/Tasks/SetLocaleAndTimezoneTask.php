<?php

declare(strict_types=1);

namespace App\Tenancy\Tasks;

use Spatie\Multitenancy\Contracts\IsTenant;
use Spatie\Multitenancy\Tasks\SwitchTenantTask;

/**
 * Applies a school's language and display time zone while it is current (D-169: dates are stored in UTC and shown
 * in the school's zone; `app.timezone` stays UTC). A school's pages default to Indonesian; the public-page route
 * middleware may then switch to English or Arabic for one request (D-109). Forgetting the school restores the
 * platform values captured when the task was built, so no school's language or zone outlives its request (Octane).
 *
 * R2: read the school's default language and time zone from the school settings (rewrite plan §5) once the
 * settings repository exists; until then every school uses Indonesian and Asia/Jakarta.
 */
final readonly class SetLocaleAndTimezoneTask implements SwitchTenantTask
{
    /** Language of a school's pages. */
    public const string SCHOOL_LOCALE = 'id';

    /** Config key of the zone dates are shown in. */
    public const string DISPLAY_TIMEZONE_KEY = 'app.display_timezone';

    /** Display zone of a school without its own setting. */
    public const string DEFAULT_DISPLAY_TIMEZONE = 'Asia/Jakarta';

    private string $platformLocale;

    private string $platformDisplayTimezone;

    public function __construct()
    {
        $locale = config('app.locale');
        $this->platformLocale = is_string($locale) && $locale !== '' ? $locale : 'en';

        $timezone = config(self::DISPLAY_TIMEZONE_KEY);
        $this->platformDisplayTimezone = is_string($timezone) && $timezone !== '' ? $timezone : self::DEFAULT_DISPLAY_TIMEZONE;
    }

    public function makeCurrent(IsTenant $tenant): void
    {
        app()->setLocale(self::SCHOOL_LOCALE);
        config([self::DISPLAY_TIMEZONE_KEY => self::DEFAULT_DISPLAY_TIMEZONE]);
    }

    public function forgetCurrent(): void
    {
        app()->setLocale($this->platformLocale);
        config([self::DISPLAY_TIMEZONE_KEY => $this->platformDisplayTimezone]);
    }
}
