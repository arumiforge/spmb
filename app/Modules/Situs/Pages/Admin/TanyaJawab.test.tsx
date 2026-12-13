import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import TanyaJawab from './TanyaJawab';
import type { QuestionRow, TopicGroup } from './types';

vi.mock('@inertiajs/react', () => import('@/components/spmb/test-inertia'));

const t = {
    Situs: {
        qaAdd: 'Tambah pertanyaan',
        qaAddTitle: 'Tambah pertanyaan',
        qaEditTitle: 'Ubah pertanyaan',
        qaAdminEmptyTitle: 'Belum ada pertanyaan',
        qaIncomplete: '{0} pertanyaan masih punya bagian [ISI SEKOLAH]',
        qaFieldTopic: 'Topik',
        qaFieldQuestion: 'Pertanyaan',
        qaFieldAnswer: 'Jawaban',
        qaFieldPublished: 'Tampilkan di website',
        qaPlaceholderError: 'Lengkapi bagian [ISI SEKOLAH] dulu.',
        qaQuestionRequired: 'Isi pertanyaannya.',
        qaSave: 'Simpan',
        qaHide: 'Sembunyikan',
        qaShow: 'Tampilkan',
        qaAddToTopic: 'Tambah di topik ini',
        actionsFor: 'Pilihan untuk {0}',
        edit: 'Ubah',
        delete: 'Hapus',
    },
    App: { cancel: 'Batal' },
};

const row = (id: number, question: string, overrides: Partial<QuestionRow> = {}): QuestionRow => ({
    id,
    question,
    preview: 'Jawaban singkat.',
    published: true,
    incomplete: false,
    values: { topic: 'Biaya', question, answer: 'Jawaban singkat.', is_published: true },
    links: {
        update: `/admin/tanya-jawab/${id}/ubah`,
        publish: `/admin/tanya-jawab/${id}/tampilkan`,
        delete: `/admin/tanya-jawab/${id}/hapus`,
    },
    ...overrides,
});

const groups: TopicGroup[] = [
    { topic: 'Pendaftaran', items: [row(1, 'Bagaimana cara mendaftar?'), row(2, 'Perlu akun?')] },
    {
        topic: 'Biaya',
        items: [
            row(3, 'Ada beasiswa?', {
                published: false,
                incomplete: true,
                values: {
                    topic: 'Biaya',
                    question: 'Ada beasiswa?',
                    answer: '[ISI SEKOLAH: beasiswa]',
                    is_published: false,
                },
            }),
        ],
    },
];

function show(list: TopicGroup[], editing: number | 'new' | null = null, incomplete = 0) {
    setPage({
        props: {
            ...sharedProps({ t }),
            groups: list,
            incomplete,
            editing,
            prefill: { topic: 'Biaya', question: 'Kapan tes?' },
            locales: [],
            limits: { topic: 80, question: 200, answer: 5000 },
            links: {
                index: '/admin/tanya-jawab',
                create: '/admin/tanya-jawab/tambah',
                order: '/admin/tanya-jawab/urutkan',
                topicOrder: '/admin/tanya-jawab/topik/urutkan',
                site: '/tanya-jawab',
            },
        },
    });
    render(<TanyaJawab />);
}

afterEach(() => {
    resetPage();
    vi.clearAllMocks();
});

describe('TanyaJawab admin page', () => {
    it('shows the empty state', () => {
        show([]);
        expect(screen.getByText('Belum ada pertanyaan')).toBeInTheDocument();
    });

    it('groups questions by topic and warns about unfinished answers', () => {
        show(groups, null, 1);
        expect(screen.getByRole('heading', { name: 'Pendaftaran' })).toBeInTheDocument();
        expect(screen.getByText('Bagaimana cara mendaftar?')).toBeInTheDocument();
        expect(screen.getByText('1 pertanyaan masih punya bagian [ISI SEKOLAH]')).toBeInTheDocument();
    });

    it('saves a new order of questions and of topics', async () => {
        show(groups);

        await userEvent.click(screen.getByRole('button', { name: 'Pindah ke bawah: Bagaimana cara mendaftar?' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/tanya-jawab/urutkan',
            { ids: ['2', '1'] },
            { preserveScroll: true, preserveState: true },
        );

        await userEvent.click(screen.getByRole('button', { name: 'Situs.qaTopicMoveUp: Biaya' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/tanya-jawab/topik/urutkan',
            { ids: ['Biaya', 'Pendaftaran'] },
            { preserveScroll: true, preserveState: true },
        );
    });

    it('hides a question and offers no show for an unfinished one', async () => {
        show(groups);

        await userEvent.click(screen.getByRole('button', { name: 'Pilihan untuk Perlu akun?' }));
        await userEvent.click(screen.getByRole('menuitem', { name: 'Sembunyikan' }));
        expect(router.post).toHaveBeenCalledWith(
            '/admin/tanya-jawab/2/tampilkan',
            { tampil: '0' },
            { preserveScroll: true },
        );

        await userEvent.click(screen.getByRole('button', { name: 'Pilihan untuk Ada beasiswa?' }));
        expect(screen.queryByRole('menuitem', { name: 'Tampilkan' })).not.toBeInTheDocument();
    });

    it('opens the add dialog from the address with the topic filled in', () => {
        show(groups, 'new');
        const dialog = screen.getByRole('dialog', { name: 'Tambah pertanyaan' });

        expect(within(dialog).getByRole('combobox', { name: /Topik/ })).toHaveValue('Biaya');
        expect(within(dialog).getByRole('textbox', { name: /Pertanyaan/ })).toHaveValue('Kapan tes?');
    });

    it('refuses to show an answer that still holds [ISI SEKOLAH]', async () => {
        show(groups, 3);
        const dialog = screen.getByRole('dialog', { name: 'Ubah pertanyaan' });

        await userEvent.click(within(dialog).getByRole('switch', { name: /Tampilkan di website/ }));
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan/ }));
        expect(await within(dialog).findByText('Lengkapi bagian [ISI SEKOLAH] dulu.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('sends an edited question', async () => {
        show(groups, 1);
        const dialog = screen.getByRole('dialog', { name: 'Ubah pertanyaan' });
        const question = within(dialog).getByRole('textbox', { name: /Pertanyaan/ });

        await userEvent.clear(question);
        await userEvent.type(question, 'Cara mendaftar?');
        await userEvent.click(within(dialog).getByRole('button', { name: /Simpan/ }));

        expect(router.visit).toHaveBeenCalledWith(
            '/admin/tanya-jawab/1/ubah',
            expect.objectContaining({
                method: 'post',
                data: expect.objectContaining({ question: 'Cara mendaftar?', is_published: true }),
            }),
        );
    });
});
