import { screen, within } from '@testing-library/react';
import { beforeEach, describe, expect, it } from 'vitest';

import { publicTranslations, siteChrome } from '@/components/public/fixtures';
import { renderPage, sharedProps } from '@/test/inertia';

import Baca from './Baca';
import Daftar from './Daftar';

type List = App.Modules.Pengumuman.Data.AnnouncementListData;
type Article = App.Modules.Pengumuman.Data.AnnouncementArticleData;

const base = { ...sharedProps({ t: publicTranslations }), site: siteChrome() };

const item = {
    slug: 'kabar',
    title: 'Kabar panitia',
    excerpt: 'Tes dimulai pagi.',
    date: '10 Maret 2027',
    isoDate: '2027-03-10',
    isResult: false,
    url: '/pengumuman/kabar',
};

const list: List = {
    items: [item, { ...item, slug: 'hasil', title: 'Hasil seleksi 1', isResult: true, url: '/pengumuman/hasil' }],
    page: 1,
    lastPage: 1,
    previousUrl: null,
    nextUrl: null,
    checkStatusUrl: '/cek-status',
};

const article: Article = {
    title: 'Hasil seleksi 1',
    html: '<p>Hasil sudah <strong>keluar</strong>.</p>',
    date: '10 Maret 2027',
    isoDate: '2027-03-10',
    isResult: true,
    listUrl: '/pengumuman',
    checkStatusUrl: '/cek-status',
};

const showList = (data: List) => renderPage('Pengumuman/Publik/Daftar', Daftar, { ...base, list: data }, '/pengumuman');
const showArticle = (data: Article) =>
    renderPage('Pengumuman/Publik/Baca', Baca, { ...base, article: data }, '/pengumuman/hasil');

describe('Public announcement pages', () => {
    beforeEach(() => {
        Object.defineProperty(window, 'matchMedia', {
            configurable: true,
            value: () => ({ matches: false, addEventListener() {}, removeEventListener() {} }),
        });
    });

    it('lists announcements with the date and only a result one points to Cek Status', async () => {
        await showList(list);

        const [news, result] = within(screen.getByTestId('announcements')).getAllByRole('article');
        expect(within(news!).getByRole('link', { name: 'Kabar panitia' })).toHaveAttribute('href', '/pengumuman/kabar');
        expect(within(news!).getByText('Terbit 10 Maret 2027')).toHaveAttribute('datetime', '2027-03-10');
        expect(within(news!).queryByRole('link', { name: /Cek Status/ })).toBeNull();
        expect(within(result!).getByRole('link', { name: 'Lihat hasil di Cek Status' })).toHaveAttribute(
            'href',
            '/cek-status',
        );
        expect(screen.queryByRole('navigation', { name: 'Halaman pengumuman' })).toBeNull();
    });

    it('is friendly while there is nothing yet', async () => {
        await showList({ ...list, items: [] });

        expect(screen.getByTestId('announcements-empty')).toHaveTextContent('Belum ada pengumuman');
        expect(screen.queryByTestId('announcements')).toBeNull();
    });

    it('links the pages next to the current one', async () => {
        await showList({ ...list, page: 2, lastPage: 2, previousUrl: '/pengumuman?halaman=1' });

        const pages = within(screen.getByRole('navigation', { name: 'Halaman pengumuman' }));
        expect(pages.getByText('Halaman 2 dari 2')).toBeInTheDocument();
        expect(pages.getByRole('link', { name: 'Sebelumnya' })).toHaveAttribute('href', '/pengumuman?halaman=1');
        expect(pages.queryByRole('link', { name: 'Berikutnya' })).toBeNull();
    });

    it('shows a result announcement with its text and the way to Cek Status', async () => {
        await showArticle(article);

        expect(screen.getByRole('heading', { level: 1, name: 'Hasil seleksi 1' })).toBeInTheDocument();
        expect(screen.getByTestId('announcement-body').querySelector('strong')).toHaveTextContent('keluar');
        expect(within(screen.getByTestId('result-hint')).getByRole('link')).toHaveAttribute('href', '/cek-status');
        expect(screen.getByRole('link', { name: 'Semua pengumuman' })).toHaveAttribute('href', '/pengumuman');
    });

    it('shows no Cek Status pointer on ordinary news or while Cek Status is off', async () => {
        const { unmount } = await showArticle({ ...article, isResult: false });
        expect(screen.queryByTestId('result-hint')).toBeNull();
        unmount();

        await showArticle({ ...article, checkStatusUrl: null });
        expect(screen.queryByTestId('result-hint')).toBeNull();
    });
});
