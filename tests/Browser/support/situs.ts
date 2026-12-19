// Public site specs (R10, D-235): the schools they run on (one per preset), the public pages in every language,
// the school's own data read back from fixtures, and checks shared by the situs and ponsel-360 specs.
import { request as httpRequest } from 'node:http';

import type { Page, Response } from '@playwright/test';

import { fixture } from './artisan.ts';
import { HOSTS, PORT, url } from './env.ts';
import { DEMO_SCHOOLS } from './hosts.ts';

/** A school the public site specs visit: one of the demo schools, or one created for a preset by `situs-school`. */
export interface SitusTarget {
    preset: 'demo' | 'umum';
    slug: string;
    host: string;
    /** Created on first use (spmb:school:create --preset); the demo schools come with the install. */
    create: boolean;
}

/** What `situs-site` returns: the school as its public pages should show it. */
export interface SitusSchoolInfo {
    slug: string;
    name: string;
    languages: string[];
    identity: { address: string; phone: string; whatsapp: string; email: string };
}

export interface SitusSiteData {
    settings?: Record<string, unknown>;
    news?: Record<string, unknown>[];
    qna?: Record<string, unknown>[];
}

/**
 * Read-only targets, one per preset: the `demo` school of the install and a school with the `umum` preset. Specs
 * that change settings use their own schools (chromeTarget), so parallel workers never see each other's changes.
 */
export const SITUS_TARGETS: SitusTarget[] = [
    { preset: 'demo', slug: DEMO_SCHOOLS.satu, host: HOSTS.satu, create: false },
    { preset: 'umum', slug: 'uji-situs-umum', host: 'situs-umum.localhost', create: true },
];

/** A school of its own per preset and spec file, for specs that change the site settings. */
export function ownTarget(preset: SitusTarget['preset'], label: string): SitusTarget {
    return { preset, slug: `uji-${label}-${preset}`, host: `${label}-${preset}.localhost`, create: true };
}

/** Makes sure the school exists, applies the data and returns what its pages should show. */
export function prepareSchool(target: SitusTarget, data: SitusSiteData = {}): SitusSchoolInfo {
    if (target.create) {
        fixture('situs-school', { data: { slug: target.slug, host: target.host, preset: target.preset } });
    }

    return fixture<SitusSchoolInfo>('situs-site', { school: target.slug, data: { ...data } });
}

/** The settings and rows every chrome test starts from: no ticker, popup, questions or custom footer links. */
export const QUIET_SITE: SitusSiteData = {
    settings: {
        'site.ticker.enabled': false,
        'site.popup.enabled': false,
        'site.popup.title': null,
        'site.popup.body': null,
        'site.popup.link_url': null,
        'site.qna.enabled': false,
        'site.footer_links': null,
    },
    news: [],
    qna: [],
};

/** Public pages of R10 that every school has (the questions page only while it is switched on). */
export const PAGES = ['/', '/persyaratan', '/jadwal', '/panduan-pendaftaran'] as const;

export const ALL_LANGUAGES = ['id', 'en', 'ar'] as const;

export function directionOf(code: string): 'ltr' | 'rtl' {
    return code === 'ar' ? 'rtl' : 'ltr';
}

/** The path of a page in a language: `/jadwal`, `/en/jadwal`, `/ar` for the Arabic home page. */
export function localized(path: string, code: string): string {
    if (code === 'id') {
        return path;
    }

    return path === '/' ? `/${code}` : `/${code}${path}`;
}

export function targetUrl(target: SitusTarget, path = '/'): string {
    return url(target.host, path);
}

export function openPage(page: Page, target: SitusTarget, path = '/'): Promise<Response | null> {
    return page.goto(targetUrl(target, path));
}

/** Page errors and console errors of the page, collected from now on. */
export function watchErrors(page: Page): string[] {
    const errors: string[] = [];

    page.on('pageerror', (error) => errors.push(`page error: ${error.message}`));
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console error: ${message.text()}`);
        }
    });

    return errors;
}

/**
 * How far the page scrolls sideways (document.scrollingElement), with the outermost elements that stick out past
 * the screen on either side, e.g. `div.flex.gap-2 (412px)`. Elements inside their own sideways scroller are fine.
 */
export async function horizontalOverflow(page: Page): Promise<{ over: number; wide: string[] }> {
    return page.evaluate(() => {
        const root = document.scrollingElement ?? document.documentElement;
        const width = root.clientWidth;
        const over = root.scrollWidth - width;
        const wide: string[] = [];

        const insideScroller = (element: Element): boolean => {
            for (let node = element.parentElement; node && node !== document.body; node = node.parentElement) {
                if (['auto', 'scroll', 'hidden', 'clip'].includes(getComputedStyle(node).overflowX)) {
                    return true;
                }
            }

            return false;
        };

        if (over > 0) {
            for (const element of document.body.querySelectorAll('*')) {
                const box = element.getBoundingClientRect();

                if (box.width === 0 || (box.right <= width + 1 && box.left >= -1) || insideScroller(element)) {
                    continue;
                }

                const parent = element.parentElement?.getBoundingClientRect();

                if (parent && (parent.right > width + 1 || parent.left < -1)) {
                    continue; // its parent is listed already
                }

                const classes = [...element.classList].slice(0, 4).join('.');
                wide.push(
                    `${element.tagName.toLowerCase()}${classes ? `.${classes}` : ''} (${Math.round(box.left)}..${Math.round(box.right)}px)`,
                );
            }
        }

        return { over, wide: wide.slice(0, 5) };
    });
}

/** A raw answer of the test server: status, headers (lower-case names) and body as bytes. */
export interface RawResponse {
    status: number;
    headers: Record<string, string | string[] | undefined>;
    body: Buffer;
}

/**
 * GET without a browser and without following redirects. Node does not resolve `*.localhost`, so the request goes to
 * 127.0.0.1 with the school's host in the Host header, as the browser's host-resolver rule does.
 */
export function rawGet(target: SitusTarget, path: string): Promise<RawResponse> {
    return new Promise((resolve, reject) => {
        const request = httpRequest(
            { host: '127.0.0.1', port: PORT, path, method: 'GET', headers: { Host: `${target.host}:${PORT}` } },
            (response) => {
                const chunks: Buffer[] = [];

                response.on('data', (chunk: Buffer) => chunks.push(chunk));
                response.on('end', () =>
                    resolve({
                        status: response.statusCode ?? 0,
                        headers: response.headers,
                        body: Buffer.concat(chunks),
                    }),
                );
                response.on('error', reject);
            },
        );

        request.on('error', reject);
        request.end();
    });
}
