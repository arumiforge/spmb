import { screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations, siteChrome } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';

import TanyaJawab from '../../TanyaJawab';
import { answerParagraphs } from './answer';

type PageData = App.Modules.Situs.Data.TanyaJawabPageData;

const t = {
    ...publicTranslations,
    SitusTanyaJawab: { title: 'Tanya jawab', emptyTitle: 'Belum ada tanya jawab', topics: 'Topik' },
};

function mount(qna: PageData) {
    return renderPage(
        'Situs/TanyaJawab',
        TanyaJawab,
        { ...sharedProps({ t }), site: siteChrome(), qna },
        '/tanya-jawab',
    );
}

const topics: PageData['topics'] = [
    {
        anchor: 'topik-biaya',
        title: 'Biaya',
        items: [{ id: 1, anchor: 'pertanyaan-1', question: 'Berapa biayanya?', answer: 'Gratis.\n\nTanpa pungutan.' }],
    },
    {
        anchor: 'topik-jadwal',
        title: 'Jadwal',
        items: [{ id: 2, anchor: 'pertanyaan-2', question: 'Kapan dibuka?', answer: 'Bulan depan.' }],
    },
];

describe('TanyaJawab page', () => {
    beforeEach(() => {
        Object.defineProperty(window, 'matchMedia', {
            configurable: true,
            value: () => ({ matches: false, addEventListener() {}, removeEventListener() {} }),
        });
    });

    it('lists questions by topic as details with anchors and a topic list', async () => {
        await mount({ topics, faqJsonLd: null, requirementsUrl: '/persyaratan', scheduleUrl: null });

        expect(screen.getByRole('heading', { level: 1, name: 'Tanya jawab' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { level: 2, name: 'Biaya' })).toBeInTheDocument();
        const questions = screen.getAllByTestId('qna-question');
        expect(questions).toHaveLength(2);
        expect(questions[0]).toHaveAttribute('id', 'pertanyaan-1');
        expect(within(questions[0]!).getByText('Tanpa pungutan.')).toBeInTheDocument();
        expect(
            within(screen.getByRole('navigation', { name: 'Topik' })).getByRole('link', { name: /Jadwal/ }),
        ).toHaveAttribute('href', '#topik-jadwal');
    });

    it('shows the empty state with the links that exist', async () => {
        await mount({ topics: [], faqJsonLd: null, requirementsUrl: '/persyaratan', scheduleUrl: null });

        const empty = screen.getByTestId('qna-empty');
        expect(empty).toHaveTextContent('Belum ada tanya jawab');
        expect(within(empty).getByRole('link', { name: /persyaratan/i })).toHaveAttribute('href', '/persyaratan');
        expect(within(empty).queryByRole('link', { name: /jadwal/i })).toBeNull();
    });

    it('splits answers into paragraphs on blank lines', () => {
        expect(answerParagraphs('Satu.\n\n  Dua\nbaris.\n\n\n')).toEqual(['Satu.', 'Dua\nbaris.']);
    });
});
