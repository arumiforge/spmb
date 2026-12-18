/**
 * Small helpers around Laravel Wayfinder (D-164).
 *
 * Wayfinder generates typed route and controller functions into resources/js/routes and resources/js/actions
 * (gitignored, written by the Vite plugin or `php artisan wayfinder:generate`). Pages import those directly:
 *
 *     import { show } from '@/routes/pendaftaran';
 *     import PendaftaranController from '@/actions/App/Modules/Pendaftaran/Http/Controllers/PendaftaranController';
 *     <Link href={show({ formulir: token })}>…</Link>
 *
 * This file never imports generated code, so it typechecks on a fresh clone. It only adds what Wayfinder does
 * not do: language prefixes of public pages (D-109: Indonesian has none, `/en` and `/ar` do).
 */
import type { SharedProps } from '@/types';

type Locale = SharedProps['locale'];

/** A Wayfinder route definition (`{ url, method }`) or a plain URL. */
export type RouteTarget = string | { url: string };

/** Locales whose public pages carry a path prefix. Indonesian is the default and has none. */
export const PREFIXED_LOCALES: readonly Locale[] = ['en', 'ar'];

export function href(target: RouteTarget): string {
    return typeof target === 'string' ? target : target.url;
}

function split(url: string): { origin: string; path: string; rest: string } {
    const match = /^([a-z][a-z0-9+.-]*:\/\/[^/?#]*)?([^?#]*)(.*)$/i.exec(url);

    return { origin: match?.[1] ?? '', path: match?.[2] || '/', rest: match?.[3] ?? '' };
}

/** The URL without its language prefix: `/en/panduan` → `/panduan`, `/ar` → `/`. */
export function unlocalized(target: RouteTarget): string {
    const { origin, path, rest } = split(href(target));
    const prefix = PREFIXED_LOCALES.find((code) => path === `/${code}` || path.startsWith(`/${code}/`));
    const bare = prefix ? path.slice(prefix.length + 1) || '/' : path;

    return origin + bare + rest;
}

/** The public URL in a language: `localized('/panduan', 'ar')` → `/ar/panduan`; Indonesian drops the prefix. */
export function localized(target: RouteTarget, locale: Locale): string {
    const { origin, path, rest } = split(unlocalized(target));

    if (!PREFIXED_LOCALES.includes(locale)) {
        return origin + path + rest;
    }

    return origin + (path === '/' ? `/${locale}` : `/${locale}${path}`) + rest;
}

/** Whether `target` is the page at `current` (path only, language prefix and query ignored). */
export function isCurrent(target: RouteTarget, current: string): boolean {
    const path = (url: string) => split(unlocalized(url)).path.replace(/(.)\/$/, '$1');

    return path(href(target)) === path(current);
}
