import { router } from '@inertiajs/react';
import { screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import Formulir from './Formulir';
import type { FormulirProps } from './types';

const base: FormulirProps = {
    values: { kind: 'general', wave_id: '', publish_at: '', title: { id: '', ar: '' }, body: { id: '', ar: '' } },
    state: null,
    kindLocked: false,
    waves: [{ value: '3', label: 'Gelombang 1' }],
    locales: ['id', 'ar'],
    timezone: 'WIB',
    limits: { title: 200, body: 20000 },
    actions: { save: '/simpan', cancel: '/daftar', preview: '/pratinjau', results: null },
};
const show = (overrides: Partial<FormulirProps> = {}) =>
    renderPage('Pengumuman/Pengumuman/Formulir', Formulir, { ...sharedProps(), ...base, ...overrides });

const answer = (status: number, body: unknown) =>
    vi
        .spyOn(globalThis, 'fetch')
        .mockResolvedValue(
            new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } }),
        );

afterEach(() => vi.restoreAllMocks());

describe('Pengumuman/Formulir', () => {
    it('shows the text as the server renders it', async () => {
        const fetch = answer(200, { html: '<p>Tes <strong>Senin</strong></p>' });
        await show();
        await userEvent.type(screen.getByLabelText(/^Pengumuman\.form\.body/), 'Tes **Senin**');
        await userEvent.click(screen.getByRole('button', { name: 'Pengumuman.preview.show' }));
        expect((await screen.findByText('Senin')).tagName).toBe('STRONG');
        expect(fetch).toHaveBeenCalledWith(
            '/pratinjau',
            expect.objectContaining({ method: 'POST', body: JSON.stringify({ body: 'Tes **Senin**' }) }),
        );
    });

    it('says so when the preview fails', async () => {
        answer(500, {});
        await show();
        await userEvent.click(screen.getByRole('button', { name: 'Pengumuman.preview.show' }));
        expect(await screen.findByText('Pengumuman.preview.failed')).toBeInTheDocument();
    });

    it('warns before a change takes an approved result announcement off the website', async () => {
        await show({ state: 'live', kindLocked: true, values: { ...base.values, kind: 'result' } });
        expect(screen.getByTestId('kembali-draf')).toHaveTextContent('Pengumuman.form.returnsResults');
        for (const radio of screen.getAllByRole('radio')) expect(radio).toBeDisabled();
    });

    it('does not send a form without the Indonesian text', async () => {
        const visit = vi.spyOn(router, 'visit').mockImplementation(() => {});
        await show();
        expect(screen.queryByTestId('kembali-draf')).not.toBeInTheDocument();
        await userEvent.click(screen.getByRole('button', { name: 'Pengumuman.form.saveDraft' }));
        await waitFor(() => expect(screen.getByText('Pengumuman.form.titleRequired')).toBeInTheDocument());
        expect(visit).not.toHaveBeenCalled();
    });

    it('writes Arabic from right to left', async () => {
        await show();
        const [title] = screen.getAllByLabelText('Pengumuman.form.translationTitle');
        expect(title).toHaveAttribute('dir', 'rtl');
        expect(title).toHaveAttribute('lang', 'ar');
    });
});
