// Environment of the browser test server and of the artisan calls the specs make (D-210). Real environment variables
// win over `.env` in Laravel, so the server never touches a developer's own databases: everything lives in
// `<prefix>_*` databases (default prefix `spmb_browser`) and under the `spmb:browser:<prefix>:` Valkey prefix.
import { existsSync, readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

export const ROOT = resolve(dirname(fileURLToPath(import.meta.url)), '../../..');

export const PORT = Number(process.env.BROWSER_PORT ?? 8123);

/**
 * Database prefix; must start with `spmb_browser` (checked by `spmb:testing:browser-setup`). An agent worktree with
 * TEST_DB_PREFIX `spmb_test_<label>` in its .env gets `spmb_browser_<label>`, so parallel checkouts never share one.
 */
export const PREFIX = process.env.BROWSER_DB_PREFIX ?? worktreePrefix() ?? 'spmb_browser';

function worktreePrefix(): string | undefined {
    let value = process.env.TEST_DB_PREFIX;

    if (value === undefined && existsSync(`${ROOT}/.env`)) {
        value = /^TEST_DB_PREFIX=(.*)$/m.exec(readFileSync(`${ROOT}/.env`, 'utf8'))?.[1]?.trim();
    }

    const label = value ? /^spmb_test_([a-z0-9]+)$/.exec(value)?.[1] : undefined;

    return label ? `spmb_browser_${label}` : undefined;
}

/** Central host (CENTRAL_DOMAINS) and the hosts of the demo schools of `spmb:install --demo`. */
export const HOSTS = {
    central: 'localhost',
    satu: 'satu.localhost',
    dua: 'dua.localhost',
} as const;

export type HostName = keyof typeof HOSTS;

export function url(host: HostName | string, path = '/'): string {
    const name = host in HOSTS ? HOSTS[host as HostName] : host;

    return `http://${name}:${PORT}${path.startsWith('/') ? path : `/${path}`}`;
}

// A fixed key for a throwaway test install only; never used anywhere else.
const APP_KEY = 'base64:c3BtYi1icm93c2VyLXRlc3RzLW9ubHktZml4ZWRrZXk=';

export function browserEnv(): Record<string, string> {
    const fromProcess = (name: string, fallback: string): string => process.env[name] ?? fallback;

    return {
        APP_ENV: 'testing',
        APP_DEBUG: 'true',
        APP_KEY,
        APP_URL: url('central'),
        APP_LOCALE: 'id',
        // Never read a developer's cached config or routes.
        APP_CONFIG_CACHE: `${ROOT}/storage/framework/browser-config.php`,
        APP_ROUTES_CACHE: `${ROOT}/storage/framework/browser-routes.php`,
        APP_EVENTS_CACHE: `${ROOT}/storage/framework/browser-events.php`,
        CENTRAL_DOMAINS: 'localhost,127.0.0.1',
        DB_CONNECTION: 'central',
        DB_URL: '',
        DB_HOST: fromProcess('DB_HOST', '127.0.0.1'),
        DB_PORT: fromProcess('DB_PORT', '5432'),
        DB_USERNAME: fromProcess('DB_USERNAME', 'spmb'),
        DB_PASSWORD: fromProcess('DB_PASSWORD', 'spmb'),
        DB_DATABASE: `${PREFIX}_central`,
        REFERENCE_DB_DATABASE: `${PREFIX}_reference`,
        TENANT_DB_TEMPLATE: `${PREFIX}_template`,
        TENANT_DB_PREFIX: `${PREFIX}_s_`,
        REDIS_HOST: fromProcess('REDIS_HOST', '127.0.0.1'),
        REDIS_PORT: fromProcess('REDIS_PORT', '6379'),
        REDIS_PREFIX: `spmb:browser:${PREFIX}:`,
        CACHE_STORE: 'redis',
        SESSION_DRIVER: 'redis',
        QUEUE_CONNECTION: 'sync',
        MAIL_MAILER: 'log',
        // Blind indexes of NIK/NISN/KK (D-240): any fixed key works for the throwaway browser databases.
        BLIND_INDEX_KEY: 'browser-blind-index-key-0123456789abcdef',
        // In-memory Cloudflare client and DNS resolver (D-220, local and testing only): provisioning and the domain
        // page connect and check domains without a real account. The fake starts with no tunnel rule for the
        // central host, so the app's tunnel service is given here.
        CLOUDFLARE_FAKE: 'true',
        CLOUDFLARE_TUNNEL_ORIGIN: `http://127.0.0.1:${PORT}`,
        BROADCAST_CONNECTION: 'null',
        // The server's stderr goes to storage/logs/browser-server.log (tests/Browser/server.ts).
        LOG_CHANNEL: 'stderr',
        BCRYPT_ROUNDS: '4',
        // Public pages render in the browser; the SSR server is not started for browser tests.
        INERTIA_SSR_ENABLED: 'false',
        PULSE_ENABLED: 'false',
        TELESCOPE_ENABLED: 'false',
        NIGHTWATCH_ENABLED: 'false',
        PHP_CLI_SERVER_WORKERS: fromProcess('BROWSER_SERVER_WORKERS', '4'),
    };
}

/** The process environment for a PHP child process: the current one with the browser values on top. */
export function phpProcessEnv(): NodeJS.ProcessEnv {
    return { ...process.env, ...browserEnv() };
}
