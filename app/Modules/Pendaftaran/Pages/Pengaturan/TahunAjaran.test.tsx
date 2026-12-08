import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';

import TahunAjaran, { type YearRow } from './TahunAjaran';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} }));
const router = vi.hoisted(() => ({ visit: vi.fn(), post: vi.fn(), get: vi.fn() }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router, Head: () => null }));
vi.stubGlobal(
    'ResizeObserver',
    class {
        observe() {}
        unobserve() {}
        disconnect() {}
    },
);

// Texts are the language keys (translate() returns the key when the text is missing), except these.
const t = {
    Pendaftaran: {
        years: { nameDefault: 'Tahun Ajaran {0}', statuses: { active: 'Dipakai', draft: 'Disiapkan' } },
    },
};

const year = (overrides: Partial<YearRow>): YearRow => ({
    id: 1,
    code: '2027/2028',
    name: 'Tahun Ajaran 2027/2028',
    starts_on: '',
    ends_on: '',
    dates: '',
    status: 'active',
    is_current: true,
    waves: 3,
    registrations: 31,
    deletable: false,
    update_url: '/admin/pengaturan/tahun-ajaran/1',
    current_url: '/admin/pengaturan/tahun-ajaran/1/jadikan-aktif',
    delete_url: '/admin/pengaturan/tahun-ajaran/1/hapus',
    ...overrides,
});

describe('TahunAjaran page', () => {
    beforeEach(() => {
        router.visit.mockReset();
        page.props = {
            ...sharedProps({ t }),
            years: [
                year({
                    id: 2,
                    code: '2028/2029',
                    status: 'draft',
                    is_current: false,
                    waves: 0,
                    registrations: 0,
                    deletable: true,
                }),
                year({}),
            ],
            statuses: ['draft', 'active', 'archived'],
            suggested: '2029/2030',
            create_url: '/admin/pengaturan/tahun-ajaran',
        };
    });

    it('lists the years with their status and the current one', () => {
        render(<TahunAjaran />);

        const rows = screen.getAllByRole('row');
        expect(within(rows[1]!).getByText('Disiapkan')).toBeInTheDocument();
        expect(within(rows[1]!).getByRole('button', { name: 'Pendaftaran.years.makeCurrent' })).toBeInTheDocument();
        expect(within(rows[2]!).getByText('Pendaftaran.years.current')).toBeInTheDocument();
        expect(within(rows[2]!).queryByRole('button', { name: /Pendaftaran.delete/ })).not.toBeInTheDocument();
    });

    it('adds a year: the name follows the code, wrong codes stay on the page', async () => {
        const user = userEvent.setup();
        render(<TahunAjaran />);

        await user.click(screen.getAllByRole('button', { name: 'Pendaftaran.years.add' })[0]!);
        const code = screen.getByRole('textbox', { name: /Pendaftaran.years.code/ });
        const name = screen.getByRole('textbox', { name: 'Pendaftaran.years.name' });
        expect(code).toHaveValue('2029/2030');
        expect(name).toHaveValue('Tahun Ajaran 2029/2030');

        await user.clear(code);
        await user.type(code, '2030/2032');
        expect(name).toHaveValue('Tahun Ajaran 2030/2032');
        await user.click(screen.getByRole('button', { name: 'Pendaftaran.save' }));
        expect(await screen.findByText('Pendaftaran.years.codeInvalid')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await user.clear(code);
        await user.type(code, '2030/2031');
        await user.click(screen.getByRole('button', { name: 'Pendaftaran.save' }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/pengaturan/tahun-ajaran',
            expect.objectContaining({
                method: 'post',
                forceFormData: true,
                data: expect.objectContaining({ code: '2030/2031', name: 'Tahun Ajaran 2030/2031', status: 'draft' }),
            }),
        );
    });
});
