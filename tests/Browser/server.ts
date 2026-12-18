// Browser test server (D-210), started by Playwright's `webServer` (tests/Browser/playwright.config.ts):
// 1. `spmb:testing:browser-setup` resets the `spmb_browser_*` databases and installs the two demo schools;
// 2. PHP's built-in server (PHP_CLI_SERVER_WORKERS workers) serves the app on 127.0.0.1:<BROWSER_PORT> for every
//    host: the central host `localhost` and the school hosts `satu.localhost` and `dua.localhost`.
// Built assets are required (`pnpm run build:client`); a running `pnpm run dev` (public/hot) is used instead.
import { spawn, spawnSync } from 'node:child_process';
import { existsSync, openSync } from 'node:fs';

import { PORT, ROOT, phpProcessEnv } from './support/env.ts';

const env = phpProcessEnv();

if (!existsSync(`${ROOT}/public/build/manifest.json`) && !existsSync(`${ROOT}/public/hot`)) {
    console.error('Browser tests need built assets: run `pnpm run build:client` (or `pnpm run dev`) first.');
    process.exit(1);
}

const setup = spawnSync('php', ['artisan', 'spmb:testing:browser-setup', '--no-interaction'], {
    cwd: ROOT,
    env,
    encoding: 'utf8',
});

// Quiet on success; the whole setup output when it fails.
if (setup.status !== 0) {
    console.error(setup.stdout, setup.stderr, setup.error ?? '');
    console.error('spmb:testing:browser-setup failed.');
    process.exit(setup.status ?? 1);
}

const server = spawn(
    'php',
    // Laravel's router script expects to run from public/ (as `php artisan serve` does).
    ['-S', `127.0.0.1:${PORT}`, `${ROOT}/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php`],
    // PHP logs every request to stderr: kept in storage/logs/browser-server.log (uploaded by CI on failure).
    {
        cwd: `${ROOT}/public`,
        env,
        stdio: ['ignore', 'ignore', openSync(`${ROOT}/storage/logs/browser-server.log`, 'w')],
    },
);

for (const signal of ['SIGINT', 'SIGTERM'] as const) {
    process.on(signal, () => {
        server.kill(signal);
    });
}

server.on('exit', (code) => process.exit(code ?? 0));
