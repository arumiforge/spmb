import { act, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { z } from 'zod';

import '../test-dom';
import { resetPage, router, setPage } from '../test-inertia';
import {
    CheckboxField,
    InputField,
    RadioGroupField,
    SpmbForm,
    SubmitButton,
    SwitchField,
    TextareaField,
    useSpmbForm,
} from './index';
import { hasFiles } from './server-errors';

vi.mock('@inertiajs/react', () => import('../test-inertia'));

const schema = z.object({
    nama: z.string().trim().min(1),
    email: z.email(),
    catatan: z.string().optional(),
    setuju: z.boolean().refine((value) => value, 'Centang pernyataan ini untuk melanjutkan.'),
    aktif: z.boolean(),
});

function Harness({ method = 'post' as const }: { method?: 'post' | 'put' }) {
    const form = useSpmbForm({
        schema,
        defaultValues: { nama: '', email: '', catatan: '', setuju: false, aktif: true },
    });

    return (
        <SpmbForm form={form} action="/admin/pengguna" method={method}>
            <InputField name="nama" label="Nama lengkap" required description="Sesuai akta kelahiran." />
            <InputField name="email" label="Email" type="email" required />
            <TextareaField name="catatan" label="Catatan" />
            <CheckboxField name="setuju" label="Data saya benar" required />
            <SwitchField name="aktif" label="Akun aktif" />
            <SubmitButton>Simpan pengguna</SubmitButton>
        </SpmbForm>
    );
}

beforeEach(() => {
    router.visit.mockReset();
});
afterEach(() => resetPage());

describe('form kit', () => {
    it('shows Indonesian client messages and does not send', async () => {
        const user = userEvent.setup();
        render(<Harness />);

        await user.click(screen.getByRole('button', { name: 'Simpan pengguna' }));

        const nama = screen.getByRole('textbox', { name: /Nama lengkap/ });
        expect(nama).toHaveAttribute('aria-invalid', 'true');
        expect(nama).toHaveAttribute('aria-required', 'true');
        expect(nama).toHaveAccessibleDescription(/Wajib diisi\./);
        expect(nama).toHaveAccessibleDescription(/Sesuai akta kelahiran\./);
        expect(screen.getByText('Centang pernyataan ini untuk melanjutkan.')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });

    it('marks required fields for sighted and screen reader users', () => {
        render(<Harness />);

        expect(screen.getAllByText('(wajib diisi)')[0]).toHaveClass('sr-only');
    });

    it('sends the checked values through the Inertia router', async () => {
        const user = userEvent.setup();
        render(<Harness />);

        await user.type(screen.getByRole('textbox', { name: /Nama lengkap/ }), '  Siti Aminah ');
        await user.type(screen.getByRole('textbox', { name: /Email/ }), 'siti@contoh.com');
        await user.click(screen.getByRole('checkbox', { name: /Data saya benar/ }));
        await user.click(screen.getByRole('switch', { name: 'Akun aktif' }));
        await user.click(screen.getByRole('button', { name: 'Simpan pengguna' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        const [url, options] = router.visit.mock.calls[0] as unknown as [string, Record<string, unknown>];
        expect(url).toBe('/admin/pengguna');
        expect(options).toMatchObject({
            method: 'post',
            preserveState: 'errors',
            data: { nama: 'Siti Aminah', email: 'siti@contoh.com', catatan: '', setuju: true, aktif: false },
        });
    });

    it('puts the server errors on the fields after the visit', async () => {
        const user = userEvent.setup();
        router.visit.mockImplementation(((_url: string, options: Record<string, (arg?: unknown) => void>) => {
            options.onStart?.();
            options.onError?.({ email: 'Email ini sudah dipakai pengguna lain.' });
            options.onFinish?.();
        }) as never);
        render(<Harness />);

        await user.type(screen.getByRole('textbox', { name: /Nama lengkap/ }), 'Siti');
        await user.type(screen.getByRole('textbox', { name: /Email/ }), 'siti@contoh.com');
        await user.click(screen.getByRole('checkbox', { name: /Data saya benar/ }));
        await user.click(screen.getByRole('button', { name: 'Simpan pengguna' }));

        const email = screen.getByRole('textbox', { name: /Email/ });
        await waitFor(() => expect(email).toHaveAccessibleDescription('Email ini sudah dipakai pengguna lain.'));
        expect(email).toHaveAttribute('aria-invalid', 'true');
        expect(email).toHaveFocus();
    });

    it('shows errors already in the page props', async () => {
        setPage({ props: { errors: { nama: 'Nama terlalu pendek.' } } });
        await act(async () => {
            render(<Harness />);
        });

        expect(await screen.findByText('Nama terlalu pendek.')).toBeInTheDocument();
    });

    it('detects files so PUT can be sent as POST with _method', () => {
        expect(hasFiles({ berkas: [new File(['x'], 'a.pdf')] })).toBe(true);
        expect(hasFiles({ nama: 'Siti', daftar: [1, 2] })).toBe(false);
    });
});

describe('RadioGroupField', () => {
    const modes = z.object({ mode: z.enum(['required', 'optional', 'hidden']) });

    function Modes() {
        const form = useSpmbForm({ schema: modes, defaultValues: { mode: 'optional' } });

        return (
            <SpmbForm form={form} action="/admin/pengaturan/pendaftaran">
                <RadioGroupField
                    name="mode"
                    label="NISN"
                    orientation="row"
                    options={[
                        { value: 'required', label: 'Wajib' },
                        { value: 'optional', label: 'Boleh kosong', description: 'Orang tua boleh melewati.' },
                        { value: 'hidden', label: 'Tidak ditanyakan' },
                    ]}
                />
                <SubmitButton>Simpan</SubmitButton>
            </SpmbForm>
        );
    }

    it('shows every choice, starts on the default and sends the picked value', async () => {
        const user = userEvent.setup();
        render(<Modes />);

        expect(screen.getByRole('radiogroup', { name: 'NISN' })).toBeInTheDocument();
        expect(screen.getByRole('radio', { name: /Boleh kosong/ })).toBeChecked();
        expect(screen.getByText('Orang tua boleh melewati.')).toBeInTheDocument();

        await user.click(screen.getByRole('radio', { name: 'Wajib' }));
        await user.click(screen.getByRole('button', { name: 'Simpan' }));

        await waitFor(() => expect(router.visit).toHaveBeenCalled());
        expect(router.visit.mock.calls[0]?.[1]?.data).toEqual({ mode: 'required' });
    });
});
