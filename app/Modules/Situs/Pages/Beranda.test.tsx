import { act, render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import '@/components/spmb/test-dom';

import Beranda from './Beranda';
import { SLIDE_INTERVAL } from './beranda/HeroSlides';
import { berandaProps, doc, links, map, paper, wave } from './situs/test-fixtures';

const page = vi.hoisted(() => ({ props: {} as Record<string, unknown>, flash: {} as Record<string, unknown> }));

vi.mock('@inertiajs/react', () => ({
    usePage: () => page,
    router: { on: vi.fn(() => () => {}) },
    Head: () => null,
    Link: ({ children, ...props }: { children: React.ReactNode }) => <a {...props}>{children}</a>,
}));

function show(...args: Parameters<typeof berandaProps>) {
    page.props = berandaProps(...args) as unknown as Record<string, unknown>;

    return render(<Beranda />);
}

const slides = [
    { src: '/aset/slide-1', alt: 'Suasana SMP Contoh.' },
    { src: '/aset/slide-2', alt: 'Suasana SMP Contoh.' },
    { src: '/aset/slide-3', alt: 'Suasana SMP Contoh.' },
];

describe('Situs/Beranda', () => {
    beforeEach(() => {
        page.flash = {};
    });

    it('shows the school name as the one h1, the tagline, the motto and the open registration', () => {
        show();

        const hero = screen.getByTestId('hero');
        expect(screen.getAllByRole('heading', { level: 1 })).toHaveLength(1);
        expect(screen.getByRole('heading', { level: 1 })).toHaveTextContent('SMP Contoh');
        expect(hero).toHaveTextContent('Sistem Penerimaan Murid Baru (SPMB)');
        expect(screen.getByTestId('hero-motto')).toHaveTextContent('Berilmu dan berakhlak');
        expect(within(hero).getByTestId('registration-notice')).toHaveAttribute('data-state', 'open');
        expect(within(hero).getByTestId('registration-notice')).toHaveTextContent('Gelombang 1 sedang dibuka');
        expect(screen.getByTestId('hero-register')).toHaveAttribute('href', '/daftar');
        expect(screen.getByTestId('hero-register')).toHaveTextContent('Daftar Sekarang');
        expect(screen.getByTestId('hero-check-status')).toHaveAttribute('href', '/cek-status');
        expect(screen.getByTestId('hero-requirements')).toHaveAttribute('href', '/persyaratan');
    });

    it('offers no register button while the online form is closed', () => {
        show({
            hero: {
                intro: 'Belum dibuka.',
                banner: { state: 'upcoming', text: 'Gelombang 2 dibuka mulai 1 Maret.' },
                slides: [],
            },
            links: links({ register: null }),
        });

        expect(screen.queryByTestId('hero-register')).not.toBeInTheDocument();
        expect(screen.getByTestId('registration-notice')).toHaveAttribute('data-state', 'upcoming');
        expect(screen.getByTestId('hero-check-status')).toBeInTheDocument();
    });

    it('offers only the guide without Pendaftaran', () => {
        show({
            hero: { intro: 'Baca panduan pendaftaran.', banner: null, slides: [] },
            steps: false,
            links: links({ register: null, checkStatus: null }),
        });

        expect(screen.queryByTestId('registration-notice')).not.toBeInTheDocument();
        expect(screen.queryByTestId('hero-register')).not.toBeInTheDocument();
        expect(screen.queryByTestId('hero-check-status')).not.toBeInTheDocument();
        expect(screen.getByTestId('hero-guide')).toHaveAttribute('href', '/panduan');
        expect(screen.getByTestId('hero-guide')).toHaveTextContent('Baca Panduan');
        expect(screen.queryByTestId('how-to-steps')).not.toBeInTheDocument();
    });

    it('falls back to the guide when the requirements page is off', () => {
        show({ links: links({ requirements: null }) });

        expect(screen.queryByTestId('hero-requirements')).not.toBeInTheDocument();
        expect(screen.getByTestId('hero-guide')).toHaveAttribute('href', '/panduan');
    });

    it('shows the school logo on a soft panel when no photo was uploaded', () => {
        page.props = berandaProps();
        (page.props.school as Record<string, unknown>).logo = '/aset/logo';
        render(<Beranda />);

        expect(screen.getByTestId('hero-logo').querySelector('img')).toHaveAttribute('src', '/aset/logo');
        expect(screen.queryByTestId('hero-slides')).not.toBeInTheDocument();
    });

    it('lists the four registration steps in order', () => {
        show();

        const steps = within(screen.getByTestId('how-to-steps'));
        const items = steps.getAllByRole('listitem');
        expect(steps.getByRole('list').tagName).toBe('OL');
        expect(items).toHaveLength(4);
        expect(items[0]).toHaveTextContent('Langkah 1: Siapkan data dan berkas');
        expect(items[3]).toHaveTextContent('Langkah 4: Ikuti tes dan pengumuman');
    });

    it('shows each wave with its status; the open one stands out', () => {
        show({
            waves: [
                wave({ id: 1, name: 'Gelombang Awal', status: 'selesai' }),
                wave({ id: 2, name: 'Gelombang Utama', status: 'aktif' }),
                wave({ id: 3, name: 'Gelombang Akhir', status: 'belum_dibuka' }),
                wave({ id: 4, name: 'Gelombang Khusus', status: 'ditutup' }),
            ],
        });

        const cards = screen.getAllByTestId('wave-card');
        expect(cards.map((card) => card.dataset.status)).toEqual(['selesai', 'aktif', 'belum_dibuka', 'ditutup']);
        expect(within(cards[0]!).getByTestId('wave-status')).toHaveTextContent('Selesai');
        expect(within(cards[1]!).getByTestId('wave-status')).toHaveTextContent('Sedang dibuka');
        expect(within(cards[2]!).getByTestId('wave-status')).toHaveTextContent('Akan dibuka');
        expect(within(cards[3]!).getByTestId('wave-status')).toHaveTextContent('Sudah ditutup');
        expect(cards[1]!.className).toContain('ring-primary');
        expect(cards[0]!.className).not.toContain('ring-primary');
        expect(cards[1]).toHaveTextContent('4 Januari 2027, 00.00 WIB');
        expect(screen.getByTestId('waves-all')).toHaveAttribute('href', '/jadwal');
    });

    it('teases six documents, uploads first, with the number left out', () => {
        const uploads = Array.from({ length: 6 }, (_, i) => doc({ id: i + 1, name: `Berkas ${i + 1}` }));
        show({ documents: [paper({ id: 50 }), ...uploads, doc({ id: 7, name: 'Pas foto', required: false })] });

        const teaser = within(screen.getByTestId('requirements-teaser'));
        const cards = teaser.getAllByTestId('document-card');
        expect(cards).toHaveLength(6);
        expect(cards.every((card) => card.dataset.kind === 'upload')).toBe(true);
        expect(cards[0]).toHaveTextContent('Wajib');
        expect(cards[0]).toHaveTextContent('Diunggah di formulir');
        expect(cards[0]).toHaveTextContent('Format JPG, PNG, PDF, paling besar 2 MB');
        expect(teaser.getByTestId('requirements-more')).toHaveTextContent('+2 berkas lainnya');
        expect(teaser.getByTestId('requirements-all')).toHaveAttribute('href', '/persyaratan');
    });

    it('shows the badges of an optional upload and a paper original', () => {
        show({ documents: [doc({ required: false, inForm: false, mayFollow: true }), paper()] });

        const [upload, original] = screen.getAllByTestId('document-card');
        expect(upload).toHaveTextContent('Tidak wajib');
        expect(upload).toHaveTextContent('Diunggah di Cek Status');
        expect(upload).toHaveTextContent('Boleh menyusul');
        expect(original).toHaveTextContent('Dokumen asli');
        expect(screen.queryByTestId('requirements-more')).not.toBeInTheDocument();
    });

    it('opens a question without JavaScript tricks and renders the safe answer', async () => {
        const user = userEvent.setup();
        show();

        const faq = within(screen.getByTestId('faq-teaser'));
        const details = faq.getAllByRole('group');
        expect(details).toHaveLength(2);
        expect(details[0]!.tagName).toBe('DETAILS');
        await user.click(faq.getByText('Berapa biaya pendaftaran?'));
        expect(details[0]).toHaveAttribute('open');
        expect(details[0]!.querySelector('strong')).toHaveTextContent('gratis');
        expect(faq.getByTestId('faq-all')).toHaveAttribute('href', '/tanya-jawab');
    });

    it('lists the contacts, then one lazy map with directions', () => {
        show();

        const section = screen.getByTestId('contact-section');
        const list = within(section).getByTestId('contact-list');
        expect(list).toHaveTextContent('Jl. Contoh No. 1');
        expect(within(list).getByRole('link', { name: /0291 123/ })).toHaveAttribute('href', 'tel:0291123');
        const whatsapp = within(list).getByRole('link', { name: /0812 3456 7890/ });
        expect(whatsapp).toHaveAttribute('href', 'https://wa.me/6281234567890');
        expect(whatsapp).toHaveAttribute('target', '_blank');
        expect(whatsapp).toHaveTextContent('(membuka tab baru)');
        expect(within(list).getByRole('link', { name: 'info@sekolah.test' })).toHaveAttribute(
            'href',
            'mailto:info@sekolah.test',
        );

        const frames = section.querySelectorAll('iframe');
        expect(frames).toHaveLength(1);
        expect(frames[0]).toHaveAttribute('loading', 'lazy');
        expect(frames[0]).toHaveAttribute('title', 'Peta lokasi SMP Contoh');
        expect(frames[0]).toHaveAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        // The map comes after the contacts (beside them from lg, below on phones).
        expect(list.compareDocumentPosition(frames[0]!) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
        expect(screen.getByTestId('map-directions')).toHaveTextContent('Buka petunjuk arah');
    });

    it('keeps the contacts without a map, and the map without contacts', () => {
        const { unmount } = show({ map: map({ embedUrl: null }) });
        expect(screen.getByTestId('contact-list')).toBeInTheDocument();
        expect(screen.queryByTestId('map-card')).not.toBeInTheDocument();
        unmount();

        show(
            {},
            { site: { contact: { address: '', phone: '', phoneHref: '', whatsapp: '', whatsappUrl: '', email: '' } } },
        );
        expect(screen.queryByTestId('contact-list')).not.toBeInTheDocument();
        expect(screen.getByTestId('map-card')).toBeInTheDocument();
    });

    it('leaves out every section without data', () => {
        show(
            {
                hero: { intro: 'Pendaftaran belum dibuka.', banner: null, slides: [] },
                steps: false,
                waves: [],
                documents: [],
                questions: [],
                map: map({ embedUrl: null, directionsUrl: null }),
            },
            { site: { contact: { address: '', phone: '', phoneHref: '', whatsapp: '', whatsappUrl: '', email: '' } } },
        );

        expect(screen.getByTestId('hero')).toBeInTheDocument();
        for (const id of ['how-to-steps', 'wave-timeline', 'requirements-teaser', 'faq-teaser', 'contact-section']) {
            expect(screen.queryByTestId(id)).not.toBeInTheDocument();
        }
        expect(screen.getAllByRole('heading', { level: 2 }).map((h) => h.textContent)).not.toContain(
            'Lokasi dan kontak',
        );
    });

    it('leaves out the "see all" links of pages that are off', () => {
        show({ links: links({ schedule: null, requirements: null, qa: null }) });

        expect(screen.queryByTestId('waves-all')).not.toBeInTheDocument();
        expect(screen.queryByTestId('requirements-all')).not.toBeInTheDocument();
        expect(screen.queryByTestId('faq-all')).not.toBeInTheDocument();
    });

    it('reads right to left in Arabic', () => {
        page.props = berandaProps({}, { ar: true }) as unknown as Record<string, unknown>;
        render(
            <div dir="rtl">
                <Beranda />
            </div>,
        );

        expect(screen.getByTestId('hero-register')).toHaveTextContent('سجّل الآن');
        expect(screen.getByTestId('wave-status')).toHaveTextContent('مفتوح الآن');
        expect(screen.getByRole('heading', { level: 1 }).querySelector('bdi')).toHaveTextContent('SMP Contoh');
        // Arrows turn round in right-to-left text.
        expect(screen.getByTestId('waves-all').querySelector('svg')).toHaveClass('rtl:-scale-x-100');
    });
});

describe('hero slides', () => {
    let reduced = false;

    beforeEach(() => {
        reduced = false;
        vi.useFakeTimers();
        vi.stubGlobal(
            'matchMedia',
            vi.fn((query: string) => ({
                matches: reduced && query.includes('reduce'),
                media: query,
                addEventListener: vi.fn(),
                removeEventListener: vi.fn(),
            })),
        );
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    const current = () =>
        screen
            .getAllByRole('group', { hidden: true })
            .filter((slide) => slide.getAttribute('aria-roledescription') === 'slide')
            .findIndex((slide) => !slide.hasAttribute('aria-hidden'));

    it('shows the uploaded photos with a fixed frame, the first one eager', () => {
        show({ hero: { intro: 'Dibuka.', banner: null, slides } });

        const box = screen.getByTestId('hero-slides');
        const images = box.querySelectorAll('img');
        expect(box.className).toContain('aspect-[4/3]');
        expect(images).toHaveLength(3);
        expect(images[0]).toHaveAttribute('loading', 'eager');
        expect(images[0]).toHaveAttribute('fetchpriority', 'high');
        expect(images[1]).toHaveAttribute('loading', 'lazy');
        expect(images[0]).toHaveAttribute('alt', 'Suasana SMP Contoh.');
        expect(screen.queryByTestId('hero-logo')).not.toBeInTheDocument();
    });

    it('moves on by itself and stops with the pause button', () => {
        show({ hero: { intro: 'Dibuka.', banner: null, slides } });

        expect(current()).toBe(0);
        act(() => vi.advanceTimersByTime(SLIDE_INTERVAL));
        expect(current()).toBe(1);

        act(() => screen.getByTestId('hero-slides-pause').click());
        expect(screen.getByTestId('hero-slides-pause')).toHaveAttribute('aria-pressed', 'true');
        act(() => vi.advanceTimersByTime(SLIDE_INTERVAL * 3));
        expect(current()).toBe(1);
    });

    it('does not move by itself under reduced motion, but the dots still work', () => {
        reduced = true;
        show({ hero: { intro: 'Dibuka.', banner: null, slides } });

        act(() => vi.advanceTimersByTime(SLIDE_INTERVAL * 2));
        expect(current()).toBe(0);
        act(() => screen.getByRole('button', { name: 'Tampilkan foto 3' }).click());
        expect(current()).toBe(2);
    });

    it('holds still while the pointer is on it', () => {
        show({ hero: { intro: 'Dibuka.', banner: null, slides } });

        act(() => {
            screen.getByTestId('hero-slides').dispatchEvent(new MouseEvent('mouseover', { bubbles: true }));
        });
        act(() => vi.advanceTimersByTime(SLIDE_INTERVAL * 2));
        expect(current()).toBe(0);
    });

    it('shows one photo without controls', () => {
        show({ hero: { intro: 'Dibuka.', banner: null, slides: slides.slice(0, 1) } });

        expect(screen.getByTestId('hero-slides').querySelectorAll('img')).toHaveLength(1);
        expect(screen.queryByTestId('hero-slides-pause')).not.toBeInTheDocument();
    });
});
