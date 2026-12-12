import { act, fireEvent, render, screen, waitFor, within } from '@testing-library/react';
import { renderToString } from 'react-dom/server';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import { AsistenWidget } from './AsistenWidget';
import { resetToken } from './asisten/api';
import { asistenStore, resetAsistenStore } from './asisten/store';
import { asistenProps, csrf, json, mockFetch, setWide } from './asisten/test-fixtures';

const open = async () => {
    fireEvent.click(screen.getByTestId('asisten-launcher'));

    return screen.findByRole('dialog');
};

const answer = (data: object, status = 200) => json({ ok: status === 200, csrf: csrf('token-2'), ...data }, status);

describe('AsistenWidget', () => {
    beforeEach(() => {
        sessionStorage.clear();
        resetToken();
        act(() => resetAsistenStore());
        setWide(false);
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('is closed by default and makes no request on page load', () => {
        const { fetchMock } = mockFetch();
        render(<AsistenWidget asisten={asistenProps()} />);

        const launcher = screen.getByRole('button', { name: 'Tanya asisten' });
        expect(launcher).toHaveAttribute('aria-expanded', 'false');
        expect(launcher).toHaveAttribute('aria-haspopup', 'dialog');
        expect(screen.queryByRole('dialog')).not.toBeInTheDocument();
        expect(fetchMock).not.toHaveBeenCalled();
    });

    it('sits in the end corner, so it mirrors on Arabic pages', () => {
        document.documentElement.dir = 'rtl';
        render(<AsistenWidget asisten={asistenProps()} />);

        const launcher = screen.getByTestId('asisten-launcher');
        expect(launcher.className).toContain('end-4');
        expect(launcher.className).not.toMatch(/\b(right|left)-/);
        document.documentElement.dir = 'ltr';
    });

    it('opens on the title with the notice, greeting and quick choices, and closes with Escape', async () => {
        const { fetchMock } = mockFetch();
        render(<AsistenWidget asisten={asistenProps()} />);

        const dialog = await open();
        const title = within(dialog).getByRole('heading', { level: 2, name: 'Tanya Asisten' });
        await waitFor(() => expect(title).toHaveFocus());
        expect(dialog).toHaveAccessibleDescription(/Jangan tulis NIK/);
        expect(within(dialog).getByRole('log', { name: 'Percakapan dengan asisten' })).toHaveTextContent(
            'Halo! Saya bisa membantu Anda',
        );
        expect(within(dialog).getByRole('link', { name: /Tanya panitia lewat WhatsApp/ })).toHaveAttribute(
            'href',
            'https://wa.me/6281234567890',
        );

        const choices = within(dialog).getByRole('group', { name: 'Pilihan cepat' });
        expect(within(choices).getByRole('link', { name: 'Cara daftar' })).toHaveAttribute('href', '/asisten/buka/1');
        expect(within(choices).getByRole('link', { name: 'Cara daftar' })).not.toHaveAttribute('target');
        const whatsapp = within(choices).getByRole('link', { name: /Hubungi panitia/ });
        expect(whatsapp).toHaveAttribute('target', '_blank');
        expect(whatsapp).toHaveTextContent('(terbuka di tab baru)');
        expect(within(choices).getByRole('button', { name: 'Biaya' })).toBeInTheDocument();
        // Opening fetches the token for the first question.
        await waitFor(() => expect(fetchMock).toHaveBeenCalledWith('/asisten/mulai', expect.anything()));

        fireEvent.keyDown(dialog, { key: 'Escape' });
        await waitFor(() => expect(screen.queryByRole('dialog')).not.toBeInTheDocument());
        expect(screen.getByTestId('asisten-launcher')).toHaveFocus();
    });

    it('asks a quick choice and shows the saved answer with the WhatsApp handover', async () => {
        const { posts } = mockFetch(
            answer({
                type: 'choice',
                title: 'Biaya',
                html: '<p>Pendaftaran <strong>gratis</strong>. Lihat <a href="https://contoh.test/info">info</a>.</p>',
                handover: {
                    url: 'https://wa.me/6281234567890?text=Halo',
                    label: 'Tanya panitia lewat WhatsApp',
                    prominent: false,
                    external: true,
                },
            }),
        );
        render(<AsistenWidget asisten={asistenProps()} />);
        const dialog = await open();

        fireEvent.click(within(dialog).getByRole('button', { name: 'Biaya' }));

        expect(await within(dialog).findByText('gratis')).toBeInTheDocument();
        expect(posts[0]?.get('pilihan')).toBe('4');
        expect(posts[0]?.get('csrf_test_name')).toBe('token-1');
        const log = within(dialog).getByRole('log');
        expect(within(log).getByText('Anda:', { exact: false }).parentElement).toHaveTextContent('Biaya');
        expect(within(log).getByRole('link', { name: 'info' })).toHaveAttribute('target', '_blank');
        const handover = within(log).getAllByRole('link', { name: /Tanya panitia lewat WhatsApp/ })[0];
        expect(handover).toHaveAttribute('href', 'https://wa.me/6281234567890?text=Halo');
        expect(handover).toHaveAttribute('target', '_blank');

        const stored = JSON.parse(sessionStorage.getItem('spmb-asisten-id') ?? '[]');
        expect(stored.map((entry: { k: string }) => entry.k)).toEqual(['anda', 'asisten']);
        expect(stored[1].d.csrf).toBeUndefined();
    });

    it('sends a typed question on Enter (masked), with sources, related questions and "ask the assistant"', async () => {
        let release: (value: Response) => void = () => {};
        const { posts } = mockFetch(
            () =>
                new Promise<Response>((resolve) => {
                    release = resolve;
                }) as unknown as Response,
            answer({
                type: 'ai',
                html: '<p>Ada asrama.</p>',
                auto: true,
                handover: {
                    url: 'https://wa.me/1',
                    label: 'Tanya panitia lewat WhatsApp',
                    prominent: false,
                    external: true,
                },
            }),
        );
        render(<AsistenWidget asisten={asistenProps({ maxLength: 60 })} />);
        const dialog = await open();
        const input = within(dialog).getByRole('textbox', { name: 'Tulis pertanyaan Anda' });
        expect(input).toHaveAttribute('maxlength', '60');

        fireEvent.change(input, { target: { value: 'Berapa biayanya? NIK saya 3319012345678901' } });
        expect(within(dialog).getByText('Sisa 18 huruf')).toBeInTheDocument();
        fireEvent.keyDown(input, { key: 'Enter', shiftKey: true });
        expect(posts).toHaveLength(0);

        fireEvent.keyDown(input, { key: 'Enter' });
        await waitFor(() => expect(posts).toHaveLength(1));
        expect(posts[0]?.get('pertanyaan')).toBe('Berapa biayanya? NIK saya [####]');
        expect(input).toHaveValue('');
        expect(within(dialog).getByRole('status')).toHaveTextContent('Asisten sedang mencari jawaban');
        expect(within(dialog).getByRole('button', { name: 'Kirim' })).toBeDisabled();

        await act(async () =>
            release(
                answer({
                    type: 'qa',
                    masked: true,
                    title: 'Berapa biaya pendaftaran?',
                    html: '<p>Tidak dipungut biaya.</p>',
                    source: { label: 'Buka di Tanya Jawab', url: '/tanya-jawab#pertanyaan-3' },
                    related: [{ label: 'Berapa biaya seragam?', url: '/tanya-jawab#pertanyaan-4' }],
                    askAi: true,
                }),
            ),
        );

        const log = within(dialog).getByRole('log');
        expect(await within(log).findByText('Berapa biaya pendaftaran?')).toBeInTheDocument();
        expect(within(log).getByText('Dari halaman Tanya Jawab')).toBeInTheDocument();
        expect(within(log).getByText(/kami sembunyikan/)).toBeInTheDocument();
        expect(within(log).getByRole('link', { name: 'Buka di Tanya Jawab' })).toHaveAttribute(
            'href',
            '/tanya-jawab#pertanyaan-3',
        );
        expect(within(log).getByText('Pertanyaan lain yang mirip')).toBeInTheDocument();
        expect(within(log).getByRole('link', { name: 'Berapa biaya seragam?' })).toBeInTheDocument();
        expect(within(dialog).getByRole('status')).toBeEmptyDOMElement();

        fireEvent.click(within(log).getByRole('button', { name: 'Bukan ini? Tanya asisten' }));
        expect(await within(log).findByText('Ada asrama.')).toBeInTheDocument();
        expect(posts[1]?.get('mode')).toBe('ai');
        expect(posts[1]?.get('pertanyaan')).toBe('Berapa biayanya? NIK saya [####]');
        expect(within(log).getByText('Jawaban otomatis')).toBeInTheDocument();
        expect(within(log).getByRole('button', { name: 'Bukan ini? Tanya asisten' })).toBeDisabled();
    });

    it('shows a network error with "Coba lagi" that asks again', async () => {
        const { posts } = mockFetch(
            new TypeError('Failed to fetch'),
            answer({ type: 'none', message: 'Maaf, saya belum menemukan jawabannya.' }),
        );
        render(<AsistenWidget asisten={asistenProps()} />);
        const dialog = await open();

        fireEvent.change(within(dialog).getByRole('textbox'), { target: { value: 'Apakah ada asrama?' } });
        fireEvent.click(within(dialog).getByRole('button', { name: 'Kirim' }));

        const log = within(dialog).getByRole('log');
        expect(await within(log).findByText(/Periksa koneksi internet/)).toBeInTheDocument();
        fireEvent.click(within(log).getByRole('button', { name: 'Coba lagi' }));

        expect(await within(log).findByText('Maaf, saya belum menemukan jawabannya.')).toBeInTheDocument();
        expect(posts[1]?.get('pertanyaan')).toBe('Apakah ada asrama?');
        // The question is shown once; the error is not kept for the next page.
        expect(within(log).getAllByText('Apakah ada asrama?')).toHaveLength(1);
        expect(JSON.parse(sessionStorage.getItem('spmb-asisten-id') ?? '[]')).toHaveLength(2);
    });

    it('restores the conversation of this tab and starts again on request', async () => {
        sessionStorage.setItem(
            'spmb-asisten-id',
            JSON.stringify([
                { k: 'anda', t: 'Kapan pendaftaran dibuka?' },
                {
                    k: 'asisten',
                    d: { type: 'qa', html: '<p>Mulai 1 Januari.</p>' },
                    p: { pertanyaan: 'Kapan pendaftaran dibuka?' },
                },
            ]),
        );
        mockFetch();
        render(<AsistenWidget asisten={asistenProps()} />);
        const dialog = await open();

        const log = within(dialog).getByRole('log');
        expect(within(log).getByText('Kapan pendaftaran dibuka?')).toBeInTheDocument();
        expect(within(log).getByText('Mulai 1 Januari.')).toBeInTheDocument();

        fireEvent.click(within(dialog).getByRole('button', { name: 'Mulai dari awal' }));
        expect(within(log).queryByText('Mulai 1 Januari.')).not.toBeInTheDocument();
        expect(within(log).getByText('Percakapan dimulai dari awal.')).toBeInTheDocument();
        expect(sessionStorage.getItem('spmb-asisten-id')).toBeNull();
        expect(within(dialog).getByRole('textbox')).toHaveFocus();
    });

    it('keeps the conversation and an open panel across page visits on wide screens', async () => {
        setWide(true);
        mockFetch(answer({ type: 'choice', title: 'Biaya', html: '<p>Gratis.</p>' }));
        const first = render(<AsistenWidget asisten={asistenProps()} />);
        const dialog = await open();
        fireEvent.click(within(dialog).getByRole('button', { name: 'Biaya' }));
        expect(await within(dialog).findByText('Gratis.')).toBeInTheDocument();
        first.unmount();

        // The next Inertia page renders its own PublicLayout.
        render(<AsistenWidget asisten={asistenProps()} />);
        const again = await screen.findByRole('dialog');
        expect(within(again).getByText('Gratis.')).toBeInTheDocument();
        expect(asistenStore.getSnapshot().open).toBe(true);
        // A restored panel does not take the focus from the new page.
        expect(within(again).getByRole('heading', { level: 2 })).not.toHaveFocus();
    });

    it('renders on the server without touching the browser', () => {
        const html = renderToString(<AsistenWidget asisten={asistenProps()} />);

        expect(html).toContain('data-testid="asisten-launcher"');
        expect(html).not.toContain('asisten-panel');
    });
});
