import { screen, within } from '@testing-library/react';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import type { QuestionLogProps } from './components/admin-types';
import Pertanyaan from './Pertanyaan';

const texts = {
    AsistenAdmin: {
        log: {
            keep: 'Disimpan {0} hari.',
            range: 'Rentang waktu',
            days: '{0} hari',
            all: 'Semua',
            tiles: { open: 'Belum terjawab', qna: 'Dari Tanya Jawab', ai: 'Dijawab AI', choice: 'Pilihan cepat' },
            kinds: { none: 'Tidak ditemukan', qna: 'Tanya Jawab', ai_unknown: 'AI tidak tahu' },
            top: {
                title: 'Paling sering ditanyakan',
                choose: 'Pertanyaan yang ditampilkan',
                belum: 'Belum ada di Tanya Jawab',
                semua: 'Semuanya',
                times: '{0} kali',
                noneOpen: 'Semua sudah ada jawabannya.',
                add: 'Tambah ke Tanya Jawab',
                copy: 'Salin pertanyaan',
            },
            newest: 'Pertanyaan terbaru',
            question: 'Pertanyaan',
            empty: { title: 'Belum ada pertanyaan', description: 'Muncul setelah dipakai.' },
        },
    },
};

const show = (overrides: Partial<QuestionLogProps> = {}) =>
    renderPage(
        'Asisten/Pertanyaan',
        Pertanyaan as never,
        {
            ...sharedProps({ t: texts as never }),
            title: 'Pertanyaan pengunjung',
            description: '',
            abilities: { qna: true },
            range: '30',
            ranges: ['7', '30', '90', 'semua'],
            top: 'belum',
            retentionDays: 180,
            recorded: true,
            totals: { choice: 4, qna: 1200, ai: 3, ai_unknown: 2, none: 5, limit: 1, error: 1 },
            mostAsked: [{ key: 'ada asrama', question: 'Ada asrama?', count: 6, kind: 'none' }],
            questions: {
                data: [{ id: 1, question: 'Kapan tes?', kind: 'qna', locale: 'id', at: '1 Maret 2027, 08.00' }],
                meta: {
                    page: 1,
                    perPage: 25,
                    total: 1,
                    lastPage: 1,
                    sort: null,
                    q: '',
                    filters: {},
                    sortable: [],
                    defaultSort: null,
                    perPageOptions: [25, 50],
                    defaultPerPage: 25,
                },
            },
            ...overrides,
        } as never,
        '/admin/asisten/pertanyaan',
    );

describe('Asisten/Pertanyaan', () => {
    it('adds up what stayed open and shows the questions', async () => {
        await show();

        expect(screen.getByText(/Disimpan 180 hari\./)).toBeInTheDocument();
        expect(screen.getByTestId('tile-open')).toHaveTextContent('9');
        expect(screen.getByTestId('tile-qna')).toHaveTextContent('1.200');
        expect(screen.getByRole('link', { name: '30 hari' })).toHaveAttribute('aria-current', 'true');
        expect(screen.getAllByText('Kapan tes?').length).toBeGreaterThan(0);
    });

    it('offers to add an open question to Tanya Jawab', async () => {
        await show();
        const list = screen.getByTestId('paling-sering-daftar');

        expect(list).toHaveTextContent('Ada asrama?');
        expect(list).toHaveTextContent('6 kali');
        expect(within(list).getByRole('button', { name: 'Salin pertanyaan' })).toBeInTheDocument();
        expect(within(list).getByRole('link', { name: 'Tambah ke Tanya Jawab' })).toHaveAttribute('target', '_blank');
    });

    it('leaves the shortcut out without the permission', async () => {
        await show({ abilities: { qna: false } });

        expect(screen.queryByRole('link', { name: 'Tambah ke Tanya Jawab' })).not.toBeInTheDocument();
    });

    it('says so when every question is answered, and when nothing was asked yet', async () => {
        await show({ mostAsked: [] });
        expect(screen.getByText('Semua sudah ada jawabannya.')).toBeInTheDocument();
    });

    it('explains an empty log', async () => {
        await show({ recorded: false, mostAsked: [] });
        expect(screen.getByText('Belum ada pertanyaan')).toBeInTheDocument();
        expect(screen.queryByTestId('tile-open')).not.toBeInTheDocument();
    });
});
