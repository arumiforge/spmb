import { afterEach, describe, expect, it, vi } from 'vitest';

import { createErrorReporter, installErrorReporter, sendReport, type ErrorReport } from './error-reporter';

function collect() {
    const reports: ErrorReport[] = [];
    const send = vi.fn(async (report: ErrorReport) => {
        reports.push(report);
    });

    return { reports, send };
}

afterEach(() => {
    vi.restoreAllMocks();
    window.history.replaceState(null, '', '/');
});

describe('error reporter', () => {
    it('sends the message, stack, path without query and page name', () => {
        window.history.replaceState(null, '', '/pendaftaran/status?token=rahasia#bagian');
        const { reports, send } = collect();
        const reporter = createErrorReporter({ send, component: () => 'Publik/Status' });

        reporter.report(new TypeError('gagal membaca data'));

        expect(reports).toHaveLength(1);
        expect(reports[0]).toMatchObject({
            message: 'TypeError: gagal membaca data',
            url: '/pendaftaran/status',
            component: 'Publik/Status',
        });
        expect(JSON.stringify(reports[0])).not.toContain('rahasia');
    });

    it('sends the same error once', () => {
        const { send } = collect();
        const reporter = createErrorReporter({ send });
        const error = new Error('sama');

        reporter.report(error);
        reporter.report(error);

        expect(send).toHaveBeenCalledTimes(1);
    });

    it('sends at most a few reports per minute', () => {
        const { send } = collect();
        let time = 0;
        const reporter = createErrorReporter({ send, perMinute: 2, now: () => time });

        reporter.report(new Error('satu'));
        reporter.report(new Error('dua'));
        reporter.report(new Error('tiga'));
        expect(send).toHaveBeenCalledTimes(2);

        time = 61_000;
        reporter.report(new Error('empat'));
        expect(send).toHaveBeenCalledTimes(3);
    });

    it('shortens long messages and stacks', () => {
        const { reports, send } = collect();
        const error = new Error('x'.repeat(5000));
        error.stack = 'y'.repeat(9000);

        createErrorReporter({ send }).report(error);

        expect(reports[0]?.message.length).toBe(1000);
        expect(reports[0]?.stack?.length).toBe(4000);
    });

    it('reports uncaught errors and unhandled rejections from the window', () => {
        const { reports, send } = collect();
        installErrorReporter({ send });

        window.dispatchEvent(new ErrorEvent('error', { error: new Error('tidak tertangkap'), message: 'x' }));
        const rejection = new Event('unhandledrejection') as PromiseRejectionEvent;
        Object.defineProperty(rejection, 'reason', { value: 'janji ditolak' });
        window.dispatchEvent(rejection);

        expect(reports.map((report) => report.message)).toEqual(['Error: tidak tertangkap', 'janji ditolak']);
    });

    it('posts JSON with the XSRF token from the cookie', async () => {
        document.cookie = 'XSRF-TOKEN=abc%3D';
        const fetchMock = vi.spyOn(globalThis, 'fetch').mockResolvedValue(new Response(null, { status: 204 }));

        await sendReport({ message: 'Error: x', url: '/' });

        const [url, init] = fetchMock.mock.calls[0] ?? [];
        expect(url).toBe('/errors');
        expect(init?.method).toBe('POST');
        expect((init?.headers as Record<string, string> | undefined)?.['X-XSRF-TOKEN']).toBe('abc=');
    });
});
