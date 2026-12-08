import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import { sharedProps } from '@/components/admin/test-props';

import type { FormFieldInfo } from './field-modes';
import Pendaftaran from './Pendaftaran';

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

const all = ['required', 'optional', 'staff', 'hidden'] as FormFieldInfo['modes'];
const fields: FormFieldInfo[] = [
    { key: 'full_name', label: 'Nama lengkap', section: 'student', core: true, modes: [], default: 'required' },
    { key: 'nisn', label: 'NISN', section: 'student', core: false, modes: all, default: 'required' },
    { key: 'father_name', label: 'Nama ayah', section: 'parents', core: false, modes: all, default: 'optional' },
    { key: 'mother_name', label: 'Nama ibu', section: 'parents', core: false, modes: all, default: 'optional' },
];

const t = {
    Pendaftaran: {
        registrationSettings: {
            modes: { required: 'Wajib', optional: 'Tidak wajib', staff: 'Hanya petugas', hidden: 'Tidak ditampilkan' },
            tokens: { G: { label: 'Gelombang' }, NNN: { label: 'Nomor urut' } },
        },
    },
};

describe('Pendaftaran settings page', () => {
    beforeEach(() => {
        router.visit.mockReset();
        page.props = {
            ...sharedProps({ t }),
            values: {
                onlineOpen: true,
                numberFormat: 'PMB-{YEAR}-{0000}',
                numberScope: 'year',
                fields: { nisn: 'required', father_name: 'optional', mother_name: 'optional' },
            },
            fields,
            sections: ['student', 'address', 'parents'],
            parentNames: ['father_name', 'mother_name'],
            sample: { year: '2027/2028', wave: 1, class: 2 },
            usage: { used: 9000, max: 9999, share: 0.9, warning: true, full: false },
            action: '/admin/pengaturan/pendaftaran',
        };
    });

    it('previews the number while typing and with the token buttons', async () => {
        const user = userEvent.setup();
        render(<Pendaftaran />);

        expect(screen.getByTestId('preview-first')).toHaveTextContent('PMB-2027-0001');
        expect(screen.getByTestId('preview-last')).toHaveTextContent('PMB-2027-9999');

        const input = screen.getByRole('textbox', { name: 'Pendaftaran.registrationSettings.numberFormat' });
        await user.clear(input);
        await user.type(input, '27');
        await user.click(screen.getByRole('button', { name: /Gelombang/ }));
        expect(screen.getAllByText('Pendaftaran.registrationSettings.problems.sequence').length).toBeGreaterThan(0);

        await user.click(screen.getByRole('button', { name: /Nomor urut/ }));
        expect(input).toHaveValue('27{G}{NNN}');
        expect(screen.getByTestId('preview-first')).toHaveTextContent('271001');
        expect(screen.getByTestId('preview-last')).toHaveTextContent('271999');
        // 999 numbers are fewer than the 9000 already used.
        expect(screen.getByText('Pendaftaran.registrationSettings.previewTooSmall')).toBeInTheDocument();
    });

    it('shows the usage warning and the core fields as always required', () => {
        render(<Pendaftaran />);

        expect(screen.getByText('Pendaftaran.registrationSettings.usageWarning')).toBeInTheDocument();
        expect(screen.getByText('Nama lengkap')).toBeInTheDocument();
        expect(screen.getByText('Pendaftaran.registrationSettings.fieldsCore')).toBeInTheDocument();
        expect(screen.getAllByRole('radio', { name: 'Wajib' })).toHaveLength(3);
    });

    it('keeps one parent name on the public form and sends the modes', async () => {
        const user = userEvent.setup();
        render(<Pendaftaran />);

        const radios = screen.getAllByRole('radio', { name: 'Hanya petugas' });
        await user.click(radios[1]!);
        await user.click(radios[2]!);
        await user.click(screen.getByRole('button', { name: 'Pendaftaran.save' }));
        expect(await screen.findByText('Pendaftaran.registrationSettings.parentNameNeeded')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();

        await user.click(screen.getAllByRole('radio', { name: 'Tidak wajib' })[2]!);
        await user.click(screen.getByRole('button', { name: 'Pendaftaran.save' }));
        expect(router.visit).toHaveBeenCalledWith(
            '/admin/pengaturan/pendaftaran',
            expect.objectContaining({
                forceFormData: true,
                data: expect.objectContaining({
                    numberFormat: 'PMB-{YEAR}-{0000}',
                    fields: { nisn: 'required', father_name: 'staff', mother_name: 'optional' },
                }),
            }),
        );
    });
});
