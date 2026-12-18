<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use App\Central\Models\School;
use App\Http\Data\AuthData;
use App\Http\Data\LanguageData;
use App\Http\Data\MenuGroupData;
use App\Http\Data\SchoolData;
use App\Http\Data\UrlsData;
use App\Platform\Modules\ModuleManager;
use Closure;
use Illuminate\Http\Request;

/**
 * Builds the shared props of App\Http\Data\SharedPropsData (all but `errors`, which Inertia adds), one closure per
 * key so each is worked out only when an Inertia page renders.
 */
final class SharedProps
{
    /**
     * @return array<string, Closure(): mixed>
     */
    public static function closures(Request $request): array
    {
        return [
            'auth' => self::auth(...),
            'can' => self::can(...),
            'menu' => self::menu(...),
            'school' => self::school(...),
            'locale' => Locales::current(...),
            'dir' => static fn (): string => Locales::dir(Locales::current()),
            'languages' => static fn (): array => self::languages($request),
            'urls' => self::urls(...),
            't' => static fn (): array => Translations::forRequest($request, Locales::current()),
            'features' => self::features(...),
        ];
    }

    /** R5: the signed-in staff member; visitors only until then. */
    public static function auth(): AuthData
    {
        return new AuthData(user: null);
    }

    /**
     * R5: permission names of the signed-in staff member.
     *
     * @return list<string>
     */
    public static function can(): array
    {
        return [];
    }

    /**
     * R5: the staff menu, filtered by permission.
     *
     * @return list<MenuGroupData>
     */
    public static function menu(): array
    {
        return [];
    }

    public static function school(): SchoolData
    {
        return SchoolBranding::current()->data();
    }

    /**
     * The school's languages, each with the current page in that language.
     *
     * @return list<LanguageData>
     */
    public static function languages(Request $request): array
    {
        return array_map(static fn (string $code): LanguageData => new LanguageData(
            code: $code,
            name: Locales::NAMES[$code] ?? $code,
            label: Locales::LABELS[$code] ?? $code,
            dir: Locales::dir($code),
            url: PublicRoute::urlIn($request, $code),
        ), Locales::enabled());
    }

    public static function urls(): UrlsData
    {
        return Urls::data();
    }

    /**
     * Keys of the modules that are on for the school (core ones included): Pennant limited by the plan, always
     * through ModuleManager (rewrite plan §2.6, D-185). None without a school.
     *
     * @return list<string>
     */
    public static function features(): array
    {
        return School::current() instanceof School ? resolve(ModuleManager::class)->enabled() : [];
    }
}
