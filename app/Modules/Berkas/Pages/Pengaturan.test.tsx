import { render, screen, waitFor, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ComponentProps } from 'react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';
import { resetPage, router, setPage } from '@/components/spmb/test-inertia';

import JenisBerkas from './JenisBerkas';
import Pengaturan, { type DocumentTypeItem } from './Pengaturan';

vi.mock('@inertiajs/react', async () => ({
    ...(await import('@/components/spmb/test-inertia')),
    Link: (props: ComponentProps<'a'>) => <a {...props} />,
}));

const urls = (id: number) => ({
    edit: `/admin/pengaturan/berkas/${id}/ubah`,
    move: `/admin/pengaturan/berkas/${id}/pindah`,
    delete: `/admin/pengaturan/berkas/${id}/hapus`,
});

const kk: DocumentTypeItem = {
    id: 1,
    code: 'kk',
    name: 'Kartu Keluarga',
    description: '',
    kind: 'paper',
    inForm: false,
    dueSelf: 'reregistration',
    dueAssisted: 'registration',
    showOnCard: false,
    required: true,
    mayFollow: false,
    active: true,
    rules: null,
    template: null,
    urls: urls(1),
};
const foto: DocumentTypeItem = {
    ...kk,
    id: 2,
    code: 'foto',
    name: 'Pas Foto',
    kind: 'upload',
    inForm: true,
    dueSelf: 'registration',
    showOnCard: true,
    rules: 'JPG atau PNG, maksimal 2 MB',
    template: { enabled: false },
    urls: urls(2),
};

beforeEach(() => {
    router.post.mockReset();
    router.visit.mockReset();
});
afterEach(() => resetPage());

