import { screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import type { SettingFieldMeta } from '@modules/Pengaturan/components';

import type { AsistenSettingsProps, QuickChoice } from './components/admin-types';
import Pengaturan from './Pengaturan';

const texts = {
    AsistenAdmin: {
        widget: { title: 'Tampil di website', enabled: 'Tampilkan Tanya Asisten di website', off: 'Belum tampil.' },
        greeting: { title: 'Sapaan', label: 'Kalimat pembuka', help: 'Paling panjang {0} huruf, bawaan: {1}' },
        ai: {
            title: 'Jawaban AI',
            explain: 'AI adalah program komputer.',
            enabled: 'Pakai jawaban AI',
            limit: 'Jatah {0} per hari.',
            used: 'Dipakai hari ini: {0}.',
            usedUp: 'Jatah hari ini habis.',
            notInPlan: 'Paket belum termasuk jawaban AI.',
            notReady: 'Belum disiapkan penyedia layanan.',
            ready: 'Jawaban AI bisa dipakai.',
            readyOff: 'Bisa dipakai, sekarang dimatikan.',
            visitorLimit: 'Jawaban AI per pengunjung',
        },
        choices: {
            title: 'Pilihan cepat',
            list: 'Urutan pilihan cepat',
            add: 'Tambah pilihan',
            atMax: 'Sudah ada {0} pilihan.',
            builtIn: 'Ini daftar bawaan.',
            reset: 'Kembalikan ke bawaan',
            label: 'Tulisan tombol',
            kind: 'Saat ditekan',
            kinds: { page: 'Buka halaman', answer: 'Tampilkan jawaban', whatsapp: 'Buka WhatsApp panitia' },
            page: 'Halaman yang dibuka',
            pages: { jadwal: 'Jadwal' },
            answer: 'Jawaban',
            hidden: 'Tidak tampil',
            hiddenWhy: { page: 'Halamannya tidak tampil.', whatsapp: 'Nomor WhatsApp belum diisi.' },
        },
    },
};

const fields: SettingFieldMeta[] = (
    [
        ['widget_enabled', 'boolean'],
        ['greeting', 'translated'],
        ['ai_enabled', 'boolean'],
        ['visitor_daily_limit', 'integer'],
        ['retention_days', 'integer'],
    ] as const
).map(([name, type]) => ({
    name,
    key: `asisten.${name}`,
    label: name,
    type: type as SettingFieldMeta['type'],
    readOnly: false,
    filled: false,
    choices: [],
}));

const text = (id: string) => ({ id, en: '', ar: '' });

const choice = (id: string, extra: Partial<QuickChoice> = {}): QuickChoice => ({
    id,
    kind: 'page',
    page: 'jadwal',
    label: text(`Tombol ${id}`),
    answer: text(''),
    hidden: null,
    ...extra,
});

const show = (overrides: Partial<AsistenSettingsProps> = {}) =>
    renderPage(
        'Asisten/Pengaturan',
        Pengaturan as never,
        {
            ...sharedProps({ t: texts as never }),
            title: 'Tanya Asisten',
            description: '',
            abilities: { ai: false },
            fields,
            values: {
                widget_enabled: false,
                greeting: text(''),
                visitor_daily_limit: 10,
                retention_days: 180,
            },
            builtInGreeting: 'Halo!',
            picture: { url: null, maxKb: 2048 },
            ai: null,
            choices: [choice('satu'), choice('dua', { kind: 'whatsapp', page: null, hidden: 'whatsapp' })],
            builtIn: true,
            maxChoices: 8,
            pages: [{ value: 'jadwal', shown: true }],
            ...overrides,
        } as never,
        '/admin/asisten',
    );

const withAi = (limit: number | null, used: number, ready: boolean, on = false) =>
    show({
        abilities: { ai: true },
        ai: { limit, used, ready },
        values: {
            widget_enabled: true,
            greeting: text(''),
            visitor_daily_limit: 10,
            retention_days: 180,
            ai_enabled: on,
        },
    });

describe('Asisten/Pengaturan', () => {
    it('hides the switch for AI answers from staff who may not change it', async () => {
        await show();

        expect(screen.getByRole('switch', { name: /Tampilkan Tanya Asisten/ })).not.toBeChecked();
        expect(screen.getByText('AI adalah program komputer.')).toBeInTheDocument();
        expect(screen.queryByRole('switch', { name: /Pakai jawaban AI/ })).not.toBeInTheDocument();
        expect(screen.queryByTestId('asisten-ai-status')).not.toBeInTheDocument();
    });

    it.each([
        [50, 3, true, true, ['Jawaban AI bisa dipakai.', 'Jatah 50 per hari.', 'Dipakai hari ini: 3.']],
        [50, 50, true, true, ['Jatah hari ini habis.']],
        [50, 0, true, false, ['Bisa dipakai, sekarang dimatikan.']],
        [50, 0, false, true, ['Belum disiapkan penyedia layanan.']],
        [0, 0, true, false, ['Paket belum termasuk jawaban AI.']],
    ])('explains AI answers (limit %s, used %s, ready %s, on %s)', async (limit, used, ready, on, lines) => {
        await withAi(limit, used, ready, on);
        const status = screen.getByTestId('asisten-ai-status');

        for (const line of lines) {
            expect(status).toHaveTextContent(line);
        }
    });

    it('lists the choices, says why one is not shown, and offers the built-in list only after a change', async () => {
        await show();
        const list = screen.getByRole('list', { name: 'Urutan pilihan cepat' });

        expect(within(list).getAllByRole('listitem')).toHaveLength(2);
        expect(within(list).getByText('Nomor WhatsApp belum diisi.')).toBeInTheDocument();
        expect(within(list).getByRole('button', { name: 'Pindah ke bawah: Tombol satu' })).toBeEnabled();
        expect(screen.getByText('Ini daftar bawaan.')).toBeInTheDocument();
        expect(screen.queryByRole('button', { name: 'Kembalikan ke bawaan' })).not.toBeInTheDocument();
    });

    it('stops adding at the maximum', async () => {
        await show({ builtIn: false, maxChoices: 2 });

        expect(screen.getByRole('button', { name: 'Tambah pilihan' })).toBeDisabled();
        expect(screen.getByText('Sudah ada 2 pilihan.')).toBeInTheDocument();
        expect(screen.getByRole('button', { name: 'Kembalikan ke bawaan' })).toBeInTheDocument();
    });

    it('opens the form of a new choice', async () => {
        await show();
        await userEvent.click(screen.getByRole('button', { name: 'Tambah pilihan' }));

        const dialog = await screen.findByRole('dialog');
        await waitFor(() => expect(within(dialog).getByText('Tulisan tombol')).toBeInTheDocument());
        expect(within(dialog).getByText('Saat ditekan')).toBeInTheDocument();
    });
});
