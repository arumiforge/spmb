import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { renderToString } from 'react-dom/server';
import { beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import { showProps } from './panduan/test-fixtures';
import Show from './Show';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));

vi.mock('@inertiajs/react', () => ({ usePage: () => page, router: { on: vi.fn(() => () => {}) }, Head: () => null }));

const section = (id: string) => document.getElementById(id) as HTMLElement;
const contents = () => screen.getByTestId('guide-contents');

describe('Panduan/Show', () => {
    beforeEach(() => {
        page.props = showProps() as unknown as Record<string, unknown>;
    });

    it('shows the guide with its contents, sections and readable HTML', () => {
        render(<Show />);

        expect(
            screen.getByRole('heading', { level: 1, name: 'Panduan Calon Murid dan Orang Tua' }),
        ).toBeInTheDocument();
        expect(screen.getByText('Cara mendaftar, mengunggah berkas, dan mencetak kartu.')).toBeInTheDocument();

        // Beranda › title; no guide list while this is the only public guide.
        const crumbs = screen.getByRole('navigation', { name: 'Breadcrumb' });
        expect(within(crumbs).getByRole('link', { name: 'Beranda' })).toHaveAttribute('href', '/');
        expect(within(crumbs).queryByText('Panduan Penggunaan')).not.toBeInTheDocument();
        expect(crumbs).toHaveTextContent('Panduan Calon Murid dan Orang Tua');

        // Contents beside the text (lg) and folded on phones, both linking to the anchors.
        expect(within(contents()).getByRole('link', { name: 'Mendaftar online' })).toHaveAttribute(
            'href',
            '#mendaftar-online',
        );
        const phone = screen.getByTestId('guide-contents-phone');
        expect(phone.tagName).toBe('DETAILS');
        expect(within(phone).getAllByRole('link', { hidden: true })).toHaveLength(3);

        // Each section: an anchor, its title as h2, the server HTML inside.
        expect(section('persiapan').tagName).toBe('SECTION');
        expect(within(section('persiapan')).getByRole('heading', { level: 2 })).toHaveTextContent(
            'Persiapan sebelum mendaftar',
        );
        expect(within(section('mendaftar-online')).getByRole('link', { name: 'formulir pendaftaran' })).toHaveAttribute(
            'href',
            '/daftar',
        );
        expect(within(section('mendaftar-online')).getByRole('table')).toBeInTheDocument();
        expect(within(section('kartu')).getByText('Cek Status').tagName).toBe('CODE');
        expect(screen.getByTestId('guide-intro')).toHaveTextContent('Panduan ini untuk orang tua.');
        expect(screen.queryByTestId('guide-others')).not.toBeInTheDocument();
    });

    it('filters the sections, hides their contents links and counts the matches', async () => {
        const user = userEvent.setup();
        render(<Show />);

        await user.type(screen.getByRole('searchbox', { name: 'Cari di panduan ini' }), 'kartu');

        // "kartu" is in the title of one section and the text of none other.
        expect(screen.getByTestId('page-search-status')).toHaveTextContent(
            '1 bagian cocok. Bagian lain disembunyikan sementara.',
        );
        expect(section('kartu')).toBeVisible();
        expect(section('persiapan')).not.toBeVisible();
        expect(section('mendaftar-online')).not.toBeVisible();
        expect(screen.getByTestId('guide-intro')).not.toBeVisible();
        expect(within(contents()).getByRole('link', { name: 'Mencetak kartu' })).toBeVisible();
        expect(within(contents()).queryByRole('link', { name: 'Mendaftar online' })).not.toBeInTheDocument();
        expect(within(section('kartu')).getByText('kartu', { selector: 'mark' })).toBeInTheDocument();

        // Words found in the text of the section (the link text), in any order.
        await user.clear(screen.getByRole('searchbox'));
        await user.type(screen.getByRole('searchbox'), 'pendaftaran FORMULIR');
        expect(screen.getByTestId('page-search-status')).toHaveTextContent('1 bagian cocok.');
        expect(section('mendaftar-online')).toBeVisible();
    });

    it('says when nothing matches and Escape shows everything again', async () => {
        const user = userEvent.setup();
        render(<Show />);

        const box = screen.getByRole('searchbox');
        await user.type(box, 'beasiswa');

        expect(screen.getByTestId('page-search-status')).toHaveTextContent('Tidak ada bagian yang cocok.');
        for (const id of ['persiapan', 'mendaftar-online', 'kartu']) {
            expect(section(id)).not.toBeVisible();
        }

        await user.keyboard('{Escape}');

        expect(box).toHaveValue('');
        expect(screen.getByTestId('page-search-status')).toBeEmptyDOMElement();
        for (const id of ['persiapan', 'mendaftar-online', 'kartu']) {
            expect(section(id)).toBeVisible();
        }
        expect(screen.getByTestId('guide-intro')).toBeVisible();
        expect(screen.queryAllByText(/./, { selector: 'mark' })).toHaveLength(0);
    });

    it('closes the folded contents after a link is chosen', async () => {
        const user = userEvent.setup();
        render(<Show />);

        const phone = screen.getByTestId('guide-contents-phone') as HTMLDetailsElement;
        await user.click(within(phone).getByText('Daftar isi'));
        expect(phone.open).toBe(true);

        await user.click(within(phone).getByRole('link', { name: 'Mencetak kartu' }));
        expect(phone.open).toBe(false);
    });

    it('offers the WhatsApp help in a new tab', () => {
        render(<Show />);

        const help = screen.getByTestId('guide-help');
        expect(help).toHaveTextContent('Masih bingung? Hubungi panitia di 0812 3456 7890');
        const link = within(help).getByRole('link', { name: /0812 3456 7890/ });
        expect(link).toHaveAttribute('href', 'https://wa.me/6281234567890');
        expect(link).toHaveAttribute('target', '_blank');
        expect(link).toHaveAttribute('rel', 'noopener noreferrer');
        expect(link).toHaveTextContent('(terbuka di tab baru)');
    });

    it('links the guide list and the other guides when there are several', () => {
        page.props = showProps({
            links: { home: '/', index: '/panduan' },
            others: [{ slug: 'wali', title: 'Wali Murid', url: '/panduan/wali' }],
            help: null,
        }) as unknown as Record<string, unknown>;
        render(<Show />);

        const crumbs = screen.getByRole('navigation', { name: 'Breadcrumb' });
        expect(within(crumbs).getByRole('link', { name: 'Panduan Penggunaan' })).toHaveAttribute('href', '/panduan');
        const others = screen.getByRole('navigation', { name: 'Panduan lain' });
        expect(within(others).getByRole('link', { name: 'Wali Murid' })).toHaveAttribute('href', '/panduan/wali');
        expect(screen.queryByTestId('guide-help')).not.toBeInTheDocument();
    });

    it('says the guide is being prepared when it has no text', () => {
        page.props = showProps({
            guide: { ...showProps().guide, intro: '', sections: [] },
        }) as unknown as Record<string, unknown>;
        render(<Show />);

        expect(screen.getByTestId('guide-empty')).toHaveTextContent('Panduan untuk peran ini sedang disiapkan.');
        expect(screen.queryByRole('searchbox')).not.toBeInTheDocument();
        expect(screen.queryByTestId('guide-contents')).not.toBeInTheDocument();
        expect(screen.getByTestId('guide-help')).toBeInTheDocument();
    });

    it('renders on the server and searches an Arabic guide', async () => {
        const user = userEvent.setup();
        page.props = {
            ...showProps({
                guide: {
                    slug: 'calon-murid',
                    title: 'دليل المتقدمين وأولياء الأمور',
                    description: 'كيفية التسجيل.',
                    intro: '',
                    sections: [
                        { id: 'apa-yang-bisa', title: 'ما يمكنك فعله', html: '<p>قراءة معلومات القبول.</p>' },
                        { id: 'mendaftar-online', title: 'التسجيل عبر الإنترنت', html: '<p>افتح الاستمارة.</p>' },
                    ],
                },
            }),
            locale: 'ar',
            dir: 'rtl',
        } as unknown as Record<string, unknown>;

        const html = renderToString(<Show />);
        expect(html).toContain('id="mendaftar-online"');
        expect(html).toContain('type="search"');

        render(<Show />);
        await user.type(screen.getByRole('searchbox'), 'الاستماره');

        expect(section('mendaftar-online')).toBeVisible();
        expect(section('apa-yang-bisa')).not.toBeVisible();
    });
});
