import { screen, within } from '@testing-library/react';
import { afterEach, describe, expect, it } from 'vitest';

import '@/components/spmb/test-dom';
import { renderPage, sharedProps } from '@/test/inertia';

import NilaiPersetujuan from './NilaiPersetujuan';
import { approvalSession, listProps } from './persetujuan/test-fixtures';
import type { NilaiPersetujuanProps } from './persetujuan/types';

const UI = 'NilaiPersetujuan.ui';
const width = window.innerWidth;

const show = (overrides: Partial<NilaiPersetujuanProps> = {}) =>
    renderPage('Tes/NilaiPersetujuan', NilaiPersetujuan, { ...sharedProps(), ...listProps(overrides) });

afterEach(() => {
    window.innerWidth = width;
});

describe('Tes/NilaiPersetujuan', () => {
    it('lists the sessions with their counts and a link to check them', async () => {
        await show();
        const table = screen.getByRole('table', { name: `${UI}.sessions` });
        expect(within(table).getByText('Rabu, 10 Maret 2027')).toBeInTheDocument();
        expect(within(table).getByText(`${UI}.draftCount`)).toBeInTheDocument();
        expect(within(table).getByText(`${UI}.approvedCount`)).toBeInTheDocument();
        expect(within(table).queryByText(`${UI}.publishedCount`)).not.toBeInTheDocument();
        expect(within(table).getByRole('link', { name: `${UI}.openFor` })).toHaveAttribute(
            'href',
            '/admin/tes/nilai/persetujuan/sesi/1',
        );
    });

    it('marks the filter in use and explains an empty result', async () => {
        const { unmount } = await show({ sessions: [], filter: 'draf', totals: { all: 2, drafts: 0 } });
        const filter = screen.getByRole('navigation', { name: `${UI}.filter` });
        const [all, drafts] = within(filter).getAllByRole('link');
        expect(all).not.toHaveAttribute('aria-current');
        expect(drafts).toHaveAttribute('aria-current', 'page');
        expect(drafts).toHaveAttribute('href', '/admin/tes/nilai/persetujuan?saring=draf');
        expect(screen.getByText(`${UI}.emptyDraftsTitle`)).toBeInTheDocument();
        unmount();

        await show({ sessions: [], totals: { all: 0, drafts: 0 } });
        expect(screen.getByText(`${UI}.emptyTitle`)).toBeInTheDocument();
    });

    it('says when there are no components, with a link only for who may set them', async () => {
        const links = listProps().links;
        const { unmount } = await show({ hasComponents: false });
        expect(screen.getByText(`${UI}.noComponents`)).toBeInTheDocument();
        expect(screen.queryByRole('link', { name: `${UI}.toComponents` })).not.toBeInTheDocument();
        unmount();

        await show({ hasComponents: false, links: { ...links, components: '/pengaturan/nilai' } });
        expect(screen.getByRole('link', { name: `${UI}.toComponents` })).toHaveAttribute('href', '/pengaturan/nilai');
    });

    it('shows cards on a phone', async () => {
        window.innerWidth = 360;
        await show({
            sessions: [approvalSession({ counts: { came: 0, draft: 0, approved: 0, published: 0 } })],
        });
        expect(screen.queryByRole('table')).not.toBeInTheDocument();
        const list = screen.getByRole('list', { name: `${UI}.sessions` });
        expect(within(list).getByText(`${UI}.noValues`)).toBeInTheDocument();
        expect(within(list).getByRole('link', { name: `${UI}.openFor` })).toBeInTheDocument();
    });
});
