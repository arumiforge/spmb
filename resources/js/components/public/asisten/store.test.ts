import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { ask, fetchToken, hasToken, resetToken } from './api';
import { asistenStore, mask, MAX_STORED, readStored, resetAsistenStore, type SendOptions } from './store';
import { csrf, json, mockFetch } from './test-fixtures';

const options: SendOptions = {
    startUrl: '/asisten/mulai',
    askUrl: '/asisten/tanya',
    storageKey: 'spmb-asisten-id',
    networkMessage: 'Pesan belum terkirim.',
};

describe('asisten store and client', () => {
    beforeEach(() => {
        sessionStorage.clear();
        resetToken();
        resetAsistenStore();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('masks long numbers and e-mail addresses like the server', () => {
        expect(mask('NIK 3319012345678901 dan ibu@contoh.id')).toBe('NIK [####] dan [email]');
        expect(mask('HP 0812-3456-7890?')).toBe('HP [####]?');
        expect(mask('kelas 7 tahun 2027')).toBe('kelas 7 tahun 2027');
    });

    it('reads only well-formed entries and survives broken storage', () => {
        sessionStorage.setItem(
            'kunci',
            JSON.stringify([{ k: 'anda', t: 'Halo' }, { k: 'x' }, 5, { k: 'asisten', d: { type: 'qa' } }]),
        );
        expect(readStored('kunci')).toEqual([
            { k: 'anda', t: 'Halo' },
            { k: 'asisten', d: { type: 'qa' } },
        ]);

        sessionStorage.setItem('rusak', '{not json');
        expect(readStored('rusak')).toEqual([]);
    });

    it('fetches the token once and sends it with every question', async () => {
        const { fetchMock, posts } = mockFetch(
            json({ ok: true, type: 'choice', csrf: csrf('token-2') }),
            json({ ok: true, type: 'qa' }),
        );

        expect(hasToken()).toBe(false);
        await ask(options, { pilihan: '4' });
        await ask(options, { pertanyaan: 'biaya?' });

        expect(fetchMock.mock.calls.filter(([, init]) => !init?.method)).toHaveLength(1);
        expect(posts[0]?.get('csrf_test_name')).toBe('token-1');
        expect(posts[1]?.get('csrf_test_name')).toBe('token-2');
        expect((fetchMock.mock.calls[2]?.[1]?.headers as Record<string, string>)['X-CSRF-TOKEN']).toBe('token-2');
        expect(hasToken()).toBe(true);
    });

    it('fetches a new token once when the token is refused', async () => {
        const { fetchMock, posts } = mockFetch(json({ ok: false }, 403), json({ ok: true, type: 'qa' }));
        await fetchToken(options.startUrl);

        const data = await ask(options, { pertanyaan: 'biaya?' });

        expect(data.type).toBe('qa');
        expect(posts).toHaveLength(2);
        expect(fetchMock.mock.calls.filter(([, init]) => !init?.method)).toHaveLength(2);
    });

    it('keeps answers but not errors, and only the last entries', async () => {
        mockFetch(json({ ok: true, type: 'choice', title: 'Biaya', csrf: csrf() }), new Error('offline'));
        asistenStore.load(options.storageKey);

        await asistenStore.send(options, { pilihan: '4' }, { label: 'Biaya' });
        await asistenStore.send(options, { pertanyaan: 'asrama?' });

        const items = asistenStore.getSnapshot().items;
        expect(items.map((one) => one.entry.k)).toEqual(['anda', 'asisten', 'anda', 'asisten']);
        expect(items[3]?.keep).toBe(false);
        expect(items[3]?.entry).toMatchObject({ d: { type: 'error', message: 'Pesan belum terkirim.', retry: true } });

        const stored = readStored(options.storageKey);
        expect(stored).toHaveLength(3);
        expect(stored[1]).toEqual({
            k: 'asisten',
            d: { ok: true, type: 'choice', title: 'Biaya' },
            p: { pilihan: '4' },
        });

        for (let i = 0; i < MAX_STORED; i++) {
            asistenStore.add({ k: 'anda', t: `Pertanyaan ${i}` });
        }
        expect(readStored(options.storageKey)).toHaveLength(MAX_STORED);
    });

    it('opens the page of a choice that became a link', async () => {
        const location = { href: '/' };
        vi.stubGlobal('location', location);
        mockFetch(json({ ok: true, type: 'link', url: '/asisten/buka/2' }));
        asistenStore.load(options.storageKey);

        await asistenStore.send(options, { pilihan: '2' }, { label: 'Persyaratan' });

        expect(window.location.href).toBe('/asisten/buka/2');
    });

    it('starts again: forgets the kept conversation and tells the server when a session exists', async () => {
        sessionStorage.setItem(options.storageKey, JSON.stringify([{ k: 'anda', t: 'Halo' }]));
        asistenStore.load(options.storageKey);
        expect(asistenStore.getSnapshot().items).toHaveLength(1);

        const { posts } = mockFetch();
        asistenStore.restart(options, 'Percakapan dimulai dari awal.');
        expect(posts).toHaveLength(0);
        expect(sessionStorage.getItem(options.storageKey)).toBeNull();
        expect(asistenStore.getSnapshot().items.map((one) => one.entry)).toEqual([
            { k: 'catatan', t: 'Percakapan dimulai dari awal.' },
        ]);

        await fetchToken(options.startUrl);
        asistenStore.restart(options, 'Lagi.');
        await vi.waitFor(() => expect(posts[0]?.get('ulang')).toBe('1'));
    });

    it('loads a key once, so a later mount keeps what is in memory', () => {
        asistenStore.load(options.storageKey);
        asistenStore.add({ k: 'catatan', t: 'Catatan' }, false);
        asistenStore.load(options.storageKey);

        expect(asistenStore.getSnapshot().items).toHaveLength(1);
        expect(asistenStore.getServerSnapshot().items).toHaveLength(0);
    });
});
