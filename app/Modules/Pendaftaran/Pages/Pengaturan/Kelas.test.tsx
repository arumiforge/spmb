import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';

import Kelas, { type ClassRow, type StatementRow } from './Kelas';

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

const t = { Pendaftaran: { statements: { version: 'Versi {0}', allClasses: 'Semua kelas' }, moveUp: 'Naikkan {0}' } };

const klass = (overrides: Partial<ClassRow>): ClassRow => ({
    id: 1,
    code: 1,
    name: 'Kelas Reguler',
    name_en: '',
    name_ar: '',
    description: '',
    description_en: '',
    description_ar: '',
    is_active: true,
    registrations: 20,
    deletable: false,
    update_url: '/admin/pengaturan/kelas/1',
    delete_url: '/admin/pengaturan/kelas/1/hapus',
    move_url: '/admin/pengaturan/kelas/1/urutan',
    ...overrides,
});

const statement = (overrides: Partial<StatementRow>): StatementRow => ({
    id: 1,
    class_type_id: null,
    scope: 'Semua kelas',
    code: 'data_benar',
    text: 'Saya menyatakan bahwa data yang saya isikan benar.',
    text_en: '',
    text_ar: '',
    version: 2,
    is_required: true,
    is_active: true,
    answers: 10,
    deletable: false,
    update_url: '/admin/pengaturan/kelas/pernyataan/1',
    delete_url: '/admin/pengaturan/kelas/pernyataan/1/hapus',
    move_url: '/admin/pengaturan/kelas/pernyataan/1/urutan',
    ...overrides,
});

describe('Kelas page', () => {
    beforeEach(() => {
        router.post.mockReset();
        page.props = {
            ...sharedProps({ t }),
            classes: [
                klass({}),
                klass({ id: 2, code: 2, name: 'Kelas Tahfidz', registrations: 0, deletable: true, move_url: '/m/2' }),
            ],
            statements: [
                statement({}),
                statement({
                    id: 2,
                    class_type_id: 2,
                    scope: 'Kelas Tahfidz',
                    code: 'siap_mondok',
                    text: 'Saya siap mondok.',
                    version: 1,
                }),
            ],
            locales: ['en'],
            create_class_url: '/admin/pengaturan/kelas',
            create_statement_url: '/admin/pengaturan/kelas/pernyataan',
        };
    });

    it('lists classes and statements with their version', () => {
        render(<Kelas />);

        expect(screen.getByText('Kelas Tahfidz', { selector: 'div' })).toBeInTheDocument();
        expect(screen.getByText('Versi 2')).toBeInTheDocument();
        expect(screen.getByText('Saya siap mondok.')).toBeInTheDocument();
        // Only the unused class can be deleted.
        expect(screen.getAllByRole('button', { name: /Pendaftaran.delete/ })).toHaveLength(1);
    });

    it('moves a class up', async () => {
        render(<Kelas />);

        await userEvent.click(screen.getByRole('button', { name: 'Naikkan Kelas Tahfidz' }));
        expect(router.post).toHaveBeenCalledWith(
            '/m/2',
            { direction: 'up' },
            expect.objectContaining({ forceFormData: true }),
        );
        expect(screen.getByRole('button', { name: 'Naikkan Kelas Reguler' })).toBeDisabled();
    });

    it('explains the new version when a statement is edited', async () => {
        render(<Kelas />);

        const row = screen.getByText('Saya menyatakan bahwa data yang saya isikan benar.').closest('tr')!;
        await userEvent.click(within(row).getByRole('button', { name: /Pendaftaran.edit/ }));

        expect(screen.getByText('Pendaftaran.statements.versionNote')).toBeInTheDocument();
        expect(screen.getByRole('textbox', { name: /Pendaftaran.statements.text/ })).toHaveValue(
            'Saya menyatakan bahwa data yang saya isikan benar.',
        );
    });
});
