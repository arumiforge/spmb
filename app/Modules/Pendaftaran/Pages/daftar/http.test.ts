import { afterEach, describe, expect, it, vi } from 'vitest';

import { postForm, withQuery, xsrfToken } from './http';

describe('http helpers', () => {
    afterEach(() => vi.unstubAllGlobals());

    it('reads and decodes the XSRF-TOKEN cookie', () => {
        expect(xsrfToken('a=1; XSRF-TOKEN=abc%3D%3D; b=2')).toBe('abc==');
        expect(xsrfToken('a=1')).toBe('');
    });

    it('adds query parameters', () => {
        expect(withQuery('/wilayah', 'induk', '33')).toBe('/wilayah?induk=33');
        expect(withQuery('/cari?x=1', 'q', 'sd 1')).toBe('/cari?x=1&q=sd%201');
    });

    it('posts form data with the CSRF and XHR headers and returns the JSON message on failure', async () => {
        document.cookie = 'XSRF-TOKEN=tok%2Ben';
        const fetchMock = vi.fn(
            async () => new Response(JSON.stringify({ message: 'Berkas terlalu besar.' }), { status: 422 }),
        );
        vi.stubGlobal('fetch', fetchMock);

        const result = await postForm('/daftar/berkas', new FormData());

        expect(result).toEqual({ ok: false, status: 422, message: 'Berkas terlalu besar.' });
        const init = (fetchMock.mock.calls[0] as unknown as [string, RequestInit])[1];
        expect(init.method).toBe('POST');
        expect(init.headers).toMatchObject({ 'X-XSRF-TOKEN': 'tok+en', 'X-Requested-With': 'XMLHttpRequest' });
    });

    it('reports a network failure without a message', async () => {
        vi.stubGlobal(
            'fetch',
            vi.fn(async () => Promise.reject(new TypeError('offline'))),
        );

        expect(await postForm('/x', new FormData())).toEqual({ ok: false, status: 0, message: null });
    });
});