describe('Berkas/Pengaturan', () => {
    beforeEach(() => {
        setPage({
            props: {
                settings: { imageMaxEdge: 1600, imageQuality: 80, deadline: '' },
                types: [kk, foto],
                links: { settings: '/admin/pengaturan/berkas', add: '/admin/pengaturan/berkas/tambah' },
            },
        });
    });

    it('lists the types with their kind and badges', () => {
        render(<Pengaturan />);

        const rows = within(screen.getByRole('list', { name: 'Berkas.typesHeading' })).getAllByRole('listitem');
        expect(rows).toHaveLength(2);
        expect(within(rows[0]!).getByText('Berkas.badgePaper')).toBeInTheDocument();
        expect(within(rows[1]!).getByText('Berkas.badgeOnCard')).toBeInTheDocument();
        expect(within(rows[1]!).getByText('JPG atau PNG, maksimal 2 MB')).toBeInTheDocument();
        expect(screen.getByRole('link', { name: /Berkas.addType/ })).toHaveAttribute(
            'href',
            '/admin/pengaturan/berkas/tambah',
        );
    });

    it('moves a type and cannot move the first one up', async () => {
        const user = userEvent.setup();
        render(<Pengaturan />);

        expect(screen.getAllByRole('button', { name: 'Berkas.moveUpNamed' })[0]).toBeDisabled();
        await user.click(screen.getAllByRole('button', { name: 'Berkas.moveDownNamed' })[0]!);

        expect(router.post).toHaveBeenCalledWith(
            '/admin/pengaturan/berkas/1/pindah',
            { arah: 'turun' },
            expect.anything(),
        );
    });

    it('asks before deleting', async () => {
        const user = userEvent.setup();
        render(<Pengaturan />);

        await user.click(screen.getByRole('button', { name: 'Berkas.delete: Pas Foto' }));
        const dialog = await screen.findByRole('alertdialog');
        expect(router.post).not.toHaveBeenCalled();
        await user.click(within(dialog).getByRole('button', { name: 'Berkas.delete' }));

        await waitFor(() =>
            expect(router.post).toHaveBeenCalledWith('/admin/pengaturan/berkas/2/hapus', {}, expect.anything()),
        );
    });

    it('checks the photo settings before sending', async () => {
        const user = userEvent.setup();
        render(<Pengaturan />);

        const edge = screen.getByRole('spinbutton', { name: /Berkas.imageMaxEdge/ });
        await user.clear(edge);
        await user.type(edge, '100');
        await user.click(screen.getByRole('button', { name: /Berkas.saveSettings/ }));

        expect(await screen.findByText('Berkas.imageMaxEdgeError')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });
});

describe('Berkas/JenisBerkas', () => {
    const values = {
        code: 'kk',
        name: 'Kartu Keluarga',
        description: '',
        kind: 'paper',
        in_form: false,
        due_self: 'reregistration',
        due_assisted: 'registration',
        show_on_card: false,
        is_required: true,
        may_follow: false,
        is_active: true,
        max_size: '2',
        size_unit: 'MB',
        formats: ['jpg', 'png', 'pdf'],
        template_enabled: false,
        template_label: '',
        name_en: '',
        description_en: '',
        template_label_en: '',
    };

    function show(overrides: Record<string, unknown> = {}) {
        setPage({
            props: {
                isNew: false,
                values: { ...values, ...overrides },
                locales: ['en'],
                template: null,
                limits: { sizeMinKb: 100, sizeMaxKb: 10240, templateMaxKb: 5120 },
                links: {
                    action: '/admin/pengaturan/berkas/1/ubah',
                    cancel: '/admin/pengaturan/berkas',
                    delete: '/admin/pengaturan/berkas/1/hapus',
                },
            },
        });
        render(<JenisBerkas />);
    }

    it('hides upload options for a paper document and shows them for an upload', async () => {
        const user = userEvent.setup();
        show();

        expect(screen.queryByRole('switch', { name: /Berkas.fieldInForm/ })).not.toBeInTheDocument();
        expect(screen.queryByText('Berkas.sectionFile', { selector: 'h2' })).not.toBeInTheDocument();
        expect(screen.getAllByRole('textbox', { name: /App.translationEnglish/ }).length).toBeGreaterThan(0);

        await user.click(screen.getByRole('radio', { name: /Berkas.kindUpload/ }));

        expect(screen.getByRole('switch', { name: /Berkas.fieldInForm/ })).toBeInTheDocument();
        expect(screen.getByText('Berkas.sectionFile', { selector: 'h2' })).toBeInTheDocument();
        // PDF is allowed, so the type cannot be the card photo.
        expect(screen.getByRole('switch', { name: /Berkas.fieldShowOnCard/ })).toBeDisabled();
    });

    it('fixes the self-registered due moment when the document is asked inside the form', async () => {
        const user = userEvent.setup();
        show({ kind: 'upload', due_self: 'none' });

        await user.click(screen.getByRole('switch', { name: /Berkas.fieldInForm/ }));

        // Radio groups: kind, due (self-registered), due (assisted).
        const group = screen.getAllByRole('radiogroup')[1]!;
        await waitFor(() => expect(within(group).getByRole('radio', { name: /Berkas.dueRegistration/ })).toBeChecked());
        expect(within(group).getByRole('radio', { name: /Berkas.dueNone/ })).toBeDisabled();
    });

    it('sends the form as multipart with the server field names', async () => {
        const user = userEvent.setup();
        show();

        await user.click(screen.getByRole('button', { name: /Berkas.saveType/ }));

        await waitFor(() => expect(router.visit).toHaveBeenCalledTimes(1));
        const [url, options] = router.visit.mock.calls[0] as unknown as [string, Record<string, unknown>];
        expect(url).toBe('/admin/pengaturan/berkas/1/ubah');
        expect(options).toMatchObject({
            method: 'post',
            forceFormData: true,
            data: { code: 'kk', kind: 'paper', in_form: false, show_on_card: false, due_self: 'reregistration' },
        });
    });

    it('asks for an example file before showing it', async () => {
        const user = userEvent.setup();
        show();

        await user.click(screen.getByRole('switch', { name: /Berkas.templateEnabled/ }));
        await user.click(screen.getByRole('button', { name: /Berkas.saveType/ }));

        expect(await screen.findByText('Berkas.templateErrNeedFile')).toBeInTheDocument();
        expect(router.visit).not.toHaveBeenCalled();
    });
});
