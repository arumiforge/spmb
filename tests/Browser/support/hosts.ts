// Navigation by host (D-210): the school comes from the host (D-165), so specs visit `satu.localhost`,
// `dua.localhost` (demo schools of `spmb:install --demo`) or the central host `localhost`, all on the test port.
// Chromium resolves `*.localhost` to the loopback address (pinned to 127.0.0.1 in playwright.config.ts), and
// `*.localhost` is a secure context, so WebAuthn works over plain http.
import type { Page, Response } from '@playwright/test';

import { url } from './env.ts';

/** Demo schools by host key, as created by `spmb:install --demo`. */
export const DEMO_SCHOOLS = {
    satu: 'demo-satu',
    dua: 'demo-dua',
} as const;

export type DemoSchool = keyof typeof DEMO_SCHOOLS;

export function gotoSchool(page: Page, school: DemoSchool | string, path = '/'): Promise<Response | null> {
    return page.goto(url(school, path));
}

export function gotoCentral(page: Page, path = '/'): Promise<Response | null> {
    return page.goto(url('central', path));
}

export { url };
