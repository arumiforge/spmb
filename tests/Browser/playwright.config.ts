// Browser tests (D-210): Playwright Test against the app served by PHP on a fixed port with its own `spmb_browser_*`
// databases and two demo schools on two hosts (tests/Browser/server.ts). Chromium only: passkey specs drive a
// virtual authenticator through the Chrome DevTools Protocol. Run with `pnpm run test:browser` (docs/development.md).
import { existsSync } from 'node:fs';
import path from 'node:path';

import { chromium, defineConfig, devices } from '@playwright/test';

import { PORT } from './support/env.ts';

const CI = Boolean(process.env.CI);

/**
 * The browser to launch: BROWSER_CHROMIUM when set, else Playwright's own build (undefined). A cloud session has one
 * preinstalled Chromium, linked as `chromium` in PLAYWRIGHT_BROWSERS_PATH; it is used when this Playwright version
 * expects another build, so @playwright/test can be updated without waiting for the cloud image (D-267).
 */
function chromiumBinary(): string | undefined {
    if (process.env.BROWSER_CHROMIUM) {
        return process.env.BROWSER_CHROMIUM;
    }
    const preinstalled = path.join(process.env.PLAYWRIGHT_BROWSERS_PATH ?? '', 'chromium');

    return path.isAbsolute(preinstalled) && existsSync(preinstalled) && !existsSync(chromium.executablePath())
        ? preinstalled
        : undefined;
}

export default defineConfig({
    testDir: './specs',
    outputDir: '../../storage/browser/results',
    fullyParallel: true,
    forbidOnly: CI,
    retries: CI ? 1 : 0,
    workers: CI ? 2 : undefined,
    reporter: CI ? [['list'], ['github']] : 'list',
    timeout: 30_000,
    expect: { timeout: 10_000 },
    use: {
        baseURL: `http://localhost:${PORT}`,
        locale: 'id-ID',
        timezoneId: 'Asia/Jakarta',
        // Local runs keep the trace of a failed test; CI records one only when a failed test is retried, so passing runs
        // pay nothing for tracing. BROWSER_TRACE (on, off, retain-on-failure, on-first-retry) overrides both.
        trace:
            (process.env.BROWSER_TRACE as 'on' | 'off' | 'retain-on-failure' | 'on-first-retry' | undefined) ??
            (CI ? 'on-first-retry' : 'retain-on-failure'),
        screenshot: 'only-on-failure',
    },
    projects: [
        {
            name: 'chromium',
            use: {
                ...devices['Desktop Chrome'],
                launchOptions: {
                    executablePath: chromiumBinary(),
                    // Every host of the install answers on the loopback address the server listens on.
                    args: ['--host-resolver-rules=MAP localhost 127.0.0.1, MAP *.localhost 127.0.0.1'],
                },
            },
        },
    ],
    webServer: {
        command: 'node tests/Browser/server.ts',
        cwd: '../..',
        url: `http://127.0.0.1:${PORT}/up`,
        // Always a fresh install (about two seconds); a busy port fails instead of testing another checkout's server.
        reuseExistingServer: false,
        timeout: 180_000,
        stdout: 'pipe',
        stderr: 'pipe',
        gracefulShutdown: { signal: 'SIGTERM', timeout: 5_000 },
    },
});
