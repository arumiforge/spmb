/**
 * Browser error reports (D-222): uncaught errors, unhandled promise rejections and errors React catches are sent
 * to `POST /errors` on the same host, which scrubs them and forwards them to the browser Sentry project.
 *
 * Only the message, a shortened stack, the page path (never the query string) and the Inertia page name leave the
 * browser. The same error is sent once, and at most a few reports per minute. Never runs during SSR.
 */

export interface ErrorReport {
    message: string;
    stack?: string;
    url: string;
    component?: string;
}

export interface ErrorReporterOptions {
    /** Name of the current Inertia page (e.g. `Platform/KondisiServer`). */
    component?: () => string | undefined;
    /** Reports per minute this page may send. */
    perMinute?: number;
    /** Sends one report; defaults to `fetch` with the XSRF cookie. */
    send?: (report: ErrorReport) => Promise<unknown>;
    /** Current time in milliseconds (tests). */
    now?: () => number;
}

export interface ErrorReporter {
    report: (error: unknown, component?: string) => void;
}

const MAX_MESSAGE = 1000;
const MAX_STACK = 4000;
const WINDOW_MS = 60_000;

function xsrfToken(): string {
    const value = /(?:^|;\s*)XSRF-TOKEN=([^;]+)/.exec(document.cookie)?.[1];

    return value ? decodeURIComponent(value) : '';
}

export async function sendReport(report: ErrorReport): Promise<unknown> {
    return fetch('/errors', {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: true,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify(report),
    });
}

function describe(error: unknown): { message: string; stack?: string } {
    if (error instanceof Error) {
        return { message: `${error.name}: ${error.message}`, stack: error.stack };
    }
    if (typeof error === 'string') {
        return { message: error };
    }

    try {
        return { message: `Non-error thrown: ${JSON.stringify(error)}` };
    } catch {
        return { message: 'Non-error thrown' };
    }
}

export function createErrorReporter(options: ErrorReporterOptions = {}): ErrorReporter {
    const send = options.send ?? sendReport;
    const now = options.now ?? (() => Date.now());
    const perMinute = options.perMinute ?? 5;
    const seen = new Set<string>();
    let sent: number[] = [];

    return {
        report(error, component) {
            if (typeof window === 'undefined') {
                return;
            }

            const { message, stack } = describe(error);
            const key = `${message}\n${stack?.split('\n')[1] ?? ''}`;
            if (seen.has(key)) {
                return;
            }

            const time = now();
            sent = sent.filter((at) => time - at < WINDOW_MS);
            if (sent.length >= perMinute) {
                return;
            }

            seen.add(key);
            sent.push(time);

            const name = component ?? options.component?.();
            void send({
                message: message.slice(0, MAX_MESSAGE),
                ...(stack ? { stack: stack.slice(0, MAX_STACK) } : {}),
                url: window.location.pathname,
                ...(name ? { component: name.slice(0, 100) } : {}),
            }).catch(() => {
                // A report that cannot be sent is dropped: reporting must never cause another error.
            });
        },
    };
}

/**
 * Listens for uncaught errors and unhandled rejections; returns the reporter for React's root error callbacks.
 */
export function installErrorReporter(options: ErrorReporterOptions = {}): ErrorReporter | null {
    if (typeof window === 'undefined') {
        return null;
    }

    const reporter = createErrorReporter(options);

    window.addEventListener('error', (event: ErrorEvent) => {
        reporter.report(event.error ?? event.message);
    });
    window.addEventListener('unhandledrejection', (event: PromiseRejectionEvent) => {
        reporter.report(event.reason);
    });

    return reporter;
}
