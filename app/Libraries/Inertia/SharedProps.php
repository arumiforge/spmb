<?php

declare(strict_types=1);

namespace App\Libraries\Inertia;

use App\Libraries\BrandingAssets;
use App\Libraries\Locales;

/**
 * Props sent with every Inertia page (plan 1.2), as closures so a partial reload only computes what it
 * asks for. Keep resources/js/types/index.ts (SharedProps) in step with this list.
 */
final class SharedProps
{
    public const DEFAULT_BRAND = '#2563EB';

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'auth'      => static fn (): array => ['user' => self::user()],
            'can'       => static fn (): array => self::permissions(),
            'menu'      => static fn (): array => self::menu(),
            'school'    => static fn (): array => self::school(),
            'errors'    => new AlwaysProp(static fn (): array => self::errors()),
            'locale'    => static fn (): string => Locales::current(),
            'dir'       => static fn (): string => Locales::direction(),
            'languages' => static fn (): array => self::languages(),
            'urls'      => static fn (): array => self::urls(),
            'features'  => static fn (): array => service('modules')->enabled(),
        ];
    }

    /**
     * Public-site languages switched on (D-109), each with the current page's address in that language.
     *
     * @return list<array{code: string, name: string, label: string, dir: string, url: string}>
     */
    public static function languages(): array
    {
        return array_map(static fn (string $code): array => [
            'code'  => $code,
            'name'  => Locales::NAMES[$code],
            'label' => Locales::LABELS[$code],
            'dir'   => Locales::direction($code),
            'url'   => Locales::currentUrlIn($code),
        ], Locales::enabled());
    }

    /**
     * Fixed addresses the shells link to, so React never builds staff URLs by hand.
     *
     * @return array{home: string, dashboard: string, profile: string, password: string, login: string, logout: string}
     */
    public static function urls(): array
    {
        return [
            'home'      => site_url('/'),
            'dashboard' => site_url('admin'),
            'profile'   => site_url('admin/profil'),
            'password'  => site_url('admin/profil/kata-sandi'),
            'login'     => site_url('masuk'),
            'logout'    => site_url('keluar'),
        ];
    }

    /**
     * @return array{id: int, name: string, username: string, roles: list<string>}|null
     */
    public static function user(): ?array
    {
        if (! auth()->loggedIn()) {
            return null;
        }

        $user   = auth()->user();
        $groups = config('AuthGroups')->groups;

        return [
            'id'       => (int) $user->id,
            'name'     => (string) ($user->full_name ?: $user->username),
            'username' => (string) $user->username,
            'roles'    => array_values(array_map(
                static fn (string $group): string => (string) ($groups[$group]['title'] ?? $group),
                $user->getGroups(),
            )),
        ];
    }

    /**
     * Permission keys the signed-in user holds; React only uses them to hide controls, the server still checks.
     *
     * @return list<string>
     */
    public static function permissions(): array
    {
        if (! auth()->loggedIn()) {
            return [];
        }

        $user = auth()->user();

        return array_values(array_filter(
            array_keys(config('AuthGroups')->permissions),
            static fn (string $permission): bool => $user->can($permission),
        ));
    }

    /**
     * Sidebar groups from enabled modules, already filtered by permission (App\Libraries\Menu).
     *
     * @return list<array{label: string, items: list<array{label: string, url: string, icon: string|null, active: bool}>}>
     */
    public static function menu(): array
    {
        if (! auth()->loggedIn()) {
            return [];
        }

        return array_map(static fn (array $group): array => [
            'label' => $group['label'],
            'items' => array_map(static fn (array $item): array => [
                'label'  => (string) $item['label'],
                'url'    => site_url((string) $item['url']),
                'icon'   => isset($item['icon']) ? (string) $item['icon'] : null,
                'active' => (bool) $item['active'],
            ], $group['items']),
        ], service('menu')->forUser(auth()->user(), uri_string()));
    }

    /**
     * School identity and brand from settings (white label, D-075): never hard-coded.
     *
     * @return array{name: string, shortName: string, tagline: string, logo: string|null, primaryColor: string}
     */
    public static function school(): array
    {
        return [
            'name'         => (string) setting('School.name'),
            'shortName'    => (string) setting('School.shortName'),
            'tagline'      => (string) setting('School.tagline'),
            'logo'         => BrandingAssets::url('logo'),
            'primaryColor' => self::brandColor(),
        ];
    }

    public static function brandColor(): string
    {
        $color = (string) setting('School.primaryColor');

        return preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $color) === 1 ? $color : self::DEFAULT_BRAND;
    }

    /**
     * Validation errors from the previous request, one message per field: `->with('errors', …)` as the
     * controllers do today, and CI4's `withInput()` validation errors. With an `X-Inertia-Error-Bag`
     * header the errors are nested under that bag name, as the Inertia client expects.
     *
     * @return array<string, mixed>
     */
    public static function errors(): array
    {
        $session = service('session');
        $errors  = [];

        foreach ([$session->getFlashdata('_ci_validation_errors'), $session->getFlashdata('errors')] as $set) {
            if (is_array($set)) {
                foreach ($set as $field => $message) {
                    $errors[(string) $field] = is_array($message) ? (string) reset($message) : (string) $message;
                }
            }
        }

        $bag = service('request')->getHeaderLine('X-Inertia-Error-Bag');

        return $bag !== '' && $errors !== [] ? [$bag => $errors] : $errors;
    }
}
