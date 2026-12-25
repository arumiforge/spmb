import { screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import { scoreSession } from './nilai/test-fixtures';
import type { NilaiProps } from './nilai/types';
import Nilai from './Nilai';

const UI = 'NilaiIsi.ui';
const counts = { seated: 4, present: 2, finished: 1, absent: 1, pending: 0 };

const show = (overrides: Partial<NilaiProps> = {}) =>
    renderPage('Tes/Nilai', Nilai, {
        ...sharedProps(),
        title: 'Isi Nilai',
        description: 'Pilih sesi tes.',
        breadcrumbs: [{ label: 'Tes' }, { label: 'Isi Nilai' }],
        today: 'Rabu, 10 Maret 2027',
        sessions: { today: [scoreSession({ counts, complete: 3 })], past: [], upcoming: [] },
        hasComponents: true,
        abilities: { components: false },
        links: { components: null, morePast: null },
        ...overrides,
    });

describe('Tes/Nilai', () => {
    it('shows how far a session is and links to its sheet', async () => {
        await show();

        expect(screen.getByRole('link', { name: /openSheet: / })).toHaveAttribute('href', '/admin/tes/nilai/sesi/7');
        expect(screen.getByRole('progressbar', { name: `${UI}.complete` })).toBeInTheDocument();
        expect(screen.getByText(`${UI}.allComplete`)).toBeInTheDocument();
        expect(screen.queryByRole('link', { name: `${UI}.setComponents` })).toBeNull();
    });

    it('opens on the past sessions, grouped by day', async () => {
        const user = userEvent.setup();
        const past = { date: '2027-03-09', day: 'Selasa, 9 Maret 2027' };
        await show({
            sessions: {
                today: [],
                past: [scoreSession({ id: 5, ...past }), scoreSession({ id: 4, ...past })],
                upcoming: [scoreSession({ id: 8, date: '2027-03-11', day: 'Kamis, 11 Maret 2027' })],
            },
            links: { components: null, morePast: '/admin/tes/nilai?lewat=48' },
        });

        expect(screen.getByText(`${UI}.todayEmpty`)).toBeInTheDocument();
        const day = screen.getByRole('region', { name: past.day });
        expect(within(day).getAllByRole('link')).toHaveLength(2);
        expect(screen.getByRole('link', { name: `${UI}.morePast` })).toHaveAttribute(
            'href',
            '/admin/tes/nilai?lewat=48',
        );
        await user.click(screen.getByRole('tab', { name: `${UI}.upcoming` }));
        expect(screen.getByRole('region', { name: 'Kamis, 11 Maret 2027' })).toBeInTheDocument();
    });

    it('says who can set the components when there are none', async () => {
        const { unmount } = await show({ hasComponents: false });
        expect(screen.getByRole('alert')).toHaveTextContent(`${UI}.noComponents ${UI}.askComponents`);
        unmount();

        await show({
            hasComponents: false,
            abilities: { components: true },
            links: { components: '/pengaturan/nilai', morePast: null },
        });
        expect(screen.getByRole('alert')).not.toHaveTextContent('askComponents');
        expect(screen.getByRole('link', { name: `${UI}.setComponents` })).toHaveAttribute('href', '/pengaturan/nilai');
    });

    it('says so when there are no sessions at all', async () => {
        await show({ sessions: { today: [], past: [], upcoming: [] } });

        expect(screen.getByText(`${UI}.noSessionsTitle`)).toBeInTheDocument();
    });
});
