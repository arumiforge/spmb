import { router } from '@inertiajs/react';
import { act, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import type { AsistenAnswer } from './asisten/api';
import { chat } from './asisten/chat';
import { AsistenWidget } from './AsistenWidget';
import { asistenProps } from './fixtures';
import type { AsistenProps } from './types';

const NIK = '3319 0123 4567 8901';

const fetchMock = vi.fn<typeof fetch>();

function answer(overrides: Partial<AsistenAnswer> = {}): Response {
    return Response.json({
        kind: 'qna',
        text: 'Tidak dipungut **biaya**.',
        source: { title: 'Berapa biayanya?', url: '/tanya-jawab#pertanyaan-3' },
        related: [],
        canAskAi: false,
        showWhatsapp: false,
        masked: false,
        conversation: null,
        ...overrides,
    });
}

/** The body of the request with this number (from 0). */
function sent(index: number): { url: string; body: Record<string, unknown> } {
    const [url, init] = fetchMock.mock.calls[index] ?? [];

    return { url: String(url), body: JSON.parse(String(init?.body)) as Record<string, unknown> };
}

async function open(props: Partial<AsistenProps> = {}): Promise<HTMLElement> {
    render(<AsistenWidget asisten={asistenProps(props)} />);
    fireEvent.click(screen.getByRole('button', { name: 'Tanya Asisten' }));

    return screen.findByRole('dialog', { name: 'Tanya Asisten' });
}

async function ask(question: string): Promise<void> {
    fireEvent.change(screen.getByLabelText('Tulis pertanyaan Anda'), { target: { value: question } });

    await act(async () => {
        fireEvent.click(screen.getByRole('button', { name: 'Kirim' }));
    });
}

function width(pixels: number): void {
    Object.defineProperty(window, 'innerWidth', { configurable: true, value: pixels });
}

describe('AsistenWidget', () => {
    beforeEach(() => {
        width(1280);
        fetchMock.mockReset();
        vi.stubGlobal('fetch', fetchMock);
        vi.spyOn(router, 'visit').mockImplementation(() => undefined);
        chat.clear();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
        vi.restoreAllMocks();
    });

    it('sends and stores nothing before the visitor asks', async () => {
        const storage = vi.spyOn(Storage.prototype, 'setItem');
        const panel = await open();

        expect(panel).toHaveAccessibleDescription(/menjawab otomatis.*Jangan tulis NIK/);
        expect(within(panel).getByText('Halo! Ada yang bisa dibantu?')).toBeInTheDocument();
        expect(fetchMock).not.toHaveBeenCalled();
        expect(storage).not.toHaveBeenCalled();
        expect(document.cookie).toBe('');
    });

    it('answers a quick choice in the chat and keeps the choices within reach', async () => {
        fetchMock.mockResolvedValue(
            answer({ kind: 'choice', text: 'Tanyakan ke panitia.', source: null, showWhatsapp: true }),
        );
        const panel = await open();

        fireEvent.click(within(panel).getByRole('button', { name: 'Biaya' }));

        expect(await within(panel).findByText('Tanyakan ke panitia.')).toBeInTheDocument();
        expect(sent(0)).toEqual({ url: '/asisten/pilihan', body: { id: 'biaya' } });
        expect(within(panel).getByRole('link', { name: /Tanya panitia lewat WhatsApp/ })).toHaveAttribute(
            'href',
            'https://wa.me/6281200000000',
        );

        expect(within(panel).queryByRole('link', { name: 'Jadwal' })).toBeNull();
        fireEvent.click(within(panel).getByRole('button', { name: 'Pilihan cepat' }));
        expect(within(panel).getByRole('link', { name: 'Jadwal' })).toHaveAttribute('href', '/jadwal');
    });

    it('opens the page of a choice, counts it and closes the sheet on a phone only', async () => {
        fetchMock.mockResolvedValue(answer({ kind: 'choice', source: null, text: '' }));
        const panel = await open();

        fireEvent.click(within(panel).getByRole('link', { name: 'Jadwal' }));

        expect(router.visit).toHaveBeenCalledWith('/jadwal', expect.anything());
        expect(sent(0)).toEqual({ url: '/asisten/pilihan', body: { id: 'jadwal' } });
        expect(fetchMock.mock.calls[0]?.[1]).toMatchObject({ keepalive: true });
        expect(screen.getByRole('dialog')).toBeInTheDocument();
    });

    it('closes the sheet when a phone goes to a page', async () => {
        width(360);
        fetchMock.mockRejectedValue(new TypeError('offline'));
        const panel = await open();

        fireEvent.click(within(panel).getByRole('link', { name: 'Jadwal' }));

        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        expect(router.visit).toHaveBeenCalledWith('/jadwal', expect.anything());
    });

    it('counts the WhatsApp choice and opens it in a new tab', async () => {
        fetchMock.mockResolvedValue(answer({ kind: 'choice', source: null, text: '' }));
        const panel = await open();
        const link = within(panel).getByRole('link', { name: /Hubungi panitia/ });

        expect(link).toHaveAttribute('target', '_blank');
        fireEvent.click(link);

        expect(sent(0).body).toEqual({ id: 'panitia' });
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('shows the answer of the search with its source and similar questions', async () => {
        fetchMock.mockResolvedValue(answer({ related: [{ title: 'Ada seragam?', url: '/tanya-jawab#pertanyaan-4' }] }));
        const panel = await open();
        await ask('  berapa   biayanya? ');

        expect(sent(0)).toEqual({ url: '/asisten/tanya', body: { question: 'berapa biayanya?' } });
        expect(within(panel).getByText('berapa biayanya?')).toBeInTheDocument();
        expect(within(panel).getByText('Berapa biayanya?')).toBeInTheDocument();
        expect(within(panel).getByText('biaya').tagName).toBe('STRONG');
        expect(within(panel).getByRole('link', { name: /Buka di halaman Tanya Jawab/ })).toHaveAttribute(
            'href',
            '/tanya-jawab#pertanyaan-3',
        );
        expect(within(panel).getByRole('link', { name: 'Ada seragam?' })).toBeInTheDocument();
        // No AI and no hand-over unless the server says so.
        expect(within(panel).queryByRole('button', { name: /Tanya AI/ })).toBeNull();
        expect(within(panel).queryByRole('link', { name: /lewat WhatsApp/ })).toBeNull();
        expect(within(panel).getByRole('log')).toHaveAttribute('aria-live', 'polite');
        expect(screen.getByLabelText('Tulis pertanyaan Anda')).toHaveValue('');
    });

    it('asks the AI only when the visitor wants to, labels it and goes on with the same chat', async () => {
        fetchMock
            .mockResolvedValueOnce(answer({ canAskAi: true }))
            .mockResolvedValueOnce(
                answer({ kind: 'ai', text: 'Lihat [Jadwal](/jadwal).', source: null, conversation: 'c-1' }),
            )
            .mockResolvedValueOnce(
                answer({ kind: 'ai_unknown', text: 'Saya belum tahu.', source: null, showWhatsapp: true }),
            );
        const panel = await open();
        await ask('berapa biayanya?');

        fireEvent.click(within(panel).getByRole('button', { name: 'Bukan jawaban ini? Tanya AI' }));

        expect(await within(panel).findByText(/Dijawab oleh AI/)).toBeInTheDocument();
        expect(sent(1).body).toEqual({ question: 'berapa biayanya?', ai: true });
        expect(within(panel).queryByRole('button', { name: /Tanya AI/ })).toBeNull();
        expect(within(panel).getByRole('log')).toHaveFocus();

        await ask('kalau antar jemput?');
        expect(sent(2).body).toEqual({ question: 'kalau antar jemput?', conversation: 'c-1' });
        expect(within(panel).getByRole('link', { name: /lewat WhatsApp/ })).toBeInTheDocument();

        fireEvent.click(within(panel).getByRole('button', { name: 'Hapus percakapan' }));
        expect(within(panel).queryByText('kalau antar jemput?')).toBeNull();
        expect(within(panel).getByRole('link', { name: 'Jadwal' })).toBeInTheDocument();

        fetchMock.mockResolvedValueOnce(answer());
        await ask('halo lagi');
        expect(sent(3).body).toEqual({ question: 'halo lagi' });
    });

    it('sends to the committee when the AI answers of today are used up', async () => {
        fetchMock.mockResolvedValue(
            answer({ kind: 'limit', text: 'Jatah hari ini habis.', source: null, showWhatsapp: true }),
        );
        const panel = await open();
        await ask('apakah ada asrama?');

        expect(within(panel).getByText('Jatah hari ini habis.')).toBeInTheDocument();
        expect(within(panel).getByRole('link', { name: /lewat WhatsApp/ })).toBeInTheDocument();
        expect(within(panel).queryByText(/Dijawab oleh AI/)).toBeNull();
    });

    it('offers to try again after a lost connection, without repeating the question', async () => {
        fetchMock.mockRejectedValueOnce(new TypeError('offline')).mockResolvedValueOnce(answer());
        const panel = await open();
        await ask('berapa biayanya?');

        expect(within(panel).getByText(/Jawaban belum bisa dimuat/)).toBeInTheDocument();
        await act(async () => {
            fireEvent.click(within(panel).getByRole('button', { name: 'Coba lagi' }));
        });

        expect(sent(1)).toEqual(sent(0));
        expect(within(panel).queryByText(/Jawaban belum bisa dimuat/)).toBeNull();
        expect(within(panel).getAllByText('berapa biayanya?')).toHaveLength(1);
        expect(within(panel).getByText('Berapa biayanya?')).toBeInTheDocument();
    });

    it.each([
        [429, /Pertanyaan terlalu cepat/, true],
        [422, /paling banyak 60 huruf/, false],
        [404, /sedang tidak bisa dipakai/, false],
        [500, /Jawaban belum bisa dimuat/, true],
    ])('explains status %i in plain words', async (status, message, retry) => {
        fetchMock.mockResolvedValue(new Response('{}', { status }));
        const panel = await open();
        await ask('berapa biayanya?');

        expect(within(panel).getByText(message)).toBeInTheDocument();
        expect(within(panel).queryByRole('button', { name: 'Coba lagi' }) !== null).toBe(retry);
        expect(within(panel).queryByRole('link', { name: /lewat WhatsApp/ }) !== null).toBe(status === 404);
    });

    it('hides personal data before it leaves the device and says so', async () => {
        fetchMock.mockResolvedValue(answer());
        const panel = await open();
        await ask(`NIK ${NIK}, ibu@contoh.id`);

        expect(sent(0).body).toEqual({ question: 'NIK [####], [email]' });
        expect(within(panel).getByText('NIK [####], [email]')).toBeInTheDocument();
        expect(within(panel).getByText(/Nomor panjang dan alamat email disembunyikan/)).toBeInTheDocument();
        expect(panel).not.toHaveTextContent('3319');
    });

    it('counts the characters and refuses a question that is too long or empty', async () => {
        const panel = await open();
        const input = screen.getByLabelText('Tulis pertanyaan Anda');

        fireEvent.change(input, { target: { value: 'a'.repeat(50) } });
        expect(input).toHaveAccessibleDescription('Sisa 10 huruf.');

        await ask('a'.repeat(61));
        expect(input).toHaveAccessibleDescription(/paling banyak 60 huruf/);
        expect(input).toHaveAttribute('aria-invalid', 'true');

        await ask(' ');
        expect(input).toHaveAccessibleDescription(/Tulis pertanyaan Anda dulu/);
        expect(input).toHaveFocus();
        expect(fetchMock).not.toHaveBeenCalled();
        expect(panel).toBeInTheDocument();
    });

    it('ignores an answer that arrives after the chat was cleared', async () => {
        let reply: (response: Response) => void = () => undefined;
        fetchMock.mockReturnValue(new Promise((resolve) => (reply = resolve)));
        const panel = await open();
        await ask('berapa biayanya?');
        expect(within(panel).getByText('Sedang mencari jawaban…')).toBeInTheDocument();

        fireEvent.click(within(panel).getByRole('button', { name: 'Hapus percakapan' }));
        await act(async () => reply(answer()));

        expect(within(panel).queryByText('Berapa biayanya?')).toBeNull();
        expect(within(panel).queryByText('Sedang mencari jawaban…')).toBeNull();
    });

    it('moves the focus into the chat and back with Escape, and keeps the chat', async () => {
        fetchMock.mockResolvedValue(answer());
        const panel = await open();
        const launcher = screen.getByRole('button', { name: 'Tanya Asisten', hidden: true });

        expect(within(panel).getByRole('heading', { name: 'Tanya Asisten' })).toHaveFocus();
        await ask('berapa biayanya?');
        fireEvent.keyDown(document.activeElement ?? document.body, { key: 'Escape' });

        await waitFor(() => expect(screen.queryByRole('dialog')).toBeNull());
        await waitFor(() => expect(launcher).toHaveFocus());

        fireEvent.click(launcher);
        expect(await screen.findByText('berapa biayanya?')).toBeInTheDocument();
        expect(fetchMock).toHaveBeenCalledTimes(1);
    });
});
