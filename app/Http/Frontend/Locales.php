<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use App\Central\Models\School;
use App\Platform\Plans\PlanLimitKey;
use App\Platform\Plans\PlanLimits;
use App\Platform\Settings\Contracts\SchoolSettings;

/**
 * The languages of the public pages (D-109): Indonesian (default, no URL prefix), English (`/en`) and Arabic
 * (`/ar`, right to left). Staff screens stay Indonesian.
 */
final class Locales
{
    public const string DEFAULT = 'id';

    /** @var list<string> */
    public const array ALL = ['id', 'en', 'ar'];

    /** @var list<string> */
    public const array RTL = ['ar'];

    /** Short label on the language switcher. */
    public const array LABELS = ['id' => 'ID', 'en' => 'EN', 'ar' => 'العربية'];

    /** Name of each language in that language. */
    public const array NAMES = ['id' => 'Bahasa Indonesia', 'en' => 'English', 'ar' => 'العربية'];

    public static function isKnown(string $code): bool
    {
        return in_array($code, self::ALL, true);
    }

    /**
     * Whether the current school offers this language on its public pages: Indonesian always; another language
     * when it is in the school setting `school.languages` and the school's plan allows it (`plan.languages`).
     * Without a school (central host) every known language is on. Read per call from the scoped settings store and
     * plan limits, so no school's choice outlives its request (Octane).
     */
    public static function isEnabled(string $code): bool
    {
        if ($code === self::DEFAULT) {
            return true;
        }

        if (! self::isKnown($code)) {
            return false;
        }

        $school = School::current();

        if (! $school instanceof School) {
            return true;
        }

        $languages = resolve(SchoolSettings::class)->get('school.languages');

        return is_array($languages)
            && in_array($code, $languages, true)
            && resolve(PlanLimits::class)->allows(PlanLimitKey::Languages, $code, $school);
    }

    /**
     * @return list<string>
     */
    public static function enabled(): array
    {
        return array_values(array_filter(self::ALL, self::isEnabled(...)));
    }

    /**
     * @return 'ltr'|'rtl'
     */
    public static function dir(string $code): string
    {
        return in_array($code, self::RTL, true) ? 'rtl' : 'ltr';
    }

    /** The current locale if it is one of ours, Indonesian otherwise. */
    public static function current(): string
    {
        $locale = app()->getLocale();

        return self::isKnown($locale) ? $locale : self::DEFAULT;
    }
}
