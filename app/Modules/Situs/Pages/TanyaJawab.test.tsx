import { act, render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import TanyaJawab from './TanyaJawab';
import { tanyaJawabProps } from './tanya-jawab/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router: { on: vi.fn(() => () => {}) }, Head: () => null }));

const details = (id: string) => document.getElementById(id) as HTMLDetailsElement;
const section = (slug: string) => document.getElementById(slug) as HTMLElement;

describe('Situs/TanyaJawab', () => {
    beforeEach(() => {
        page.props = tanyaJawabProps() as unknown as Record<string, unknown>;
        window.location.hash = '';
    });

    afterEach(() => {
        window.location.hash = '';
    });

    it('shows the topics as headings, the questions as an accordion and a contents list', () => {
        render(<TanyaJawab />);

        expect(screen.getByRole('heading', { level: 1, name: 'Tanya Jawab' })).toBeInTheDocument();
        expect(screen.getByText('Tahun Ajaran 2027/2028')).toBeInTheDocument();
        expect(screen.getByRole('navigation', { name: 'Breadcrumb' })).toHaveTextContent('Beranda');
        expect(screen.getByRole('heading', { level: 2, name: 'Pendaftaran' })).toBeInTheDocument();
        expect(screen.getByRole('heading', { level: 2, name: 'Biaya' })).toBeInTheDocument();

        const contents = screen.getByRole('navigation', { name: 'Topik' });
        expect(within(contents).getByRole('link', { name: 'Pendaftaran' })).toHaveAttribute('href', '#pendaftaran');
        expect(within(contents).getByRole('link', { name: 'Biaya' })).toHaveAttribute('href', '#biaya');

        // Topics in the order of the server, each question its own <details> with its anchor.
        expect(section('pendaftaran').compareDocumentPosition(section('biaya'))).toBe(Node.DOCUMENT_POSITION_FOLLOWING);
        expect(details('pertanyaan-1').tagName).toBe('DETAILS');
        expect(details('pertanyaan-1').open).toBe(false);
        // The answer is the server's safe HTML.
        expect(within(details('pertanyaan-1')).getByRole('link', { name: 'formulir' })).toHaveAttribute(
            'href',
            '/daftar',
        );
        expect(within(details('pertanyaan-1')).getByText('Siapkan berkas.').tagName).toBe('LI');

        expect(screen.getByRole('heading', { level: 2, name: 'Pertanyaan Anda belum terjawab?' })).toBeInTheDocument();
        // The contact block (the footer repeats the contact, so look inside the block).
        const contact = within(screen.getByTestId('qa-contact'));
        expect(contact.getByRole('link', { name: '0291 123' })).toHaveAttribute('href', 'tel:0291123');
        expect(contact.getByRole('link', { name: 'info@sekolah.test' })).toHaveAttribute(
            'href',
            'mailto:info@sekolah.test',
        );
        expect(contact.getByText('Jl. Contoh 1')).toBeInTheDocument();
    });

    it('filters questions by question and answer text, opens the matches and counts them', async () => {
        const user = userEvent.setup();
        render(<TanyaJawab />);

        await user.type(screen.getByRole('searchbox', { name: 'Cari pertanyaan' }), 'seragam');

        // Found in the answer of "Berapa biayanya?" only; the other topic hides, with its contents link.
        expect(screen.getByTestId('page-search-status')).toHaveTextContent('1 pertanyaan cocok.');
        expect(details('pertanyaan-3')).toBeVisible();
        expect(details('pertanyaan-3').open).toBe(true);
        expect(details('pertanyaan-1')).not.toBeVisible();
        expect(section('pendaftaran')).not.toBeVisible();
        expect(screen.getByRole('link', { name: 'Biaya' })).toBeVisible();
        expect(screen.queryByRole('link', { name: 'Pendaftaran' })).not.toBeInTheDocument();

        await user.clear(screen.getByRole('searchbox'));
        await user.type(screen.getByRole('searchbox'), 'AKUN perlu');

        expect(screen.getByTestId('page-search-status')).toHaveTextContent('1 pertanyaan cocok.');
        expect(details('pertanyaan-2')).toBeVisible();
        // The words are marked in the question.
        expect(within(details('pertanyaan-2')).getAllByText(/akun|Perlu/, { selector: 'mark' })).toHaveLength(2);
        expect(section('biaya')).not.toBeVisible();
    });

    it('says when nothing matches and Escape puts the page back', async () => {
        const user = userEvent.setup();
        render(<TanyaJawab />);

        await user.click(screen.getByText('Perlu membuat akun?'));
        expect(details('pertanyaan-2').open).toBe(true);

        const box = screen.getByRole('searchbox', { name: 'Cari pertanyaan' });
        await user.type(box, 'beasiswa');

        expect(screen.getByTestId('page-search-status')).toHaveTextContent('Belum ada pertanyaan yang cocok.');
        expect(section('pendaftaran')).not.toBeVisible();
        expect(section('biaya')).not.toBeVisible();

        await user.keyboard('{Escape}');

        expect(box).toHaveValue('');
        expect(screen.getByTestId('page-search-status')).toBeEmptyDOMElement();
        expect(section('pendaftaran')).toBeVisible();
        expect(section('biaya')).toBeVisible();
        // The answer that was open before the search is open again; the others stay closed.
        expect(details('pertanyaan-2').open).toBe(true);
        expect(details('pertanyaan-1').open).toBe(false);
    });

    it('clears the search with the button and keeps the focus in the box', async () => {
        const user = userEvent.setup();
        render(<TanyaJawab />);

        const box = screen.getByRole('searchbox', { name: 'Cari pertanyaan' });
        await user.type(box, 'biaya');
        expect(details('pertanyaan-3').open).toBe(true);

        await user.click(screen.getByRole('button', { name: 'Hapus pencarian' }));

        expect(box).toHaveValue('');
        expect(box).toHaveFocus();
        expect(details('pertanyaan-3').open).toBe(false);
        expect(screen.queryByRole('button', { name: 'Hapus pencarian' })).not.toBeInTheDocument();
    });

    it('opens the question the address points to', async () => {
        window.location.hash = '#pertanyaan-3';
        render(<TanyaJawab />);

        expect(details('pertanyaan-3').open).toBe(true);

        await act(async () => {
            window.location.hash = '#pertanyaan-1';
            window.dispatchEvent(new HashChangeEvent('hashchange'));
        });
        expect(details('pertanyaan-1').open).toBe(true);
    });

    it('shows an empty state with links when nothing is published', () => {
        page.props = tanyaJawabProps({ topics: [] }) as unknown as Record<string, unknown>;
        render(<TanyaJawab />);

        expect(screen.getByTestId('qa-empty')).toHaveTextContent('Belum ada tanya jawab');
        expect(screen.getByRole('link', { name: 'Lihat Persyaratan' })).toHaveAttribute('href', '/persyaratan');
        expect(screen.getByRole('link', { name: 'Lihat Jadwal' })).toHaveAttribute('href', '/jadwal');
        expect(screen.queryByRole('searchbox')).not.toBeInTheDocument();
        expect(screen.queryByRole('navigation', { name: 'Topik' })).not.toBeInTheDocument();
        expect(screen.getByText('Pertanyaan Anda belum terjawab?')).toBeInTheDocument();
    });

    it('leaves out links to pages that are off in the empty state', () => {
        const props = tanyaJawabProps({ topics: [] });
        props.links = { ...props.links, requirements: null, schedule: null };
        page.props = props as unknown as Record<string, unknown>;
        render(<TanyaJawab />);

        expect(screen.queryByRole('link', { name: 'Lihat Persyaratan' })).not.toBeInTheDocument();
        expect(screen.queryByRole('link', { name: 'Lihat Jadwal' })).not.toBeInTheDocument();
    });

    it('offers WhatsApp in a new tab, or says when no contact is filled in', () => {
        page.props = tanyaJawabProps(
            {},
            {
                contact: {
                    address: '',
                    phone: '',
                    phoneHref: '',
                    whatsapp: '0812 3456 7890',
                    whatsappUrl: 'https://wa.me/6281234567890',
                    email: '',
                },
            },
        ) as unknown as Record<string, unknown>;
        const { unmount } = render(<TanyaJawab />);

        const whatsapp = within(screen.getByTestId('qa-contact')).getByRole('link', { name: /0812 3456 7890/ });
        expect(whatsapp).toHaveAttribute('href', 'https://wa.me/6281234567890');
        expect(whatsapp).toHaveAttribute('target', '_blank');
        expect(whatsapp).toHaveAttribute('rel', 'noopener noreferrer');
        expect(whatsapp).toHaveTextContent('(membuka tab baru)');
        unmount();

        page.props = tanyaJawabProps(
            {},
            { contact: { address: '', phone: '', phoneHref: '', whatsapp: '', whatsappUrl: '', email: '' } },
        ) as unknown as Record<string, unknown>;
        render(<TanyaJawab />);

        expect(screen.getByTestId('qa-contact')).toHaveTextContent('Kontak panitia belum diisi.');
    });

    it('searches Arabic text on an Arabic page', async () => {
        const user = userEvent.setup();
        page.props = {
            ...tanyaJawabProps({
                topics: [
                    {
                        slug: 'biaya',
                        topic: 'الرسوم',
                        items: [{ id: 'pertanyaan-9', question: 'كم رسوم المدرسة؟', html: '<p>تُدْفَع عند التسجيل.</p>' }],
                    },
                    {
                        slug: 'pendaftaran',
                        topic: 'التسجيل',
                        items: [{ id: 'pertanyaan-8', question: 'هل أحتاج حسابا؟', html: '<p>لا.</p>' }],
                    },
                ],
            }),
            locale: 'ar',
            dir: 'rtl',
        } as unknown as Record<string, unknown>;
        render(<TanyaJawab />);

        await user.type(screen.getByRole('searchbox'), 'المدرسه');

        expect(details('pertanyaan-9')).toBeVisible();
        expect(section('pendaftaran')).not.toBeVisible();
        expect(within(details('pertanyaan-9')).getByText('المدرسة', { selector: 'mark' })).toBeInTheDocument();
    });
});
