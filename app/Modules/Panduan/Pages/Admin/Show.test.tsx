import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';
import '@/components/spmb/test-dom';
import { resetPage, setPage } from '@/components/spmb/test-inertia';

import { sections, translations } from '../panduan/test-fixtures';
import Show from './Show';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: (props: ComponentProps<'a'>) => <a {...props} />,
}));

const t = { ...translations, Panduan: { ...translations.Panduan, allGuides: 'Semua panduan' } };

afterEach(() => resetPage());

describe('Panduan/Admin/Show', () => {
    it('shows the staff guide with contents, search and the other guides', async () => {
        const user = userEvent.setup();
        setPage({
            props: {
                ...sharedProps({ t }),
                title: 'Panduan Panitia',
                guide: { slug: 'panitia', intro: '<p>Untuk panitia.</p>', sections: sections() },
                others: [{ slug: 'pimpinan', title: 'Panduan Pimpinan', url: '/admin/panduan/pimpinan' }],
                links: { index: '/admin/panduan' },
            },
        });
        render(<Show />);

        expect(within(screen.getByTestId('guide-contents')).getAllByRole('link')).toHaveLength(3);
        const others = screen.getByTestId('guide-others');
        expect(within(others).getByRole('link', { name: 'Panduan Pimpinan' })).toHaveAttribute(
            'href',
            '/admin/panduan/pimpinan',
        );
        expect(within(others).getByRole('link', { name: 'Semua panduan' })).toHaveAttribute('href', '/admin/panduan');
        expect(screen.getByTestId('guide-intro')).toHaveTextContent('Untuk panitia.');

        await user.type(screen.getByRole('searchbox', { name: 'Cari di panduan ini' }), 'kartu');
        expect(document.getElementById('kartu')).toBeVisible();
        expect(document.getElementById('persiapan')).not.toBeVisible();
    });

    it('says the guide is being prepared when it has no text', () => {
        setPage({
            props: {
                ...sharedProps({ t }),
                guide: { slug: 'bendahara', intro: '', sections: [] },
                others: [],
                links: { index: '/admin/panduan' },
            },
        });
        render(<Show />);

        expect(screen.getByTestId('guide-empty')).toHaveTextContent('Panduan untuk peran ini sedang disiapkan.');
        expect(screen.queryByRole('searchbox')).not.toBeInTheDocument();
    });
});
