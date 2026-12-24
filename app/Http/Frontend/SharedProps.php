<?php

declare(strict_types=1);

namespace App\Http\Frontend;

use App\Auth\Accounts;
use App\Auth\Roles\SchoolRole;
use App\Central\Models\PlatformUser;
use App\Central\Models\School;
use App\Central\PlatformMenu;
use App\Http\Data\AuthData;
use App\Http\Data\AuthUserData;
use App\Http\Data\LanguageData;
use App\Http\Data\MenuGroupData;
use App\Http\Data\MenuItemData;
use App\Http\Data\SchoolData;
use App\Http\Data\UrlsData;
use App\Models\User;
use App\Platform\Modules\Contracts\MenuItem;
use App\Platform\Modules\ModuleManager;
use App\Platform\Modules\ModuleRegistry;
use App\Platform\Permissions\PermissionRegistry;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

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

    /** The signed-in account of the current host (D-206), or none for visitors. */
    public static function auth(): AuthData
    {
        $user = Accounts::current();

        if ($user === null) {
            return new AuthData(user: null);
        }

        $roles = [];

        if ($user instanceof User) {
            foreach ($user->getRoleNames() as $role) {
                if (is_string($role)) {
                    $roles[] = SchoolRole::tryFrom($role)?->label() ?? $role;
                }
            }
        } else {
            $label = __('Akun.platformRole');
            $roles[] = is_string($label) ? $label : 'Admin Platform';
        }

        return new AuthData(user: new AuthUserData(
            id: $user->id,
            name: $user->name,
            username: $user->username,
            email: $user->email,
            isSupport: Accounts::isSupport($user),
            isPlatform: $user instanceof PlatformUser,
            roles: $roles,
        ));
    }

    /**
     * Permission names of the signed-in staff member (roles included), without those of modules that are off for
     * the school (ModuleManager, D-185). Permissions of built-in pages that are no module (the dashboard) always
     * count. Platform Admins have no school permissions.
     *
     * @return list<string>
     */
    public static function can(): array
    {
        $user = Accounts::current();

        if (! $user instanceof User || ! School::current() instanceof School) {
            return [];
        }

        $modules = resolve(ModuleManager::class);
        $registry = resolve(ModuleRegistry::class);
        $permissions = resolve(PermissionRegistry::class);

        $names = [];

        foreach ($user->getAllPermissions()->pluck('name') as $name) {
            if (is_string($name) && ($modules->isEnabled($permissions->module($name)) || ! $registry->has($permissions->module($name)))) {
                $names[$name] = $name;
            }
        }

        ksort($names);

        return array_values($names);
    }

    /**
     * The staff menu: the dashboard, then the menu entries of the modules that are on, without entries the user
     * lacks the permission for, grouped by their menu group. Platform Admins get the platform menu (PlatformMenu);
     * visitors get none.
     *
     * @return list<MenuGroupData>
     */
    public static function menu(): array
    {
        $user = Accounts::current();

        if ($user instanceof PlatformUser) {
            return PlatformMenu::groups();
        }

        if (! $user instanceof User || ! School::current() instanceof School) {
            return [];
        }

        $groups = ['utama' => [new MenuItemData(
            label: __('Akun.dasborTitle'),
            url: route('dasbor'),
            icon: 'home',
            active: request()->routeIs('dasbor'),
        )]];

        $items = resolve(ModuleManager::class)->menu($user);
        $current = self::currentRoute(array_map(static fn (MenuItem $item): ?string => $item->route, $items));

        foreach ($items as $item) {
            $groups[$item->group][] = new MenuItemData(
                label: $item->label,
                url: $item->route !== null && Route::has($item->route) ? route($item->route) : '#',
                icon: $item->icon,
                active: $item->route !== null && $item->route === $current,
            );
        }

        $menu = [];

        foreach ($groups as $group => $items) {
            $menu[] = new MenuGroupData(label: $group === 'utama' ? '' : self::groupLabel($group), items: $items);
        }

        return $menu;
    }

    /**
     * The menu route the current page belongs to: the page itself or the closest one above it, so a page below an
     * entry marks that entry unless it has a menu entry of its own (`riwayat` and `riwayat.pendaftaran`).
     *
     * @param  list<string|null>  $routes
     */
    private static function currentRoute(array $routes): ?string
    {
        $current = null;

        foreach ($routes as $route) {
            if ($route !== null && request()->routeIs($route, $route.'.*') && strlen($route) > strlen((string) $current)) {
                $current = $route;
            }
        }

        return $current;
    }

    /**
     * The heading of a menu group: `App.menuGroups.<group>`, or the key in words for a group without a line yet.
     */
    private static function groupLabel(string $group): string
    {
        $label = __('App.menuGroups.'.$group);

        return is_string($label) && $label !== 'App.menuGroups.'.$group ? $label : Str::headline($group);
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
